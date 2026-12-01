<?php

namespace App\Services\Social\Data;

use App\Support\Database\MetricColumns;

/**
 * Métriques d'une publication, indexées par nom de colonne (voir MetricColumns).
 * Une métrique absente de la réponse reste NULL : jamais 0 par défaut.
 */
final readonly class PublicationMetricsData
{
    /** @var array<string, int|float|null> */
    public array $values;

    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(array $values = [])
    {
        $normalized = [];

        foreach (MetricColumns::ALL as $column) {
            $value = $values[$column] ?? null;
            $normalized[$column] = is_numeric($value)
                ? (in_array($column, MetricColumns::PERCENTAGES, true) ? (float) $value : (int) round((float) $value))
                : null;
        }

        $this->values = $normalized;
    }

    /** Complète ces métriques avec celles d'une autre source, sans écraser une valeur mesurée par NULL. */
    public function merge(self $other): self
    {
        return new self(array_merge($this->values, array_filter($other->values, fn ($value): bool => $value !== null)));
    }

    public function isEmpty(): bool
    {
        return array_filter($this->values, fn ($value): bool => $value !== null) === [];
    }
}
