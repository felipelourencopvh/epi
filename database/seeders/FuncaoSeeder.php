<?php

namespace Database\Seeders;

use App\Models\Funcao;
use Illuminate\Database\Seeder;

class FuncaoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Eletricista','Motorista','Servente'] as $nome) {
            Funcao::firstOrCreate(['nome' => $nome], ['ativo' => true]);
        }
    }
}
