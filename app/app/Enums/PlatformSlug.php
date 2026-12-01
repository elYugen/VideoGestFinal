<?php

namespace App\Enums;

enum PlatformSlug: string
{
    case YouTube = 'youtube';
    case TikTok = 'tiktok';
    case Instagram = 'instagram';

    public function label(): string
    {
        return match ($this) {
            self::YouTube => 'YouTube',
            self::TikTok => 'TikTok',
            self::Instagram => 'Instagram',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::YouTube => '#FF0033',
            self::TikTok => '#25F4EE',
            self::Instagram => '#E1306C',
        };
    }
}
