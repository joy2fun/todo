<?php

namespace App\Filament\Resources\VideoCollections\Tables;

use App\Models\VideoCollection;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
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
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
