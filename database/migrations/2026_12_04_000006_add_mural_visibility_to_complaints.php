<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            // A equipe pode retirar uma reclamação do mural público (ex.: texto com dado pessoal)
            $table->timestamp('hidden_from_mural_at')->nullable()->after('archived_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropColumn('hidden_from_mural_at');
        });
    }
};
