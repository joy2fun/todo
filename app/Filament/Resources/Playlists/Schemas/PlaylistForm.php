<?php

namespace App\Filament\Resources\Playlists\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlaylistForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Playlist')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('notes')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
                Section::make('Clips')
                    ->schema([
                        Repeater::make('clips')
                            ->relationship()
                            ->reorderable()
                            ->orderColumn('sort_order')
                            ->schema([
                                TextInput::make('video_id')
                                    ->label('Video ID')
                                    ->required()
                                    ->maxLength(20)
                                    ->placeholder('aqz-KE-bpKQ'),
                                TextInput::make('title')
                                    ->maxLength(255),
                                TextInput::make('start')
                                    ->label('Start (seconds)')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0),
                                TextInput::make('end')
                                    ->label('End (seconds)')
                                    ->numeric()
                                    ->minValue(0),
                                Textarea::make('description')
                                    ->rows(2),
                            ])
                            ->columns(3)
                            ->itemLabel(fn (?array $state): ?string => $state['title'] ?? ($state['video_id'] ?? null) ?? null),
                    ]),
            ]);
    }
}
