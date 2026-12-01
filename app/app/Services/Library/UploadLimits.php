<?php

namespace App\Services\Library;

/**
 * Limite d'upload réellement applicable : la plus petite entre la configuration CreatorOS
 * et les limites PHP (upload_max_filesize, post_max_size).
 */
final class UploadLimits
{
    public static function effectiveBytes(int $configuredMegabytes): int
    {
        $limits = array_filter([
            $configuredMegabytes * 1024 * 1024,
            self::iniBytes((string) ini_get('upload_max_filesize')),
            self::iniBytes((string) ini_get('post_max_size')),
        ], fn (int $bytes): bool => $bytes > 0);

        return min($limits);
    }

    /** Limite en kilo-octets, pour la règle de validation `max`. */
    public static function effectiveKilobytes(int $configuredMegabytes): int
    {
        return intdiv(self::effectiveBytes($configuredMegabytes), 1024);
    }

    public static function humanReadable(int $configuredMegabytes): string
    {
        $bytes = self::effectiveBytes($configuredMegabytes);

        return $bytes >= 1024 ** 3
            ? rtrim(rtrim(number_format($bytes / 1024 ** 3, 1, ',', ''), '0'), ',').' Go'
            : round($bytes / 1024 ** 2).' Mo';
    }

    /** Convertit une valeur php.ini (« 2M », « 1G », « 512K », « 0 ») en octets. 0 = illimité. */
    public static function iniBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
