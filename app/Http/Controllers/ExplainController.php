<?php

namespace App\Http\Controllers;

use App\Ai\Agents\SegmentExplainer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExplainController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
        ]);

        $text = $validated['text'];
        $cacheKey = 'segment-explanation:v2:'.hash('sha256', $text);
        $wasCached = Cache::has($cacheKey);

        $explanation = Cache::remember(
            $cacheKey,
            now()->addDays(30),
            fn (): string => $this->withoutMarkdown((new SegmentExplainer)->prompt($text)->text),
        );

        return response()->json([
            'text' => $text,
            'explanation' => $explanation,
            'cached' => $wasCached,
        ]);
    }

    private function withoutMarkdown(string $text): string
    {
        return str_replace(['**', '__', '`'], '', $text);
    }
}
