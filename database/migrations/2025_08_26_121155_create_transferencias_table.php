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
        Schema::create('transferencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('origem_unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('destino_unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->string('status')->default('ABERTA'); // ABERTA, ENVIADA, RECEBIDA, CANCELADA
            $table->string('hash_token',64)->nullable()->unique();
            $table->string('pdf_path')->nullable(); // comprovante (solicitação/envio)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transferencias');
    }
};
