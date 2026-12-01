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

];
