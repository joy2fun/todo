<?php

namespace App\Filament\Resources\VideoSegmentPlaylists\Tables;

use App\Models\VideoSegmentPlaylist;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VideoSegmentPlaylistsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('notes')
                    ->limit(60)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('segments_count')
                    ->label('Segments')
                    ->counts('segments')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('play')
                    ->label('Play')
                    ->icon('heroicon-o-play')
                    ->url(fn (VideoSegmentPlaylist $record): string => route('video-segment-playlists.player', $record), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
