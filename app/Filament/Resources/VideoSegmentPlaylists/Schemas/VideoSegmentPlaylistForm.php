<?php

namespace App\Filament\Resources\VideoSegmentPlaylists\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VideoSegmentPlaylistForm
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
                Section::make('Segments')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('segments')
                            ->relationship()
                            ->reorderable()
                            ->orderColumn('sort_order')
                            ->schema([
                                TextInput::make('url')
                                    ->label('Media URL')
                                    ->hiddenLabel()
                                    ->url()
                                    ->required()
                                    ->placeholder('https://...')
                                    ->columnSpanFull(),
                                TextInput::make('video_id')
                                    ->label('Video ID')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->placeholder('Video ID')
                                    ->columnSpan(2),
                                TextInput::make('segment_id')
                                    ->label('Segment ID')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->minValue(1)
                                    ->placeholder('Segment ID')
                                    ->columnSpan(2),
                                TextInput::make('video_collection_id')
                                    ->label('Collection ID')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->minValue(1)
                                    ->placeholder('Collection ID')
                                    ->columnSpan(2),
                                TextInput::make('title')
                                    ->hiddenLabel()
                                    ->maxLength(255)
                                    ->placeholder('Title')
                                    ->columnSpan(2),
                                TextInput::make('start')
                                    ->label('Start (seconds)')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->placeholder('Start (s)')
                                    ->columnSpan(2),
                                TextInput::make('end')
                                    ->label('End (seconds)')
                                    ->hiddenLabel()
                                    ->numeric()
                                    ->minValue(0)
                                    ->placeholder('End (s)')
                                    ->columnSpan(2),
                                Textarea::make('description')
                                    ->hiddenLabel()
                                    ->rows(1)
                                    ->placeholder('Description')
                                    ->columnSpanFull(),
                            ])
                            ->columns(12)
                            ->itemLabel(fn (?array $state): ?string => $state['title'] ?? ($state['segment_id'] ?? ($state['video_id'] ?? null)) ?? null),
                    ]),
            ]);
    }
}
