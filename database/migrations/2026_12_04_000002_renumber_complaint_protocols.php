<?php

use App\Services\CodeGenerator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Converte protocolos antigos (VM-2026-XXXXXX) para o novo formato: ordem do dia + data (01-02-12-26).
 * A ordem segue a data/hora de registro de cada reclamação.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('complaints')->where('protocol', 'like', 'VM-%')->orderBy('created_at')->orderBy('id')
            ->get(['id', 'created_at'])
            ->each(function ($row) {
                $date = Carbon::parse($row->created_at, config('app.timezone'));
                DB::table('complaints')->where('id', $row->id)->update(['protocol' => CodeGenerator::protocol($date)]);
            });
    }

    public function down(): void
    {
        // Sem volta: os protocolos antigos eram aleatórios.
    }
};
