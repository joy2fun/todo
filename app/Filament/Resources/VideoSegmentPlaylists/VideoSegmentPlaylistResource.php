<?php

namespace App\Filament\Resources\VideoSegmentPlaylists;

use App\Filament\Resources\VideoSegmentPlaylists\Pages\CreateVideoSegmentPlaylist;
use App\Filament\Resources\VideoSegmentPlaylists\Pages\EditVideoSegmentPlaylist;
use App\Filament\Resources\VideoSegmentPlaylists\Pages\ListVideoSegmentPlaylists;
use App\Filament\Resources\VideoSegmentPlaylists\Schemas\VideoSegmentPlaylistForm;
use App\Filament\Resources\VideoSegmentPlaylists\Tables\VideoSegmentPlaylistsTable;
use App\Models\VideoSegmentPlaylist;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class VideoSegmentPlaylistResource extends Resource
{
    protected static ?string $model = VideoSegmentPlaylist::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|UnitEnum|null $navigationGroup = 'Videos';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Video Segment Playlists';

    protected static ?string $modelLabel = 'Video Segment Playlist';

    protected static ?string $pluralModelLabel = 'Video Segment Playlists';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return VideoSegmentPlaylistForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VideoSegmentPlaylistsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVideoSegmentPlaylists::route('/'),
            'create' => CreateVideoSegmentPlaylist::route('/create'),
            'edit' => EditVideoSegmentPlaylist::route('/{record}/edit'),
        ];
    }
}
