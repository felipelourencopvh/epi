<?php

namespace App\Filament\Resources\LoteEntradaResource\Pages;

use App\Filament\Resources\LoteEntradaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLoteEntradas extends ListRecords
{
    protected static string $resource = LoteEntradaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
