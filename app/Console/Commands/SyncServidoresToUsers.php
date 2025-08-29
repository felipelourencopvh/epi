<?php

namespace App\Console\Commands;

use App\Models\Servidor;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SyncServidoresToUsers extends Command
{
    protected $signature = 'epis:sync-servidores';
    protected $description = 'Cria/atualiza contas em users para cada servidor (login por matrícula).';

    public function handle()
    {
        $count = 0;
        Servidor::whereNull('user_id')->chunkById(200, function($chunk) use (&$count) {
            foreach ($chunk as $srv) {
                $user = User::create([
                    'name'      => $srv->nome,
                    'email'     => null,                   // não exige e-mail
                    'matricula' => $srv->matricula,        // login do servidor
                    'password'  => Hash::make(Str::random(10)), // senha inicial aleatória
                    'role'      => 'SERVIDOR',
                ]);
                $srv->update(['user_id' => $user->id]);
                $count++;
            }
        });

        $this->info("Contas criadas/ligadas: {$count}");
        return self::SUCCESS;
    }
}
