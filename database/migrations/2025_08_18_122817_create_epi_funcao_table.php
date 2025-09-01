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
        Schema::create('epi_funcao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('epi_id')
                ->constrained('epis')
                ->cascadeOnDelete();

            $table->foreignId('funcao_id')
                ->constrained('funcoes')
                ->cascadeOnDelete();

            $table->boolean('obrigatorio')->default(true); // obrigatório x eventual
            $table->unsignedInteger('periodicidade_dias')->nullable(); // média de troca
            $table->timestamps();

            // índice único para garantir que um mesmo EPI não seja vinculado duas vezes à mesma função
            $table->unique(['epi_id', 'funcao_id'], 'epi_funcao_epi_id_funcao_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('epi_funcao');
    }
};
