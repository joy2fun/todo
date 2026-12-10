<?php

namespace App\Http\Controllers;

use App\Models\TranscriptSegment;
use App\Models\TranscriptWord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VideoClipPlayerController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim($request->string('keyword')->toString());

        $params = $keyword === '' ? [] : $this->search($keyword);

        return view('video-player', [
            'keyword' => $keyword,
            'params' => $params,
        ]);
    }

    private function search(string $keyword): array
    {
        $normalizedKeyword = $this->normalize($keyword);

        $segmentIdsFromWords = TranscriptWord::query()
            ->whereNotNull('segment_id')
            ->where(function ($query) use ($keyword, $normalizedKeyword): void {
                $query->where('word', 'like', '%'.$this->escapeLike($keyword).'%')
                    ->orWhere('normalized_word', 'like', '%'.$this->escapeLike($normalizedKeyword).'%');
            })
            ->pluck('segment_id')
            ->unique();

        return TranscriptSegment::query()
            ->with('video')
            ->where(function ($query) use ($keyword, $segmentIdsFromWords): void {
                $query->where('text', 'like', '%'.$this->escapeLike($keyword).'%')
                    ->orWhereIn('id', $segmentIdsFromWords);
            })
            ->orderBy('video_id')
            ->orderBy('start_ms')
            ->get()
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

    private function normalize(string $value): string
    {
        return Str::lower(preg_replace('/[^\p{L}\p{N}]+/u', '', $value) ?? '');
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
