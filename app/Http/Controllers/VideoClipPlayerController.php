<?php

namespace App\Http\Controllers;

use App\Models\TranscriptSegment;
use App\Models\Video;
use App\Models\VideoCollection;
use App\Models\VideoSegmentPlaylist;
use App\Services\VideoClipSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class VideoClipPlayerController extends Controller
{
    public function index(Request $request, VideoClipSearchService $searchService): View
    {
        $keyword = trim($request->string('keyword')->toString());
        $collections = VideoCollection::query()->orderBy('title')->get();
        $playlistsForSave = VideoSegmentPlaylist::query()->orderBy('title')->get();
        $availableCollectionIds = $collections->modelKeys();

        $selectedCollectionIds = collect($request->input('collections', []))
            ->map(fn (mixed $value): int|false => filter_var($value, FILTER_VALIDATE_INT))
            ->filter(fn (int|false $id): bool => $id !== false && in_array($id, $availableCollectionIds, true))
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('video-player', [
            'keyword' => $keyword,
            'params' => $searchService->search($keyword, $selectedCollectionIds),
            'collections' => $collections,
            'selectedCollectionIds' => $selectedCollectionIds,
            'playlist' => null,
            'saveSegmentRoute' => route('video-segment-playlists.segments.store'),
            'playlistsForSave' => $playlistsForSave,
        ]);
    }

    public function collection(Request $request, VideoCollection $videoCollection): View
    {
        $videos = $videoCollection->videos()
            ->with(['segments' => function (HasMany $query): void {
                $query->orderBy('start_ms')->orderBy('id');
            }])
            ->orderBy('title')
            ->orderBy('id')
            ->get()
            ->map(fn (Video $video): array => [
                'id' => $video->id,
                'title' => $video->title,
                'url' => $video->url,
                'segments' => $video->segments
                    ->map(fn (TranscriptSegment $segment): array => [
                        'id' => $segment->id,
                        'start' => round($segment->start_ms / 1000, 3),
                        'end' => round($segment->end_ms / 1000, 3),
                        'text' => $segment->text,
                    ])
                    ->all(),
            ])
            ->all();

        return view('video-collection-player', [
            'videoCollection' => $videoCollection,
            'videos' => $videos,
            'initialVideoId' => $request->integer('video') ?: ($videos[0]['id'] ?? null),
            'initialSegmentId' => $request->integer('segment') ?: null,
        ]);
    }
}
