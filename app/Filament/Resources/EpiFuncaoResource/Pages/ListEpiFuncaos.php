<?php

namespace App\Filament\Resources\EpiFuncaoResource\Pages;

use App\Filament\Resources\EpiFuncaoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEpiFuncaos extends ListRecords
{
    protected static string $resource = EpiFuncaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
