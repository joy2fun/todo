<?php

namespace App\Http\Controllers;

use App\Models\VideoSegment;
use App\Models\VideoSegmentPlaylist;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VideoSegmentPlaylistController extends Controller
{
    public function player(VideoSegmentPlaylist $videoSegmentPlaylist): View
    {
        return view('video-player', [
            'keyword' => '',
            'params' => $videoSegmentPlaylist->segments->map(fn (VideoSegment $segment): array => [
                'url' => $segment->url,
                'start' => (float) $segment->start,
                'end' => $segment->end === null ? null : (float) $segment->end,
                'title' => $segment->title,
                'description' => $segment->description,
                'segmentId' => (int) ($segment->segment_id ?? $segment->id),
                'videoId' => (int) $segment->video_id,
                'collectionId' => $segment->video_collection_id,
            ])->values()->all(),
            'collections' => new Collection,
            'selectedCollectionIds' => [],
            'playlist' => $videoSegmentPlaylist,
            'saveSegmentRoute' => null,
            'playlistsForSave' => new Collection,
        ]);
    }

    public function storeSegment(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'playlist_id' => ['nullable', 'integer', Rule::exists('video_segment_playlists', 'id')],
            'new_playlist_title' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'string', 'max:2048'],
            'video_id' => ['required', 'integer', Rule::exists('videos', 'id')],
            'segment_id' => ['nullable', 'integer', Rule::exists('transcript_segments', 'id')],
            'video_collection_id' => ['nullable', 'integer', Rule::exists('video_collections', 'id')],
            'start' => ['required', 'numeric', 'min:0'],
            'end' => ['nullable', 'numeric', 'min:0', 'gt:start'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if (empty($validated['playlist_id']) && empty($validated['new_playlist_title'])) {
            throw ValidationException::withMessages([
                'new_playlist_title' => 'Choose a playlist or enter a new playlist title.',
            ]);
        }

        $playlist = ($validated['playlist_id'] ?? null)
            ? VideoSegmentPlaylist::query()->findOrFail($validated['playlist_id'])
            : VideoSegmentPlaylist::query()->create(['title' => $validated['new_playlist_title'] ?? null]);

        $playlist->segments()->create([
            'video_collection_id' => $validated['video_collection_id'] ?? null,
            'video_id' => $validated['video_id'],
            'segment_id' => $validated['segment_id'] ?? null,
            'url' => $validated['url'],
            'start' => $validated['start'],
            'end' => $validated['end'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'sort_order' => ($playlist->segments()->max('sort_order') ?? -1) + 1,
        ]);

        $message = 'Segment saved to '.$playlist->title.'.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'playlist_url' => route('video-segment-playlists.player', $playlist),
            ]);
        }

        return redirect()->back()->with('status', $message);
    }
}
