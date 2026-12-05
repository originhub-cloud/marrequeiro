<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Encaminhamentos cujo relatório a equipe publicou na página "Prestação de contas" */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forwarding_batches', function (Blueprint $table) {
            $table->timestamp('public_accountability_at')->nullable()->after('sent_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('forwarding_batches', function (Blueprint $table) {
            $table->dropColumn('public_accountability_at');
        });
    }
};
