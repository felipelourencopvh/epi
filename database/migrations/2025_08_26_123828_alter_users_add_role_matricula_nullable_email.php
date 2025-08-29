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
        Schema::table('users', function (Blueprint $table) {
            // permitir contas sem e-mail (servidor usará matrícula)
            $table->string('email')->nullable()->change();

            // matrícula para login de servidor (única)
            $table->string('matricula')->nullable()->unique()->after('email');

            // papel do usuário: ADMIN, RESPONSAVEL, SERVIDOR
            $table->string('role')->default('ADMIN')->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['matricula','role']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
