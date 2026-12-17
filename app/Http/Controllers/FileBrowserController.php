<?php

namespace App\Http\Controllers;

use App\Models\FavouriteFile;
use App\Models\PlaybackHistory;
use App\Models\TranscriptSegment;
use App\Models\Video;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\StorageAttributes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\MimeTypes;

class FileBrowserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'offset' => ['sometimes', 'integer', 'min:0'],
        ]);

        $limit = (int) ($validated['limit'] ?? 100);
        $offset = (int) ($validated['offset'] ?? 0);

        $path = $this->normalizePath($validated['path'] ?? '');

        if ($path === null) {
            abort(Response::HTTP_BAD_REQUEST, 'The path is invalid.');
        }

        $disk = Storage::disk('public');

        if ($path !== '' && ! $disk->directoryExists($path)) {
            abort(Response::HTTP_NOT_FOUND, 'Directory not found.');
        }

        $entries = collect($disk->getDriver()->listContents($path, false))
            ->filter(fn (StorageAttributes $item): bool => $this->isVisibleEntry($item))
            ->map(fn (StorageAttributes $item): array => $item->isDir()
                ? $this->directoryEntry($item->path())
                : $this->fileEntry($item, $disk))
            ->sortBy(fn (array $entry): string => ($entry['type'] === 'directory' ? '0' : '1').strtolower($entry['name']))
            ->values();

        $total = $entries->count();
        $page = $this->attachFavouriteStates($entries->slice($offset, $limit)->values()->all());

        return response()->json([
            'path' => $path,
            'parent' => $this->parentPath($path),
            'entries' => $page,
        ])
            ->header('X-Total-Count', (string) $total)
            ->header('X-Has-More', $offset + count($page) < $total ? 'true' : 'false');
    }

    public function favourites(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'offset' => ['sometimes', 'integer', 'min:0'],
        ]);

        $limit = (int) ($validated['limit'] ?? 100);
        $offset = (int) ($validated['offset'] ?? 0);

        $disk = Storage::disk('public');

        $folders = FavouriteFile::query()
            ->orderBy('path')
            ->pluck('path')
            ->map(fn (string $path): ?array => $disk->fileExists($path)
                ? $this->fileEntryFromPath($path, $disk)
                : null)
            ->filter()
            ->groupBy(fn (array $entry): string => $this->folderOf($entry['path']))
            ->map(fn (Collection $files, string $folder): array => [
                'name' => $folder,
                'path' => $folder,
                'type' => 'directory',
                'url' => null,
                'entries' => $files
                    ->sortBy(fn (array $entry): string => strtolower($entry['name']))
                    ->values()
                    ->all(),
            ])
            ->sortBy(fn (array $folder): string => strtolower($folder['name']))
            ->values();

        $total = $folders->count();
        $page = $folders->slice($offset, $limit)->values()->all();

        return response()->json([
            'path' => '',
            'parent' => null,
            'entries' => $page,
        ])
            ->header('X-Total-Count', (string) $total)
            ->header('X-Has-More', $offset + count($page) < $total ? 'true' : 'false');
    }

    public function favourite(Request $request): JsonResponse
    {
        $path = $this->validatedFilePath($request);
        $validated = $request->validate([
            'is_favourite' => ['sometimes', 'boolean'],
        ]);

        $isFavourite = (bool) ($validated['is_favourite'] ?? true);
        $hash = FavouriteFile::hashPath($path);

        if ($isFavourite) {
            if (! Storage::disk('public')->fileExists($path)) {
                abort(Response::HTTP_NOT_FOUND, 'File not found.');
            }

            FavouriteFile::query()->firstOrCreate(['path_hash' => $hash], ['path' => $path]);
        } else {
            FavouriteFile::query()->where('path_hash', $hash)->delete();
        }

        return response()->json([
            'path' => $path,
            'is_favourite' => $isFavourite,
        ]);
    }

    public function details(Request $request): JsonResponse
    {
        $path = $this->validatedFilePath($request);

        $folder = $this->folderOf($path);
        $videos = Video::query()
            ->where('s3_key', basename($path))
            ->with(['collection', 'segments' => function (HasMany $query): void {
                $query->orderBy('start_ms')->orderBy('id');
            }])
            ->get();

        $video = $videos->first(fn (Video $candidate): bool => trim($candidate->collection?->path ?? '', '/') === $folder)
            ?? $videos->first();
        $collection = $video?->collection;

        return response()->json([
            'path' => $path,
            'is_favourite' => FavouriteFile::query()
                ->where('path_hash', FavouriteFile::hashPath($path))
                ->exists(),
            'video_id' => $video?->id,
            'opening_end_ms' => $collection?->opening_end_ms,
            'opening_end' => $this->secondsFromMilliseconds($collection?->opening_end_ms),
            'ending_start_ms' => $collection?->ending_start_ms,
            'ending_start' => $this->secondsFromMilliseconds($collection?->ending_start_ms),
            'segments' => $video?->segments
                ->map(fn (TranscriptSegment $segment): array => [
                    'id' => $segment->id,
                    'start_ms' => $segment->start_ms,
                    'end_ms' => $segment->end_ms,
                    'start' => round($segment->start_ms / 1000, 3),
                    'end' => round($segment->end_ms / 1000, 3),
                    'text' => $segment->text,
                ])
                ->all() ?? [],
        ]);
    }

    public function addToHistory(Request $request): JsonResponse
    {
        $path = $this->validatedFilePath($request);

        if (! Storage::disk('public')->fileExists($path)) {
            abort(Response::HTTP_NOT_FOUND, 'File not found.');
        }

        $usedAt = now();

        PlaybackHistory::query()->updateOrCreate(
            ['path_hash' => PlaybackHistory::hashPath($path)],
            ['path' => $path, 'used_at' => $usedAt],
        );

        return response()->json([
            'path' => $path,
            'used_at' => $usedAt->getTimestamp(),
        ]);
    }

    public function removeFromHistory(Request $request): JsonResponse
    {
        $path = $this->validatedFilePath($request);

        PlaybackHistory::query()
            ->where('path_hash', PlaybackHistory::hashPath($path))
            ->delete();

        return response()->json([
            'path' => $path,
            'removed' => true,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'offset' => ['sometimes', 'integer', 'min:0'],
        ]);

        $limit = (int) ($validated['limit'] ?? 100);
        $offset = (int) ($validated['offset'] ?? 0);

        $disk = Storage::disk('public');

        $entries = PlaybackHistory::query()
            ->orderByDesc('used_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (PlaybackHistory $history) use ($disk): ?array {
                if (! $disk->fileExists($history->path)) {
                    return null;
                }

                $entry = $this->fileEntryFromPath($history->path, $disk);
                $entry['used_at'] = $history->used_at?->getTimestamp() ?? 0;

                return $entry;
            })
            ->filter()
            ->values();

        $total = $entries->count();
        $page = $this->attachFavouriteStates($entries->slice($offset, $limit)->values()->all());

        return response()->json(['entries' => $page])
            ->header('X-Total-Count', (string) $total)
            ->header('X-Has-More', $offset + count($page) < $total ? 'true' : 'false');
    }

    private function validatedFilePath(Request $request): string
    {
        $validated = $request->validate([
            'path' => ['present', 'nullable', 'string', 'max:2048'],
        ]);

        $path = $this->normalizePath($validated['path'] ?? '');

        if ($path === null || $path === '') {
            abort(Response::HTTP_BAD_REQUEST, 'The path is invalid.');
        }

        return $path;
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @return array<int, array<string, mixed>>
     */
    private function attachFavouriteStates(array $entries): array
    {
        $hashes = [];

        foreach ($entries as $entry) {
            if ($entry['type'] === 'file') {
                $hashes[$entry['path']] = FavouriteFile::hashPath($entry['path']);
            }
        }

        if ($hashes === []) {
            return $entries;
        }

        $favourites = FavouriteFile::query()
            ->whereIn('path_hash', array_values($hashes))
            ->pluck('path_hash')
            ->flip();

        foreach ($entries as &$entry) {
            if ($entry['type'] === 'file') {
                $entry['is_favourite'] = $favourites->has($hashes[$entry['path']]);
            }
        }
        unset($entry);

        return $entries;
    }

    private function folderOf(string $path): string
    {
        $position = strrpos($path, '/');

        return $position === false ? '' : substr($path, 0, $position);
    }

    private function secondsFromMilliseconds(?int $milliseconds): ?float
    {
        return $milliseconds === null ? null : round($milliseconds / 1000, 3);
    }

    private function isVisibleEntry(StorageAttributes $item): bool
    {
        $name = basename($item->path());

        if (str_starts_with($name, '.')) {
            return false;
        }

        return ! str_ends_with($name, '_transcript')
            && ! str_ends_with(pathinfo($name, PATHINFO_FILENAME), '_transcript');
    }

    private function normalizePath(string $path): ?string
    {
        $path = trim($path);

        if ($path === '') {
            return '';
        }

        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }

        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                return null;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    private function parentPath(string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        $segments = explode('/', $path);
        array_pop($segments);

        return implode('/', $segments);
    }

    /**
     * @return array{name: string, path: string, type: string, url: null}
     */
    private function directoryEntry(string $directory): array
    {
        return [
            'name' => basename($directory),
            'path' => $directory,
            'type' => 'directory',
            'url' => null,
        ];
    }

    /**
     * @return array{name: string, path: string, type: string, url: string, size: int, mime_type: string, last_modified: int, is_favourite: bool}
     */
    private function fileEntry(StorageAttributes $item, FilesystemAdapter $disk, bool $isFavourite = false): array
    {
        return $this->buildFileEntry($item->path(), (int) $item->fileSize(), (int) $item->lastModified(), $disk, $isFavourite);
    }

    /**
     * @return array{name: string, path: string, type: string, url: string, size: int, mime_type: string, last_modified: int, is_favourite: bool}
     */
    private function fileEntryFromPath(string $file, FilesystemAdapter $disk): array
    {
        return $this->buildFileEntry($file, (int) $disk->size($file), (int) $disk->lastModified($file), $disk, true);
    }

    /**
     * @return array{name: string, path: string, type: string, url: string, size: int, mime_type: string, last_modified: int, is_favourite: bool}
     */
    private function buildFileEntry(string $file, int $size, int $lastModified, FilesystemAdapter $disk, bool $isFavourite): array
    {
        return [
            'name' => basename($file),
            'path' => $file,
            'type' => 'file',
            'url' => url($this->encodePath($disk->url($file))),
            'size' => $size,
            'mime_type' => $this->mimeTypeFor($file),
            'last_modified' => $lastModified,
            'is_favourite' => $isFavourite,
        ];
    }

    private function mimeTypeFor(string $file): string
    {
        $mimeTypes = MimeTypes::getDefault()->getMimeTypes(strtolower(pathinfo($file, PATHINFO_EXTENSION)));

        foreach ($mimeTypes as $mimeType) {
            if (str_starts_with($mimeType, 'audio/') || str_starts_with($mimeType, 'video/') || str_starts_with($mimeType, 'image/')) {
                return $mimeType;
            }
        }

        return $mimeTypes[0] ?? 'application/octet-stream';
    }

    private function encodePath(string $url): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $url)));
    }
}
