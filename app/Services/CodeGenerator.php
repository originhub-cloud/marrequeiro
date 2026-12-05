<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Gera identificadores: protocolos não previsíveis, chaves de acesso e numerações administrativas.
 */
class CodeGenerator
{
    /** Alfabeto sem caracteres ambíguos (0/O, 1/I/L) */
    protected const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function random(int $length): string
    {
        $out = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, $max)];
        }

        return $out;
    }

    /**
     * Protocolo fácil de memorizar: ordem no mês + mês e ano (MM-AA).
     * Ex.: em dezembro de 2026 o 1º protocolo é 01-12-26, o 2º é 02-12-26 (a contagem recomeça a cada mês).
     * Por ser previsível, o protocolo sozinho só revela o andamento, nunca o conteúdo da reclamação.
     */
    public static function protocol(?CarbonInterface $date = null): string
    {
        $suffix = ($date ?? now())->format('m-y');
        $last = DB::table('complaints')->where('protocol', 'like', '%-'.$suffix)->pluck('protocol')
            ->map(fn ($p) => (int) strtok($p, '-'))->max() ?? 0;
        $next = $last + 1;

        return self::unique('complaints', 'protocol', function () use ($suffix, &$next) {
            return str_pad((string) $next++, 2, '0', STR_PAD_LEFT).'-'.$suffix;
        });
    }

    /** Normaliza o que o morador digitou: "011226" ou "01-12-26" → "01-12-26" */
    public static function normalizeProtocol(string $input): string
    {
        $input = mb_strtoupper(trim($input));
        $digits = preg_replace('/\D/', '', $input);
        if (preg_match('/^[\d\s.\/-]+$/', $input) && strlen($digits) >= 6 && strlen($digits) <= 8) {
            $date = substr($digits, -4);

            return substr($digits, 0, -4).'-'.substr($date, 0, 2).'-'.substr($date, 2, 2);
        }

        return $input;
    }

    /** Chave de acompanhamento: XXXX-XXXX-XXXX (≈ 60 bits de entropia). Armazenada apenas como hash. */
    public static function accessKey(): string
    {
        return implode('-', [self::random(4), self::random(4), self::random(4)]);
    }

    /** Numeração sequencial administrativa (uso interno, não serve para autenticação): DC-2026-0001 */
    public static function sequential(string $table, string $column, string $prefix): string
    {
        $year = now()->year;
        $base = "{$prefix}-{$year}-";
        $last = DB::table($table)->where($column, 'like', $base.'%')->orderByDesc($column)->value($column);
        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return self::unique($table, $column, function () use ($base, &$next) {
            return $base.str_pad((string) $next++, 4, '0', STR_PAD_LEFT);
        });
    }

    protected static function unique(string $table, string $column, callable $make): string
    {
        for ($i = 0; $i < 25; $i++) {
            $code = $make();
            if (! DB::table($table)->where($column, $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException("Não foi possível gerar um código único para {$table}.{$column}.");
    }
}
