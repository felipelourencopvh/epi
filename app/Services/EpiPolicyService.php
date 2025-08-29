<?php
namespace App\Services;

use App\Models\Epi;
use App\Models\Servidor;
use App\Models\Unidade;

class EpiPolicyService
{
    // Valida EPI por função (se estiver mapeado em epi_funcao)
    public static function allowedForFuncionario(Epi $epi, ?Servidor $servidor): bool
    {
        if (!$servidor || !$servidor->funcao_id) return true; // liberal se não mapeado
        return $epi->funcoes()->where('funcoes.id',$servidor->funcao_id)->exists();
    }

    // Valida EPI por unidade (se houver mapeamento em epi_unidade; liberal se não houver)
    public static function allowedForUnidade(Epi $epi, ?Unidade $unidade): bool
    {
        if (!$unidade) return true;
        $hasMap = \DB::table('epi_unidade')->exists();
        if (!$hasMap) return true;
        return $epi->unidadesPermitidas()->where('unidades.id',$unidade->id)->exists();
    }
}
