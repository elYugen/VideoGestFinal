<?php

namespace App\Services\Social;

use App\Enums\PlatformSlug;
use App\Services\Social\Connectors\InstagramConnector;
use App\Services\Social\Connectors\TikTokConnector;
use App\Services\Social\Connectors\YouTubeConnector;
use App\Services\Social\Contracts\SocialConnector;

/** Fournit le connecteur d'une plateforme (résolu par le conteneur pour pouvoir être remplacé en test). */
class ConnectorRegistry
{
    public function for(PlatformSlug $platform): SocialConnector
    {
        return app(match ($platform) {
            PlatformSlug::YouTube => YouTubeConnector::class,
            PlatformSlug::TikTok => TikTokConnector::class,
            PlatformSlug::Instagram => InstagramConnector::class,
        });
    }
}
