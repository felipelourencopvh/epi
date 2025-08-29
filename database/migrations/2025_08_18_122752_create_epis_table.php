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
        Schema::create('epis', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('ca')->nullable();             // Certificado de Aprovação
            $table->date('validade_ca')->nullable();
            $table->string('unidade_medida')->default('UN'); // UN, PAR, CX...
            $table->boolean('reutilizavel')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('epis');
    }
};
