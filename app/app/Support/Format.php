<?php

namespace App\Support;

/**
 * Formatage d'affichage partagé par les vues.
 */
final class Format
{
    /** 75 → « 1:15 », 3725 → « 1:02:05 ». */
    public static function duration(?int $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remaining = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $remaining)
            : sprintf('%d:%02d', $minutes, $remaining);
    }

    /** 12345 → « 12 345 » ; NULL (non mesuré) → « — ». */
    public static function number(int|float|null $value, int $decimals = 0): string
    {
        return $value === null ? '—' : number_format($value, $decimals, ',', "\u{202F}");
    }

    /** Jalon de configuration (« 24h », « 7d ») en libellé français (« 24 h », « 7 j »). */
    public static function milestone(string $milestone): string
    {
        return preg_replace(['/^(\d+)h$/', '/^(\d+)d$/'], ['$1 h', '$1 j'], $milestone);
    }

    /** Variation en % entre deux valeurs mesurées ; NULL si l'une manque ou si la base est nulle. */
    public static function change(?int $current, ?int $previous): ?float
    {
        if ($current === null || $previous === null || $previous === 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}
