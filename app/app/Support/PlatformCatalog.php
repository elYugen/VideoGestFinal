<?php

namespace App\Support;

use App\Enums\PlatformSlug;

/**
 * Ce que chaque API officielle permet d'obtenir, d'après l'étude technique (docs/phase-1-etude-technique.md),
 * revue avec la documentation officielle lors de l'écriture des connecteurs (décembre 2026).
 * Les permissions réellement accordées à la connexion restent déterminantes.
 * Disponibilité : `yes` (fournie), `partial` (sous conditions), `no` (jamais fournie par l'API).
 */
final class PlatformCatalog
{
    /**
     * @return list<string>
     */
    public static function requirements(PlatformSlug $platform): array
    {
        return match ($platform) {
            PlatformSlug::YouTube => [
                'Projet Google Cloud avec YouTube Data API v3 et YouTube Analytics API activées.',
                'Application OAuth publiée en mode « Production », sinon la connexion expire tous les 7 jours.',
            ],
            PlatformSlug::TikTok => [
                'Application TikTok for Developers avec Login Kit (mode Sandbox suffisant pour un usage personnel).',
                'Seules les statistiques publiques sont accessibles avec un compte personnel.',
                'Jeton renouvelé automatiquement ; reconnexion manuelle au plus tard tous les 180 jours.',
            ],
            PlatformSlug::Instagram => [
                'Compte Instagram Créateur ou Professionnel obligatoire : un compte personnel n\'a aucun accès API.',
                'Application Meta en mode Développement, avec ton compte ajouté comme testeur Instagram.',
            ],
        };
    }

    /**
     * @return list<array{label: string, availability: 'yes'|'partial'|'no', note: ?string}>
     */
    public static function metrics(PlatformSlug $platform): array
    {
        $matrix = match ($platform) {
            PlatformSlug::YouTube => [
                'Abonnés' => ['yes', 'Arrondi par YouTube à 3 chiffres significatifs'],
                'Vues, likes, commentaires' => ['yes', null],
                'Partages' => ['yes', null],
                'Durée de visionnage' => ['yes', 'Données disponibles avec 24 à 72 h de retard'],
                'Taux de complétion' => ['yes', 'Pourcentage moyen regardé'],
                'Abonnés gagnés par vidéo' => ['yes', null],
                'Impressions & taux de clics' => ['partial', 'Via les rapports différés de la Reporting API'],
                'Enregistrements & portée' => ['no', null],
            ],
            PlatformSlug::TikTok => [
                'Abonnés' => ['yes', null],
                'Vues, likes, commentaires' => ['yes', null],
                'Partages' => ['yes', null],
                'Durée de visionnage' => ['no', 'Réservé aux API TikTok for Business'],
                'Taux de complétion' => ['no', null],
                'Abonnés gagnés par vidéo' => ['no', null],
                'Portée & impressions' => ['no', null],
            ],
            PlatformSlug::Instagram => [
                'Abonnés' => ['yes', null],
                'Vues, likes, commentaires' => ['yes', null],
                'Partages & enregistrements' => ['yes', null],
                'Portée' => ['yes', null],
                'Durée de visionnage' => ['partial', 'Reels uniquement'],
                'Abonnés gagnés' => ['partial', 'Selon le type de publication'],
                'Taux de complétion' => ['no', null],
                'Impressions' => ['no', 'Métrique retirée par Meta en 2025'],
            ],
        };

        return array_map(
            fn (string $label, array $row): array => ['label' => $label, 'availability' => $row[0], 'note' => $row[1]],
            array_keys($matrix),
            $matrix,
        );
    }
}
