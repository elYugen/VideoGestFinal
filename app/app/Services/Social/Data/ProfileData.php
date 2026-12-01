<?php

namespace App\Services\Social\Data;

/**
 * Profil du compte. Une valeur NULL = non fournie (ou masquée) par la plateforme.
 */
final readonly class ProfileData
{
    /**
     * @param  array<string, mixed>  $extra  Informations techniques utiles aux synchronisations suivantes.
     */
    public function __construct(
        public string $externalId,
        public ?string $username = null,
        public ?string $displayName = null,
        public ?string $avatarUrl = null,
        public ?string $profileUrl = null,
        public ?int $followers = null,
        public ?int $following = null,
        public ?int $mediaCount = null,
        public ?int $totalViews = null,
        public ?int $totalLikes = null,
        public array $extra = [],
    ) {}
}
