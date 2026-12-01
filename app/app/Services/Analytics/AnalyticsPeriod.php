<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * Période analysée : un préréglage (7 j, 30 j…) ou une plage personnalisée, bornes incluses.
 */
final readonly class AnalyticsPeriod
{
    /** @var array<string, string> */
    public const PRESETS = [
        '7d' => '7 jours',
        '30d' => '30 jours',
        '90d' => '90 jours',
        '12m' => '12 mois',
    ];

    public const DEFAULT = '30d';

    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public string $key,
    ) {}

    public static function preset(string $key): self
    {
        $key = array_key_exists($key, self::PRESETS) ? $key : self::DEFAULT;
        $end = CarbonImmutable::today()->endOfDay();

        $start = match ($key) {
            '7d' => $end->subDays(6),
            '90d' => $end->subDays(89),
            '12m' => $end->subYear()->addDay(),
            default => $end->subDays(29),
        };

        return new self($start->startOfDay(), $end, $key);
    }

    public static function custom(string $from, string $to): self
    {
        return new self(
            CarbonImmutable::parse($from)->startOfDay(),
            CarbonImmutable::parse($to)->endOfDay(),
            'custom',
        );
    }

    /** Période de même durée juste avant celle-ci, pour les comparaisons. */
    public function previous(): self
    {
        $days = $this->days();

        return new self($this->start->subDays($days), $this->start->subSecond(), 'previous');
    }

    public function days(): int
    {
        return (int) $this->start->diffInDays($this->end->addSecond());
    }

    /**
     * Jours de la période au format Y-m-d.
     *
     * @return list<string>
     */
    public function dayKeys(): array
    {
        $days = [];

        foreach (CarbonPeriod::create($this->start, '1 day', $this->end->startOfDay()) as $day) {
            $days[] = $day->toDateString();
        }

        return $days;
    }

    public function label(): string
    {
        return self::PRESETS[$this->key]
            ?? $this->start->translatedFormat('j M Y').' → '.$this->end->translatedFormat('j M Y');
    }
}
