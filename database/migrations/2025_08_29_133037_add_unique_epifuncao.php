<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('epi_funcao', function (Blueprint $table) {
            $table->unique(['epi_id', 'funcao_id'], 'epi_funcao_epi_id_funcao_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('epi_funcao', function (Blueprint $table) {
            $table->dropUnique('epi_funcao_epi_id_funcao_id_unique');
        });
    }
};
