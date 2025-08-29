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
        Schema::create('recusas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrega_item_id')->constrained('entrega_itens')->cascadeOnDelete();
            $table->text('justificativa')->nullable();
            $table->boolean('assinado')->default(false); // assinatura termo de recusa
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recusas');
    }
};
