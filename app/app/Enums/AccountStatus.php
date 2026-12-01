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
}
