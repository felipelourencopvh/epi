<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('entrega_recusas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrega_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entrega_item_id')->constrained('entrega_itens')->cascadeOnDelete();
            $table->text('motivo');
            $table->boolean('assinado')->default(false);
            $table->string('pdf_path')->nullable();
            $table->string('hash_token')->nullable();
            $table->timestamp('assinada_em')->nullable();
            $table->foreignId('assinante_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entrega_recusas');
    }
};
