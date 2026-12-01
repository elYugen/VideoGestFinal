<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bibliothèque de vidéos
    |--------------------------------------------------------------------------
    |
    | Taille maximale des fichiers acceptés par CreatorOS (en Mo). La limite réelle est aussi
    | bornée par la configuration PHP (upload_max_filesize, post_max_size) et, en production,
    | par Nginx (client_max_body_size) : l'interface affiche toujours la plus petite des trois.
    |
    */

    'library' => [
        'disk' => 'library',
        'max_video_mb' => (int) env('LIBRARY_MAX_VIDEO_MB', 4096),
        'max_thumbnail_mb' => 10,
        'video_mimetypes' => ['video/mp4', 'video/quicktime', 'video/webm', 'video/x-m4v'],
        'thumbnail_mimetypes' => ['image/jpeg', 'image/png', 'image/webp'],
        'per_page' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Idées & scripts
    |--------------------------------------------------------------------------
    |
    | Débit de parole utilisé pour estimer la durée d'un script lu à voix haute.
    |
    */

    'ideas' => [
        'words_per_minute' => 150,
        'per_page' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Analytics
    |--------------------------------------------------------------------------
    |
    | Jalons d'âge relevés pour chaque publication (libellé => âge en secondes).
    | Ils servent à comparer équitablement les vidéos (« vues à 24 h »).
    |
    */

    'analytics' => [
        'milestones' => [
            '1h' => 3600,
            '24h' => 86400,
            '7d' => 604800,
            '30d' => 2592000,
        ],
        'timing_milestone' => '24h',
    ],

    /*
    |--------------------------------------------------------------------------
    | Connecteurs API (lecture seule)
    |--------------------------------------------------------------------------
    |
    | `max_pages` borne le nombre de pages lues lors d'une découverte complète.
    | La version de l'API Graph d'Instagram est figée et revue à chaque montée de version Meta.
    |
    */

    'connectors' => [
        'max_pages' => (int) env('CREATOROS_SYNC_MAX_PAGES', 20),
        'instagram' => [
            'graph_version' => env('INSTAGRAM_GRAPH_VERSION', 'v27.0'),
            // caption et media_product_type ne sont documentés que pour la connexion Facebook :
            // à ajouter ici après un premier essai réel s'ils sont acceptés.
            'media_fields' => env('INSTAGRAM_MEDIA_FIELDS', 'id,media_type,permalink,thumbnail_url,timestamp,like_count,comments_count'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Synchronisation et sauvegardes
    |--------------------------------------------------------------------------
    |
    | Fréquence des relevés de métriques selon l'âge de la publication (âge max en heures => minutes
    | entre deux relevés). Un jalon (1h, 24h…) est relevé s'il est atteint depuis moins de 50 % de sa durée.
    |
    */

    'sync' => [
        'metrics_frequency' => [
            48 => 60,
            720 => 1440,
            4320 => 10080,
            PHP_INT_MAX => 43200,
        ],
        'milestone_tolerance' => 0.5,
        'daily_metrics_lookback_days' => 7,
        'raw_payload_retention_days' => 30,
        'stale_after_hours' => 24,
        'failures_before_error' => 3,
    ],

    'backups' => [
        'disk' => 'backups',
        'keep' => (int) env('CREATOROS_BACKUPS_KEEP', 14),
        // mysqldump en local, mariadb-dump dans l'image de production.
        'dump_binary' => env('CREATOROS_DUMP_BINARY', 'mysqldump'),
    ],

];
