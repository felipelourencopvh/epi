<?php

namespace Database\Seeders;

use App\Models\Epi;
use App\Models\EpiFuncao;
use App\Models\Funcao;
use Illuminate\Database\Seeder;

class EpiSeeder extends Seeder
{
    public function run(): void
    {
        $dados = [
            ['nome'=>'Capacete classe B', 'ca'=>'12345', 'validade_ca'=>now()->addYear(), 'unidade_medida'=>'UN'],
            ['nome'=>'Luva isolante 13kV', 'ca'=>'67890', 'validade_ca'=>now()->addMonths(10), 'unidade_medida'=>'PAR'],
            ['nome'=>'Óculos de proteção', 'ca'=>'13579', 'validade_ca'=>now()->addMonths(6), 'unidade_medida'=>'UN'],
        ];

        foreach ($dados as $d) {
            Epi::firstOrCreate(['nome'=>$d['nome']], $d);
        }

        // Vincular EPIs à função Eletricista (obrigatórios)
        $eletricista = Funcao::where('nome','Eletricista')->first();
        if ($eletricista) {
            foreach (Epi::pluck('id') as $epiId) {
                EpiFuncao::firstOrCreate(
                    ['epi_id'=>$epiId,'funcao_id'=>$eletricista->id],
                    ['obrigatorio'=>true,'periodicidade_dias'=>180]
                );
            }
        }
    }
}
