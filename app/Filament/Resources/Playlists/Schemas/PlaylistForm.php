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
                    ->columnSpanFull()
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
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('clips')
                            ->relationship()
                            ->reorderable()
                            ->orderColumn('sort_order')
                            ->schema([
                                TextInput::make('video_id')
                                    ->label('Video ID')
                                    ->hiddenLabel()
                                    ->required()
                                    ->maxLength(20)
                                    ->placeholder('Video ID')
                                    ->columnSpan(2),
                                TextInput::make('title')
                                    ->hiddenLabel()
                                    ->maxLength(255)
                                    ->placeholder('Title')
                                    ->columnSpan(3),
                                TextInput::make('start')
                                    ->label('Start (seconds)')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->placeholder('Start (s)')
                                    ->columnSpan(1),
                                TextInput::make('end')
                                    ->label('End (seconds)')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->minValue(0)
                                    ->placeholder('End (s)')
                                    ->columnSpan(1),
                                Textarea::make('description')
                                    ->hiddenLabel()
                                    ->rows(1)
                                    ->placeholder('Description')
                                    ->columnSpan(5),
                            ])
                            ->columns(12)
                            ->itemLabel(fn (?array $state): ?string => $state['title'] ?? ($state['video_id'] ?? null) ?? null),
                    ]),
            ]);
    }
}
