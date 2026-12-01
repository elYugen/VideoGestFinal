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

    /** Les identifiants OAuth de l'application développeur sont-ils renseignés dans .env ? */
    public function isConfigured(): bool
    {
        return filled(config("services.{$this->value}.client_id"))
            && filled(config("services.{$this->value}.client_secret"));
    }

    /**
     * Variables .env attendues pour ce connecteur.
     *
     * @return list<string>
     */
    public function envKeys(): array
    {
        return match ($this) {
            self::YouTube => ['YOUTUBE_CLIENT_ID', 'YOUTUBE_CLIENT_SECRET'],
            self::TikTok => ['TIKTOK_CLIENT_KEY', 'TIKTOK_CLIENT_SECRET'],
            self::Instagram => ['INSTAGRAM_CLIENT_ID', 'INSTAGRAM_CLIENT_SECRET'],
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
