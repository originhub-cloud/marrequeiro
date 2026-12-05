<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O mural passa a exigir aprovação da equipe: a reclamação só aparece depois de revisada.
 * Substitui o antigo "ocultar do mural" (que agia só depois de o conteúdo já estar público).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->timestamp('mural_approved_at')->nullable()->after('archived_at')->index();
            $table->foreignId('mural_approved_by')->nullable()->after('mural_approved_at')->constrained('users')->nullOnDelete();
        });
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropIndex(['hidden_from_mural_at']);
            $table->dropColumn('hidden_from_mural_at');
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->timestamp('hidden_from_mural_at')->nullable()->index();
        });
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mural_approved_by');
            $table->dropIndex(['mural_approved_at']);
            $table->dropColumn('mural_approved_at');
        });
    }
};
