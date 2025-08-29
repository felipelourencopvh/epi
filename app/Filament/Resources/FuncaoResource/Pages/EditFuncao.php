<?php

namespace App\Filament\Resources\FuncaoResource\Pages;

use App\Filament\Resources\FuncaoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFuncao extends EditRecord
{
    protected static string $resource = FuncaoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
