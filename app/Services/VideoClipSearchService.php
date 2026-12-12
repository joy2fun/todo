<?php

namespace App\Services;

use App\Models\TranscriptSegment;
use App\Models\TranscriptWord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class VideoClipSearchService
{
    /**
     * Search transcript segments and return video clip player parameters.
     *
     * @param  array<int, int>  $collectionIds
     * @return array<int, array{url: string, start: float, end: float, title: string, description: string}>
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

        $segmentsFromScout = $search->query($filterQuery)->get();

        $wordSegmentIds = $this->segmentIdsFromWords($keyword);
        $segmentsFromWords = collect();

        if ($wordSegmentIds->isNotEmpty()) {
            $wordQuery = TranscriptSegment::query()->whereIn('id', $wordSegmentIds);
            $filterQuery($wordQuery);
            $segmentsFromWords = $wordQuery->get();
        }

        return $segmentsFromScout
            ->concat($segmentsFromWords)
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

    /**
     * @return Collection<int, int>
     */
    private function segmentIdsFromWords(string $keyword): Collection
    {
        $normalizedKeyword = Str::lower(preg_replace('/[^\p{L}\p{N}]+/u', '', $keyword) ?? '');

        return TranscriptWord::query()
            ->whereNotNull('segment_id')
            ->where(function (Builder $query) use ($keyword, $normalizedKeyword): void {
                $query->where('word', 'like', '%'.$this->escapeLike($keyword).'%')
                    ->orWhere('normalized_word', 'like', '%'.$this->escapeLike($normalizedKeyword).'%');
            })
            ->pluck('segment_id')
            ->unique();
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
