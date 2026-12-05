<?php

use App\Services\CodeGenerator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Protocolos passam a conter só mês e ano: ordem no mês + MM-AA (ex.: 01-12-26).
 * Renumera os protocolos no formato anterior (ordem do dia + DD-MM-AA) seguindo a data de registro.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('complaints')->orderBy('created_at')->orderBy('id')->get(['id', 'protocol', 'created_at'])
            ->filter(fn ($r) => preg_match('/^\d+-\d{2}-\d{2}-\d{2}$/', $r->protocol));

        DB::transaction(function () use ($rows) {
            // Libera os números antigos antes de renumerar, para não interferir na contagem do mês
            foreach ($rows as $r) {
                DB::table('complaints')->where('id', $r->id)->update(['protocol' => 'TMP-'.$r->id]);
            }
            foreach ($rows as $r) {
                $date = Carbon::parse($r->created_at, config('app.timezone'));
                DB::table('complaints')->where('id', $r->id)->update(['protocol' => CodeGenerator::protocol($date)]);
            }
        });
    }

    public function down(): void
    {
        // Sem volta.
    }
};
