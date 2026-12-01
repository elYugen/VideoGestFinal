<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Historique immuable : une ligne peut être créée ou supprimée, jamais modifiée.
 * Garantit que les synchronisations n'écrasent pas les statistiques passées.
 */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(function (self $model): void {
            throw new LogicException(sprintf('%s est en ajout seul : un relevé existant ne peut pas être modifié.', $model::class));
        });
    }
}
