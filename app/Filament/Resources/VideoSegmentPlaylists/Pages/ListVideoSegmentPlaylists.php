<?php

namespace App\Filament\Resources\VideoSegmentPlaylists\Pages;

use App\Filament\Resources\VideoSegmentPlaylists\VideoSegmentPlaylistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVideoSegmentPlaylists extends ListRecords
{
    protected static string $resource = VideoSegmentPlaylistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
