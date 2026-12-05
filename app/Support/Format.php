<?php

namespace App\Support;

class Format
{
    public static function bytes(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return number_format($bytes, $i === 0 ? 0 : 1, ',', '.').' '.$units[$i];
    }

    public static function number(int|float|null $n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }

    /** Mascara e-mail/telefone para exibição parcial */
    public static function mask(?string $value): string
    {
        if (! $value) {
            return '-';
        }
        if (str_contains($value, '@')) {
            [$user, $domain] = explode('@', $value, 2);

            return mb_substr($user, 0, 2).str_repeat('•', max(1, mb_strlen($user) - 2)).'@'.$domain;
        }

        return str_repeat('•', max(0, mb_strlen($value) - 4)).mb_substr($value, -4);
    }
}
