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
}
