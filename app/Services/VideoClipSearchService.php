<?php

namespace App\Services;

use App\Models\TranscriptSegment;
use Illuminate\Database\Eloquent\Builder;

class VideoClipSearchService
{
    /**
     * Search transcript segments and return video clip player parameters.
     *
     * @param  array<int, int>  $collectionIds
     * @return array<int, array{url: string, start: float, end: float, title: string, description: string, segmentId: int, videoId: int, collectionId: int|null}>
     */
    public function search(string $keyword, array $collectionIds = []): array
    {
        $keyword = trim($keyword);
        $collectionIds = $this->normalizeCollectionIds($collectionIds);

        if ($keyword === '') {
            return [];
        }

        $usesTypesenseFilter = config('scout.driver') === 'typesense';
        $searchQuery = $usesTypesenseFilter ? '"'.$keyword.'"' : $keyword;

        $filterQuery = function (Builder $query) use ($collectionIds): void {
            $query->with('video.collection');

            if ($collectionIds !== []) {
                $query->whereHas('video', fn (Builder $videoQuery): Builder => $videoQuery
                    ->whereIn('videos.video_collection_id', $collectionIds));
            }
        };

        $search = TranscriptSegment::search($searchQuery, $usesTypesenseFilter ? null : $filterQuery);

        if ($usesTypesenseFilter && $collectionIds !== []) {
            $search->whereIn('video_collection_id', $collectionIds);
        }

        $segments = $search->query($filterQuery)->get();

        return $segments
            ->unique('id')
            ->sortBy([
                ['video_id', 'asc'],
                ['start_ms', 'asc'],
            ])
            ->map(fn (TranscriptSegment $segment): array => [
                'url' => $segment->video->url,
                'start' => round($segment->start_ms / 1000, 3),
                'end' => round($segment->end_ms / 1000, 3),
                'title' => $segment->video->title,
                'description' => $segment->text,
                'segmentId' => $segment->id,
                'videoId' => $segment->video_id,
                'collectionId' => $segment->video->video_collection_id,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<mixed>  $collectionIds
     * @return array<int, int>
     */
    private function normalizeCollectionIds(array $collectionIds): array
    {
        return collect($collectionIds)
            ->map(fn (mixed $value): int|false => filter_var($value, FILTER_VALIDATE_INT))
            ->filter(fn (int|false $id): bool => $id !== false && $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
