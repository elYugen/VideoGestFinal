<?php

namespace App\Services\Social\Data;

use Carbon\CarbonImmutable;

/**
 * Jetons OAuth renvoyés par une plateforme. `refreshToken` à NULL = conserver celui déjà enregistré.
 */
final readonly class TokenSet
{
    /**
     * @param  list<string>  $scopes  Permissions réellement accordées.
     */
    public function __construct(
        public string $accessToken,
        public ?string $refreshToken = null,
        public ?CarbonImmutable $expiresAt = null,
        public ?CarbonImmutable $refreshExpiresAt = null,
        public array $scopes = [],
        public ?string $externalUserId = null,
    ) {}

    public static function expiresIn(mixed $seconds): ?CarbonImmutable
    {
        return is_numeric($seconds) ? CarbonImmutable::now()->addSeconds((int) $seconds) : null;
    }
}
