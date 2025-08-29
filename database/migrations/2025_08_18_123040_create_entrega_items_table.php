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
        Schema::create('entrega_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrega_id')->constrained('entregas')->cascadeOnDelete();
            $table->foreignId('epi_id')->constrained('epis')->cascadeOnDelete();
            $table->unsignedInteger('quantidade');
            $table->string('mer')->nullable(); // PRIMEIRA_ENTREGA, DANO_JUSTIFICADO, DANO_PROPRIO, DEVOLUCAO/DEMISSAO
            $table->string('ca')->nullable(); // captura do CA no ato
            $table->date('data_devolucao')->nullable(); // se aplicável
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('entrega_items');
    }
};
