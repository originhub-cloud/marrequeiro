<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulário simplificado: a categoria passa a ser opcional e a localização
 * deixa de ser pedida ao morador (a comunidade é pequena).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->foreignId('complaint_category_id')->nullable()->change();
            $table->string('street', 160)->nullable()->change();
            $table->string('region', 120)->nullable()->change();
        });

        // Publicações do mural e demandas coletivas também não exigem mais a região
        Schema::table('community_posts', function (Blueprint $table) {
            $table->string('region', 120)->nullable()->change();
        });
        Schema::table('collective_demands', function (Blueprint $table) {
            $table->string('region', 120)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Não é possível tornar as colunas obrigatórias de novo sem perder registros sem categoria/local.
    }
};
