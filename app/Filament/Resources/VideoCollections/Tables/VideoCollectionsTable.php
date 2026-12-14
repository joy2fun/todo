<?php

namespace App\Filament\Resources\VideoCollections\Tables;

use App\Models\VideoCollection;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

class VideoCollectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextInputColumn::make('title')
                    ->rules(['required', 'max:255']),
                TextInputColumn::make('path')
                    ->label('Server path')
                    ->rules(fn (VideoCollection $record): array => [
                        'required',
                        'max:255',
                        Rule::unique('video_collections', 'path')->ignore($record->getKey()),
                    ]),
                TextColumn::make('videos_count')
                    ->label('Videos')
                    ->counts('videos'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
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
                    ->url(fn (VideoCollection $record): string => route('video-collection-player', $record), shouldOpenInNewTab: true),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
