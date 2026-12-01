<?php

namespace App\Services\Social\Data;

use App\Enums\MediaType;
use Carbon\CarbonImmutable;

final readonly class PublicationData
{
    public function __construct(
        public string $externalId,
        public MediaType $mediaType,
        public CarbonImmutable $publishedAt,
        public ?string $title = null,
        public ?string $caption = null,
        public ?string $permalink = null,
        public ?string $thumbnailUrl = null,
        public ?int $durationSeconds = null,
        public ?PublicationMetricsData $metrics = null,
    ) {}
}
