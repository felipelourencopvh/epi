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
        Schema::table('entregas', function (Blueprint $table) {
            $table->foreignId('solicitacao_id')->nullable()
                ->constrained('solicitacoes')->nullOnDelete();
            $table->string('hash_token',64)->nullable()->unique();
            $table->string('pdf_path')->nullable();
            $table->foreignId('assinante_user_id')->nullable()
                ->constrained('users')->nullOnDelete(); // quem digitou a senha
            $table->dateTime('assinada_em')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('entregas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('solicitacao_id');
            $table->dropColumn(['hash_token','pdf_path','assinante_user_id','assinada_em']);
        });
    }

};
