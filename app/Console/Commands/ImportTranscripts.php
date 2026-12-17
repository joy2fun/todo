<?php

namespace App\Console\Commands;

use App\Models\TranscriptSegment;
use App\Models\TranscriptWord;
use App\Models\Video;
use App\Models\VideoCollection;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use JsonException;
use Throwable;

#[Signature('app:import-transcripts {folder : Directory containing transcript JSON files} {--title= : Collection title, defaults to the folder name} {--path= : Collection server path, defaults to the folder name} {--extension=mp4 : Extension used for imported video keys, e.g. mp4 or webm} {--word : Import individual transcript words}')]
#[Description('Batch import transcript JSON files into videos and segments, optionally importing words')]
class ImportTranscripts extends Command
{
    private const MIN_CONFIDENCE = 0.8;

    public function handle(): int
    {
        $folder = $this->argument('folder');

        if (! File::isDirectory($folder)) {
            $this->error("Directory does not exist: {$folder}");

            return self::FAILURE;
        }

        $jsonFiles = File::glob(rtrim($folder, '/').'/*.json');

        if ($jsonFiles === []) {
            $this->warn("No JSON files found in: {$folder}");

            return self::SUCCESS;
        }

        $defaultName = basename(rtrim($folder, '/\\'));
        $title = (string) ($this->option('title') ?: $defaultName);
        $collectionPath = (string) ($this->option('path') ?: $defaultName);
        $extensionOption = (string) ($this->option('extension') ?? 'mp4');
        $extension = str_starts_with($extensionOption, '.') ? substr($extensionOption, 1) : $extensionOption;
        $importWords = (bool) $this->option('word');

        if (preg_match('/^[a-zA-Z0-9]+$/', $extension) !== 1) {
            $this->error("Invalid extension: {$extensionOption}");

            return self::FAILURE;
        }

        $collection = VideoCollection::updateOrCreate(
            ['path' => $collectionPath],
            ['title' => $title],
        );

        $this->line("Collection: {$collection->title} ({$collection->path}), extension: .{$extension}");

        $imported = 0;
        $failed = 0;

        TranscriptSegment::withoutSyncingToSearch(function () use ($jsonFiles, $collection, $extension, $importWords, &$imported, &$failed): void {
            foreach ($jsonFiles as $path) {
                try {
                    $this->importFile($path, $collection, $extension, $importWords);
                    $imported++;
                    $this->line('  Imported: '.basename($path));
                } catch (Throwable $exception) {
                    $failed++;
                    $this->error('  Failed: '.basename($path).' - '.$exception->getMessage());
                }
            }
        });

        $this->info("Done. {$imported} imported, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function importFile(string $path, VideoCollection $collection, string $extension, bool $importWords): void
    {
        try {
            $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new \RuntimeException('Invalid JSON: '.$exception->getMessage(), previous: $exception);
        }

        if (! is_array($data)) {
            throw new \RuntimeException('Expected a JSON object.');
        }

        $requiredKeys = $importWords
            ? ['fileName', 'durationMs', 'wordTimestamps']
            : ['fileName', 'durationMs'];

        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $data)) {
                throw new \RuntimeException("Missing required key: {$key}");
            }
        }

        DB::transaction(function () use ($data, $collection, $extension, $importWords): void {
            $video = Video::create([
                'video_collection_id' => $collection->id,
                's3_key' => $this->replaceExtension($data['fileName'], $extension),
                'title' => pathinfo($data['fileName'], PATHINFO_FILENAME),
                'duration_ms' => $data['durationMs'],
            ]);

            $segmentRanges = [];

            foreach ($data['transcriptSegments'] ?? [] as $segment) {
                $model = TranscriptSegment::create([
                    'video_id' => $video->id,
                    'start_ms' => $segment['startMs'],
                    'end_ms' => $segment['endMs'],
                    'text' => $segment['text'],
                ]);

                if (isset($segment['wordRange'])) {
                    $segmentRanges[] = [
                        'id' => $model->id,
                        'start' => $segment['wordRange']['startIndex'],
                        'end' => $segment['wordRange']['endIndexExclusive'],
                    ];
                }
            }

            if ($importWords) {
                foreach ($data['wordTimestamps'] as $index => $timestamp) {
                    if (($timestamp['confidence'] ?? 1.0) < self::MIN_CONFIDENCE) {
                        continue;
                    }

                    $segmentId = null;

                    foreach ($segmentRanges as $range) {
                        if ($index >= $range['start'] && $index < $range['end']) {
                            $segmentId = $range['id'];

                            break;
                        }
                    }

                    TranscriptWord::create([
                        'video_id' => $video->id,
                        'segment_id' => $segmentId,
                        'word' => $timestamp['word'],
                        'normalized_word' => $this->normalizeWord($timestamp['word']),
                        'start_ms' => $timestamp['startMs'],
                        'end_ms' => $timestamp['endMs'],
                    ]);
                }
            }
        });
    }

    private function replaceExtension(string $fileName, string $extension): string
    {
        return (preg_replace('/\.[^.\/]*$/u', '', $fileName) ?? $fileName).'.'.$extension;
    }

    private function normalizeWord(string $word): string
    {
        return Str::lower(preg_replace('/[^\p{L}\p{N}]+/u', '', $word) ?? '');
    }
}
