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
            $table->string('matricula')->unique();
            $table->string('turma')->nullable();
            $table->enum('role', ['aluno', 'monitor', 'coordenador'])->default('aluno');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['matricula']);
            $table->dropColumn(['matricula', 'turma', 'role']);
        });
    }
};
