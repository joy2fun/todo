<?php

namespace App\Filament\Resources\VideoCollections\Pages;

use App\Filament\Resources\VideoCollections\VideoCollectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVideoCollection extends EditRecord
{
    protected static string $resource = VideoCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
