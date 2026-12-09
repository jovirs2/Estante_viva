<?php

namespace App\Support;

class Money
{
    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /**
     * Converte textos como "29,90", "1.299,00" ou "29.90" em centavos.
     */
    public static function toCents(string|int|float|null $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $clean = preg_replace('/[^\d,.\-]/', '', (string) $value) ?? '';

        if ($clean === '' || ! preg_match('/\d/', $clean)) {
            return null;
        }

        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        return (int) round(((float) $clean) * 100);
    }
}
