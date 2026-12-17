<?php

use App\Http\Controllers\EndpointController;
use App\Http\Controllers\FileBrowserController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\VideoClipPlayerController;
use App\Http\Controllers\VideoSegmentPlaylistController;
use App\Livewire\TodoDashboard;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpFoundation\Response;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', TodoDashboard::class)
    ->name('todos')
    ->middleware('auth');

Route::get('/playlists/{playlist}/player', [PlaylistController::class, 'player'])
    ->name('playlists.player');

Route::get('/video-clips', [VideoClipPlayerController::class, 'index'])
    ->name('video-player')
    ->middleware(FilamentAuthenticate::class);

Route::get('/video-collections/{videoCollection}', [VideoClipPlayerController::class, 'collection'])
    ->name('video-collection-player')
    ->middleware(FilamentAuthenticate::class);

Route::get('/video-segment-playlists/{videoSegmentPlaylist}/player', [VideoSegmentPlaylistController::class, 'player'])
    ->name('video-segment-playlists.player')
    ->middleware(FilamentAuthenticate::class);

Route::post('/video-segment-playlists/segments', [VideoSegmentPlaylistController::class, 'storeSegment'])
    ->name('video-segment-playlists.segments.store')
    ->middleware(FilamentAuthenticate::class);

Route::any('/echo', function (Request $request) {
    Log::warning('echo received', [
        'method' => $request->method(),
        'body' => $request->getContent(),
    ]);

    return response('', Response::HTTP_NO_CONTENT);
})->withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
    SubstituteBindings::class,
]);

Route::get('/api/files', [FileBrowserController::class, 'index'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);

Route::get('/api/files/favourites', [FileBrowserController::class, 'favourites'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);

Route::post('/api/files/favourite', [FileBrowserController::class, 'favourite'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);

Route::get('/api/video-segments', [FileBrowserController::class, 'captions'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);

Route::post('/api/playback-history', [FileBrowserController::class, 'addToHistory'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);

Route::delete('/api/playback-history', [FileBrowserController::class, 'removeFromHistory'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);

Route::get('/api/playback-history', [FileBrowserController::class, 'history'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);

Route::any('/{endpointPath}', EndpointController::class)
    ->where('endpointPath', '.*')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        SubstituteBindings::class,
    ]);
