<?php

namespace App\Http\Controllers;

use App\Models\VideoCollection;
use App\Services\VideoClipSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class VideoClipPlayerController extends Controller
{
    public function index(Request $request, VideoClipSearchService $searchService): View
    {
        $keyword = trim($request->string('keyword')->toString());
        $collections = VideoCollection::query()->orderBy('title')->get();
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
        ]);
    }
}
