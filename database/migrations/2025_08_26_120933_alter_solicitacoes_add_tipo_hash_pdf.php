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
        Schema::table('solicitacoes', function (Blueprint $table) {
            $table->string('tipo')->default('SERVIDOR');
            $table->foreignId('solicitante_unidade_id')->nullable()
                ->constrained('unidades')->nullOnDelete();
            $table->string('hash_token', 64)->nullable()->unique();
            $table->string('pdf_path')->nullable();
            $table->string('status')->default('ABERTA')->change();
        });
    }
    public function down(): void
    {
        Schema::table('solicitacoes', function (Blueprint $table) {
            $table->dropColumn(['tipo','solicitante_unidade_id','hash_token','pdf_path']);
        });
    }

};
