<?php

namespace Database\Seeders;

use App\Models\Servidor;
use App\Models\Funcao;
use App\Models\Unidade;
use Illuminate\Database\Seeder;

class ServidorSeeder extends Seeder
{
    public function run(): void
    {
        $func = Funcao::where('nome','Eletricista')->first();
        $uni  = Unidade::where('nome','UNIDADE CENTRAL')->first();

        Servidor::firstOrCreate(
            ['matricula'=>'0001'],
            ['nome'=>'João da Silva','funcao_id'=>$func?->id,'unidade_id'=>$uni?->id,'status'=>'ATIVO']
        );
    }
}
