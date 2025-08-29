<?php

namespace App\Filament\Resources\EpiFuncaoResource\Pages;

use App\Filament\Resources\EpiFuncaoResource;
use App\Models\EpiFuncao;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreateEpiFuncao extends CreateRecord
{
    protected static string $resource = EpiFuncaoResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $state      = $this->form->getState();          // pega também os campos não-dehydrated
        $funcaoIds  = $state['funcao_ids'] ?? [];

        $epiId       = $data['epi_id'];
        $obrigatorio = $data['obrigatorio'] ?? true;
        $periodo     = $data['periodicidade_dias'] ?? null;

        if (empty($funcaoIds)) {
            Notification::make()->title('Selecione pelo menos uma função.')->danger()->send();
            $this->halt();
        }

        $primeiro = null;

        DB::transaction(function () use ($funcaoIds, $epiId, $obrigatorio, $periodo, &$primeiro) {
            foreach ($funcaoIds as $funcaoId) {
                $r = EpiFuncao::updateOrCreate(
                    ['epi_id' => $epiId, 'funcao_id' => $funcaoId],
                    ['obrigatorio' => $obrigatorio, 'periodicidade_dias' => $periodo]
                );
                $primeiro ??= $r;
            }
        });

        Notification::make()
            ->title('Relacionamentos criados/atualizados com sucesso.')
            ->success()
            ->send();

        return $primeiro; // Filament precisa de um Model para seguir o fluxo
    }

    // Evita cair na tela de edição de um único registro
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
