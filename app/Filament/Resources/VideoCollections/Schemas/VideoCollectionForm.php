<?php

namespace App\Filament\Resources\VideoCollections\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class VideoCollectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('path')
                    ->label('Server path')
                    ->helperText('Folder name under the public files disk, used to build video URLs.')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
            ]);
    }
}
