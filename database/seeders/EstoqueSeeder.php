<?php

namespace Database\Seeders;

use App\Models\Epi;
use App\Models\Estoque;
use App\Models\Unidade;
use Illuminate\Database\Seeder;

class EstoqueSeeder extends Seeder
{
    public function run(): void
    {
        $almox = Unidade::where('nome','ALMOX')->first();
        foreach (Epi::all() as $epi) {
            Estoque::firstOrCreate(
                ['unidade_id'=>$almox->id, 'epi_id'=>$epi->id],
                ['qtd_atual'=>0,'qtd_minima'=>10]
            );
        }
    }
}
