<?php

namespace App\Filament\Resources\VideoSegmentPlaylists\Pages;

use App\Filament\Resources\VideoSegmentPlaylists\VideoSegmentPlaylistResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVideoSegmentPlaylist extends EditRecord
{
    protected static string $resource = VideoSegmentPlaylistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
