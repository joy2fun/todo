<?php

namespace App\Http\Controllers;

use App\Services\VideoClipSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class VideoClipPlayerController extends Controller
{
    public function index(Request $request, VideoClipSearchService $searchService): View
    {
        $keyword = trim($request->string('keyword')->toString());

        return view('video-player', [
            'keyword' => $keyword,
            'params' => $searchService->search($keyword),
        ]);
    }
}
