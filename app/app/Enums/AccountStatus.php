<?php

namespace App\Enums;

enum AccountStatus: string
{
    case Connected = 'connected';
    case TokenExpired = 'token_expired';
    case PermissionMissing = 'permission_missing';
    case Error = 'error';
    case Disconnected = 'disconnected';

    public function label(): string
    {
        return match ($this) {
            self::Connected => 'Connecté',
            self::TokenExpired => 'Connexion expirée',
            self::PermissionMissing => 'Permission manquante',
            self::Error => 'Erreur',
            self::Disconnected => 'Déconnecté',
        };
    }

    /** Ton visuel du badge : success, warning, danger ou neutral. */
    public function tone(): string
    {
        return match ($this) {
            self::Connected => 'success',
            self::TokenExpired, self::PermissionMissing => 'warning',
            self::Error => 'danger',
            self::Disconnected => 'neutral',
        };
    }

    /** Statuts qui demandent une action de ma part (alertes du tableau de bord). */
    public function needsAttention(): bool
    {
        return in_array($this, [self::TokenExpired, self::PermissionMissing, self::Error], true);
    }
}
