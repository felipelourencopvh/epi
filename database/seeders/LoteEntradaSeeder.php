<?php

namespace Database\Seeders;

use App\Models\Epi;
use App\Models\LoteEntrada;
use App\Models\Unidade;
use Illuminate\Database\Seeder;

class LoteEntradaSeeder extends Seeder
{
    public function run(): void
    {
        $almox = Unidade::where('nome','ALMOX')->first();

        foreach (Epi::all() as $epi) {
            LoteEntrada::create([
                'epi_id'       => $epi->id,
                'unidade_id'   => $almox->id,
                'data_entrada' => now()->toDateString(),
                'nf_numero'    => 'NF-0001',
                'valor_unit'   => 15.50,
                'quantidade'   => 50,
            ]);
        }
    }
}
