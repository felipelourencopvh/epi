<?php

namespace Database\Seeders;

use App\Models\Unidade;
use Illuminate\Database\Seeder;

class UnidadeSeeder extends Seeder
{
    public function run(): void
    {
        Unidade::firstOrCreate(['nome' => 'ALMOX'], ['tipo' => 'ALMOX', 'ativo' => true]);
        Unidade::firstOrCreate(['nome' => 'UNIDADE CENTRAL'], ['tipo' => 'UNIDADE', 'ativo' => true]);
    }
}
