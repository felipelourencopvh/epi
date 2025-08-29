<?php

namespace App\Filament\Resources\EpiFuncaoResource\Pages;

use App\Filament\Resources\EpiFuncaoResource;
use App\Models\EpiFuncao;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditEpiFuncao extends EditRecord
{
    protected static string $resource = EpiFuncaoResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $epiId = $this->record->epi_id;

        $data['funcao_ids'] = EpiFuncao::where('epi_id', $epiId)
            ->pluck('funcao_id')
            ->all();

        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        $state      = $this->form->getState();  // inclui funcao_ids
        $epiId      = $record->epi_id;
        $funcaoIds  = $state['funcao_ids'] ?? [];

        $obrigatorio = $data['obrigatorio'] ?? true;
        $periodo     = $data['periodicidade_dias'] ?? null;

        DB::transaction(function () use ($epiId, $funcaoIds, $obrigatorio, $periodo) {
            $atuais   = EpiFuncao::where('epi_id', $epiId)->pluck('funcao_id')->all();
            $add      = array_diff($funcaoIds, $atuais);
            $remover  = array_diff($atuais, $funcaoIds);
            $manter   = array_intersect($atuais, $funcaoIds);

            foreach ($add as $funcaoId) {
                EpiFuncao::updateOrCreate(
                    ['epi_id' => $epiId, 'funcao_id' => $funcaoId],
                    ['obrigatorio' => $obrigatorio, 'periodicidade_dias' => $periodo]
                );
            }

            if (!empty($manter)) {
                EpiFuncao::where('epi_id', $epiId)
                    ->whereIn('funcao_id', $manter)
                    ->update(['obrigatorio' => $obrigatorio, 'periodicidade_dias' => $periodo]);
            }

            if (!empty($remover)) {
                EpiFuncao::where('epi_id', $epiId)
                    ->whereIn('funcao_id', $remover)
                    ->delete();
            }
        });

        Notification::make()->title('Relacionamentos atualizados.')->success()->send();

        // Não retornar para a página do registro (pode ter sido removido)
        return $record->refresh();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
