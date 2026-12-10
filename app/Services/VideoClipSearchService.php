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
     * @return array<int, array{url: string, start: float, end: float, title: string, description: string}>
     */
    public function search(string $keyword): array
    {
        $keyword = trim($keyword);

        if ($keyword === '') {
            return [];
        }

        $segmentsFromScout = TranscriptSegment::search('"'. $keyword . '"')
            ->query(fn (Builder $query): Builder => $query->with('video'))
            ->get();

        // $segmentsFromWords = TranscriptSegment::query()
        //     ->with('video')
        //     ->whereIn('id', $this->segmentIdsFromWords($keyword))
        //     ->get();

        return $segmentsFromScout
            // ->concat($segmentsFromWords)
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
