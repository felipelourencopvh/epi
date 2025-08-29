<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('servidores', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('matricula')->unique();
            $table->foreignId('funcao_id')->nullable()->constrained('funcoes')->nullOnDelete();
            $table->foreignId('unidade_id')->nullable()->constrained('unidades')->nullOnDelete();
            $table->date('admissao')->nullable();
            $table->date('demissao')->nullable();
            $table->string('status')->default('ATIVO'); // ATIVO, INATIVO
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    // No create_servidores_table.php
    public function down(): void
    {
        Schema::dropIfExists('servidores'); // estava 'servidors'
    }

};
