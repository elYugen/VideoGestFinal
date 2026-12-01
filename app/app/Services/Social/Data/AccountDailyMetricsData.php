<?php

namespace App\Services\Social\Data;

/**
 * Série journalière d'un compte (YouTube Analytics, Instagram Insights). NULL = non fourni.
 */
final readonly class AccountDailyMetricsData
{
    public function __construct(
        public string $date,
        public ?int $views = null,
        public ?int $watchTimeMinutes = null,
        public ?int $subscribersGained = null,
        public ?int $subscribersLost = null,
        public ?int $reach = null,
    ) {}
}
