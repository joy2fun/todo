<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use Illuminate\Http\Response;

class PlaylistController extends Controller
{
    public function player(Playlist $playlist): Response
    {
        $clips = $playlist->clips()->orderBy('sort_order')->get()->map(function ($clip) {
            return [
                'videoId' => $clip->video_id,
                'start' => $clip->start,
                'end' => $clip->end,
                'title' => $clip->title,
                'description' => $clip->description,
            ];
        })->values();

        return response()->view('playlists.player', [
            'playlist' => $playlist,
            'clips' => $clips,
        ]);
    }
}
