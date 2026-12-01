# CreatorOS — Phase 1 : Étude technique

> Statut : **proposition à valider**. Aucun code applicatif n'est écrit avant ta validation.
> Date : 1er décembre 2026.

Légende utilisée dans ce document :
- ✅ confirmé par la documentation officielle (à revérifier au moment de l'intégration, les API bougent souvent)
- ⚠️ point incertain ou susceptible d'avoir changé → **vérification obligatoire en Phase 4** avant d'écrire le connecteur
- ❌ indisponible via les API officielles

---

## 0. Existant constaté dans le dossier

| Fichier | Contenu | Écart avec le cahier des charges |
|---|---|---|
| `Docker-compose.yaml` | MySQL (`image: mysql`, tag non figé), phpMyAdmin, ports `3306` et `8081` publiés sur toutes les interfaces, mots de passe en clair | MariaDB demandé ; ports exposés ; secrets dans le fichier ; phpMyAdmin non demandé |
| `Dockerfile` | `php:8.1-apache`, `composer:latest` | PHP 8.4 + PHP-FPM + Nginx demandés |

**Proposition Phase 2 :** remplacer ces deux fichiers par la nouvelle infrastructure (je te redemanderai confirmation avant de les écraser). Si phpMyAdmin t'est utile, je peux le garder en service optionnel (profil Compose `tools`, lié à `127.0.0.1` uniquement) — sinon un client local (TablePlus, DBeaver) via tunnel suffit.

---

## 1. Architecture générale

```
 iPhone / MacBook / PC fixe
          │  (réseau privé Tailscale, WireGuard chiffré)
          ▼
 ┌──────────────────────── Mac mini M1 (macOS) ────────────────────────┐
 │  Tailscale (app macOS)                                              │
 │   └─ tailscale serve  : https://macmini.<tailnet>.ts.net  ──┐       │
 │                         (certificat TLS Let's Encrypt auto) │       │
 │                                                             ▼       │
 │  Docker ─────────────────────────────────────────────────────────┐  │
 │  │ nginx      127.0.0.1:8080 → :80   (fichiers statiques, vidéos) │  │
 │  │   └─ fastcgi → app (PHP-FPM 8.4, Laravel 12)                   │  │
 │  │ worker     php artisan queue:work   (même image que app)       │  │
 │  │ scheduler  php artisan schedule:work (même image que app)      │  │
 │  │ mariadb    réseau Docker interne uniquement                    │  │
 │  └────────────────────────────────────────────────────────────────┘  │
 │  Volumes : db-data, storage (vidéos/miniatures), backups             │
 └──────────────────────────────────────────────────────────────────────┘
          │ (sortant uniquement)
          ▼
 API Google / TikTok / Meta
```

### Principes
- **Monolithe Laravel** rendu côté serveur (Blade + Alpine.js). Pas de SPA, pas d'API REST publique : quelques endpoints JSON internes (calendrier FullCalendar, données Chart.js), protégés par la session.
- **Flux de données à sens unique** : API sociales → données brutes (stockées à part) → normalisation (DTO) → tables applicatives. Aucune écriture vers les réseaux.
- **Pas de Redis au démarrage** : files d'attente et cache sur MariaDB (`QUEUE_CONNECTION=database`, `CACHE_STORE=database`), sessions en fichiers. Volume de travail très faible (un utilisateur, quelques centaines de jobs/jour) → Redis n'apporterait rien sinon ~30-50 Mo de RAM et un service de plus. On pourra l'ajouter sans réécriture (simple changement de `.env`) si besoin.
- **Garde-fou anti-publication** : les connecteurs n'exposent que des méthodes de lecture ; les scopes OAuth demandés sont exclusivement en lecture (voir §5). Un test automatisé vérifiera qu'aucun scope d'écriture/publication n'est présent dans la configuration.

---

## 2. Arborescence Laravel

```
creatoros/
├── app/
│   ├── Console/Commands/            # creatoros:user, creatoros:sync, creatoros:backup…
│   ├── Contracts/
│   │   └── SocialConnector.php      # interface commune (§4)
│   ├── Data/                        # DTO normalisés (readonly classes)
│   │   ├── ProfileData.php
│   │   ├── PublicationData.php
│   │   ├── PublicationMetricsData.php
│   │   ├── AccountDailyMetricsData.php
│   │   └── TokenSet.php
│   ├── Enums/                       # PlatformSlug, PlanningStatus, ProductionStatus, SyncStatus, Metric…
│   ├── Events/                      # PublicationDiscovered, SyncFailed, TokenExpiringSoon…
│   ├── Listeners/                   # CreateSyncAlert, LinkPublicationToPlannedVideo…
│   ├── Exceptions/Connectors/       # TokenExpiredException, QuotaExceededException, PermissionMissingException…
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/LoginController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── SocialAccountController.php
│   │   │   ├── OAuthController.php          # redirect + callback, générique par plateforme
│   │   │   ├── VideoController.php
│   │   │   ├── VideoPlatformController.php
│   │   │   ├── MediaStreamController.php    # lecture vidéo protégée (X-Accel-Redirect)
│   │   │   ├── ContentIdeaController.php
│   │   │   ├── CalendarController.php
│   │   │   ├── AnalyticsController.php
│   │   │   └── SettingsController.php
│   │   ├── Requests/                # FormRequest par action (StoreVideoRequest…)
│   │   └── Middleware/
│   ├── Jobs/
│   │   ├── SyncAccountProfile.php
│   │   ├── DiscoverPublications.php
│   │   ├── SyncPublicationMetrics.php
│   │   ├── SyncAccountDailyMetrics.php
│   │   ├── RefreshAccountToken.php
│   │   ├── ProcessUploadedVideo.php  # durée, miniature (ffmpeg)
│   │   └── PruneRawPayloads.php
│   ├── Models/                      # un modèle par table (§3)
│   ├── Services/
│   │   ├── Connectors/
│   │   │   ├── ConnectorRegistry.php        # slug → connecteur
│   │   │   ├── YouTube/  (YouTubeConnector, YouTubeNormalizer, YouTubeClient)
│   │   │   ├── TikTok/   (TikTokConnector,  TikTokNormalizer,  TikTokClient)
│   │   │   └── Instagram/(InstagramConnector, InstagramNormalizer, InstagramClient)
│   │   ├── Sync/
│   │   │   ├── SyncOrchestrator.php         # planifie les jobs selon le compte et l'âge des posts
│   │   │   ├── PublicationUpserter.php      # DTO → tables
│   │   │   └── SnapshotRecorder.php         # écrit les snapshots (§8)
│   │   ├── Analytics/                       # requêtes agrégées pour dashboard / analytics
│   │   ├── Library/                         # stockage fichiers, dossiers, hashtags
│   │   └── Assistant/                       # (Module G, plus tard) interface InsightProvider
│   └── Support/                             # helpers (formatage nombres, durées…)
├── config/creatoros.php             # intervalles de sync & snapshots, quotas, limites upload
├── database/{migrations,seeders,factories}
├── docker/
│   ├── php/ (Dockerfile, php.ini, www.conf)
│   ├── nginx/default.conf
│   └── mariadb/my.cnf
├── resources/
│   ├── css/app.css                  # Tailwind v4 + tokens de design
│   ├── js/ (app.js, charts/, calendar/, editor/)
│   └── views/
│       ├── layouts/ (app.blade.php, guest.blade.php)
│       ├── components/ (stat-card, chart-card, platform-badge, status-pill, empty-state…)
│       └── dashboard/ accounts/ library/ ideas/ calendar/ analytics/ settings/
├── routes/ (web.php, console.php)
├── tests/ (Feature, Unit — connecteurs testés avec Http::fake et des fixtures JSON réelles)
├── compose.yaml, compose.prod.yaml
└── .env.example                     # jamais de .env dans Git
```

---

## 3. Schéma de base de données

### 3.1 Vue d'ensemble des relations

```
social_platforms 1─n social_accounts 1─n publications 1─1 statistics
                              │                 │
                              │                 └─1─n statistic_snapshots
                              ├─1─n account_snapshots
                              ├─1─n account_daily_metrics
                              └─1─n sync_logs 1─n api_raw_payloads

content_ideas 0..1─1 videos  (une idée convertie → une vidéo)
folders 1─n videos ; folders 1─n folders (arborescence)
videos n─n categories (video_categories) ; videos n─n tags (video_tag)
videos 1─n media_files (source, miniature)
videos 1─n video_platforms n─1 social_platforms
video_platforms 0..1─0..1 publications   (le prévu ↔ le réellement publié)
hashtags n─n videos / video_platforms / content_ideas (3 tables pivot)
```

**Distinction clé :**
- `video_platforms` = **ce que je prévois** (texte, hashtags, statut, date planifiée par plateforme) — saisi à la main.
- `publications` = **ce qui existe réellement** sur le réseau — alimenté uniquement par la synchronisation.
- Le lien entre les deux est fait manuellement (ou proposé automatiquement par rapprochement date/titre, à confirmer).

### 3.2 Tables

Conventions : `id` BIGINT UNSIGNED auto-incrément, `created_at`/`updated_at`, InnoDB, `utf8mb4_unicode_ci`. Les métriques sont **NULL quand elles sont indisponibles** — jamais 0 par défaut (0 = « mesuré, vaut zéro »).

#### Authentification
**users** (table Laravel standard, une seule ligne créée par `php artisan creatoros:user`, pas d'inscription)
`id, name, email UNIQUE, password, remember_token, two_factor_secret NULL (chiffré), timestamps`

#### Réseaux sociaux
**social_platforms** (seedée : youtube, tiktok, instagram)
| Colonne | Type | Notes |
|---|---|---|
| slug | VARCHAR(20) UNIQUE | `youtube` / `tiktok` / `instagram` |
| name | VARCHAR(50) | |
| color | VARCHAR(7) | couleur d'accent dans l'UI |
| is_enabled | BOOL | |

**social_accounts**
| Colonne | Type | Notes |
|---|---|---|
| social_platform_id | FK → social_platforms | |
| external_id | VARCHAR(100) | channel ID / open_id / IG user ID |
| username, display_name | VARCHAR | |
| avatar_url, profile_url | VARCHAR(2048) NULL | |
| status | ENUM(connected, token_expired, permission_missing, error, disconnected) | |
| access_token | TEXT | **chiffré** (cast `encrypted`) |
| refresh_token | TEXT NULL | **chiffré** |
| token_expires_at, refresh_token_expires_at | DATETIME NULL | |
| granted_scopes | JSON | scopes réellement accordés (pas ceux demandés) |
| capabilities | JSON | métriques disponibles détectées pour ce compte |
| last_synced_at | DATETIME NULL | |
| — | UNIQUE(social_platform_id, external_id) | |

**account_snapshots** — instantanés du profil (append-only)
`social_account_id FK, captured_at, followers_count NULL, following_count NULL, media_count NULL, total_views NULL, total_likes NULL` — INDEX(social_account_id, captured_at)

**account_daily_metrics** — séries journalières fournies par les API analytics (YouTube Analytics, Instagram Insights)
`social_account_id FK, date DATE, views NULL, watch_time_minutes NULL, subscribers_gained NULL, subscribers_lost NULL, reach NULL, profile_views NULL, followers_delta NULL` — UNIQUE(social_account_id, date)

#### Publications & statistiques
**publications** — posts réels récupérés via API
| Colonne | Type | Notes |
|---|---|---|
| social_account_id | FK | |
| video_platform_id | FK NULL UNIQUE → video_platforms | lien vers le planifié |
| external_id | VARCHAR(100) | |
| media_type | ENUM(video, short, reel, image, carousel, story, other) | |
| title, caption | TEXT NULL | |
| permalink, thumbnail_url | VARCHAR(2048) NULL | |
| duration_seconds | INT NULL | |
| published_at | DATETIME | index |
| removed_at | DATETIME NULL | disparu côté plateforme |
| last_metrics_at | DATETIME NULL | |
| — | UNIQUE(social_account_id, external_id) | |

**statistics** — **dernière valeur connue** par publication (1 ligne/publication, lecture rapide du dashboard)
| Colonne | Type |
|---|---|
| publication_id | FK UNIQUE |
| views, likes, comments, shares, saves, reach, impressions | BIGINT NULL |
| watch_time_seconds, avg_view_duration_seconds | BIGINT / INT NULL |
| avg_view_percentage, impressions_ctr, engagement_rate | DECIMAL(7,4) NULL |
| subscribers_gained | INT NULL |
| measured_at | DATETIME |

**statistic_snapshots** — historique **append-only**, jamais modifié ni écrasé
| Colonne | Type | Notes |
|---|---|---|
| publication_id | FK | |
| captured_at | DATETIME | |
| age_seconds | INT | âge de la publication au moment de la mesure |
| milestone | VARCHAR(10) NULL | `1h`, `24h`, `7d`, `30d`… (configurable) ou NULL pour un relevé périodique |
| (mêmes colonnes de métriques que `statistics`) | NULL | |
| sync_log_id | FK NULL | traçabilité |
| — | INDEX(publication_id, captured_at) ; UNIQUE(publication_id, milestone) | un seul relevé par jalon |

`engagement_rate` est **calculé** par l'application (`(likes+comments+shares+saves)/views`, ou `/reach` pour Instagram), jamais présenté comme une donnée plateforme — la formule est affichée dans l'UI.

#### Bibliothèque
**folders** : `parent_id FK NULL (self), name, position` — UNIQUE(parent_id, name)

**videos**
| Colonne | Type | Notes |
|---|---|---|
| folder_id | FK NULL → folders (ON DELETE SET NULL) | |
| content_idea_id | FK NULL UNIQUE → content_ideas | idée d'origine |
| title | VARCHAR(255) | |
| description | TEXT NULL | description « maître » |
| script | LONGTEXT NULL | Markdown |
| notes | TEXT NULL | |
| duration_seconds | INT NULL | lue par ffprobe |
| production_status | ENUM(idea, to_prepare, editing, ready) | avancement de la production |
| recorded_at | DATE NULL | date de création/tournage |
| archived_at | DATETIME NULL | archivage |
| deleted_at | DATETIME NULL | corbeille (soft delete) |
| — | FULLTEXT(title, description, script) | recherche |

**media_files**
`video_id FK (ON DELETE CASCADE), role ENUM(source, thumbnail, export), disk, path, original_name, mime_type, size_bytes, duration_seconds NULL, width NULL, height NULL, checksum_sha256` — INDEX(video_id, role), UNIQUE(disk, path)

**categories** : `name UNIQUE, slug UNIQUE, color`
**video_categories** : `video_id, category_id` — PK composite, FK CASCADE
**tags** (étiquettes internes d'organisation, ≠ hashtags publiés) : `name UNIQUE` ; **video_tag** : PK(video_id, tag_id)
**hashtags** : `name UNIQUE` (normalisé : minuscules, sans `#`)
**video_hashtag**, **video_platform_hashtag**, **content_idea_hashtag** : PK composites, FK CASCADE, colonne `position`

> Choix : trois tables pivot explicites plutôt qu'une relation polymorphe, pour garder de vraies clés étrangères.

#### Planification
**video_platforms** — déclinaison d'une vidéo pour une plateforme = un événement du calendrier
| Colonne | Type | Notes |
|---|---|---|
| video_id | FK CASCADE | |
| social_platform_id | FK | |
| social_account_id | FK NULL | si plusieurs comptes un jour |
| title, description | TEXT NULL | propres à la plateforme (NULL = hérite de la vidéo) |
| status | ENUM(idea, to_prepare, editing, ready, scheduled, published, cancelled) | les 7 statuts demandés |
| scheduled_at | DATETIME NULL | **simple date de rappel**, aucune action automatique |
| published_at | DATETIME NULL | |
| notes | TEXT NULL | |
| — | UNIQUE(video_id, social_platform_id) ; INDEX(status, scheduled_at) | |

#### Idées
**content_ideas**
`title, hook NULL, title_options JSON NULL (titres alternatifs), description NULL, script LONGTEXT NULL, notes NULL, category_id FK NULL (SET NULL), priority TINYINT, status ENUM(new, in_progress, converted, discarded), target_platforms JSON NULL, archived_at NULL`

#### Synchronisation & système
**sync_logs**
`social_account_id FK, job_type ENUM(profile, publications, metrics, daily_metrics, token_refresh), trigger ENUM(manual, scheduled), status ENUM(running, success, partial, failed), started_at, finished_at NULL, items_processed INT, api_calls INT, quota_units INT NULL, error_code NULL, error_message TEXT NULL, context JSON NULL` — INDEX(social_account_id, started_at)

**api_raw_payloads** — réponses brutes des API, **séparées** des données normalisées
`sync_log_id FK CASCADE, endpoint VARCHAR, http_status SMALLINT, payload JSON (tokens et en-têtes d'authentification exclus), fetched_at` — purge automatique après N jours (30 par défaut).

**notifications** — table standard Laravel (canal `database`) pour les alertes : token expiré, permission manquante, quota dépassé, échecs répétés, sauvegarde échouée.

**settings** — `key UNIQUE, value JSON` : intervalles de synchronisation et de snapshots modifiables depuis l'UI (avec valeurs par défaut dans `config/creatoros.php`).

Tables techniques Laravel : `jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks`, `password_reset_tokens` (non utilisée).

---

## 4. Connecteurs API

### 4.1 Interface commune

```php
interface SocialConnector
{
    public function platform(): PlatformSlug;

    /** Scopes demandés — tous en lecture seule. */
    public function requiredScopes(): array;

    /** Métriques que cette plateforme PEUT fournir (matrice §6). */
    public function supportedMetrics(): array; // list<Metric>

    // OAuth
    public function authorizationUrl(string $state, string $codeVerifier): string;
    public function exchangeCode(string $code, string $codeVerifier): TokenSet;
    public function refreshToken(SocialAccount $account): TokenSet;
    public function revoke(SocialAccount $account): void;

    // Lecture
    public function fetchProfile(SocialAccount $account): ProfileData;
    /** @return iterable<PublicationData> paginé, du plus récent au plus ancien */
    public function fetchPublications(SocialAccount $account, ?CarbonImmutable $since = null): iterable;
    /** @return array<string, PublicationMetricsData> indexé par external_id */
    public function fetchPublicationMetrics(SocialAccount $account, array $externalIds): array;
    /** @return iterable<AccountDailyMetricsData> (vide si non supporté) */
    public function fetchAccountDailyMetrics(SocialAccount $account, CarbonImmutable $from, CarbonImmutable $to): iterable;
}
```

Chaque connecteur = 3 classes :
- **Client** : appels HTTP bruts (Laravel HTTP Client, retry exponentiel, timeouts, enregistrement du payload brut).
- **Normalizer** : JSON brut → DTO. Une métrique absente de la réponse reste `null`.
- **Connector** : implémente l'interface, orchestre client + normalizer, traduit les erreurs en exceptions métier (`TokenExpiredException`, `PermissionMissingException`, `QuotaExceededException`, `RateLimitedException`).

Les connecteurs ne touchent jamais la base : c'est `PublicationUpserter` / `SnapshotRecorder` qui écrivent. Cela les rend testables isolément avec `Http::fake()` et des fixtures JSON.

### 4.2 Sécurité OAuth
- Paramètre `state` aléatoire en session (anti-CSRF) + **PKCE** quand la plateforme le supporte.
- Tokens chiffrés en base (`APP_KEY`), jamais journalisés, retirés des payloads bruts.
- `client_id` / `client_secret` uniquement dans `.env` (non versionné).

---

## 5. Permissions OAuth (lecture seule)

| Plateforme | Scopes demandés | Scopes volontairement exclus |
|---|---|---|
| YouTube | `https://www.googleapis.com/auth/youtube.readonly`, `https://www.googleapis.com/auth/yt-analytics.readonly` | `youtube`, `youtube.upload`, `youtube.force-ssl` |
| TikTok | `user.info.basic`, `user.info.profile`, `user.info.stats`, `video.list` | `video.upload`, `video.publish` |
| Instagram | `instagram_business_basic`, `instagram_business_manage_insights` | `instagram_business_content_publish`, `instagram_business_manage_messages`, `instagram_business_manage_comments` |

**Règle applicative :** après chaque callback, on compare les scopes **réellement accordés** à ceux demandés ; un scope refusé met le compte en `permission_missing` et les métriques concernées sont affichées « indisponibles (permission non accordée) ».

### Contraintes de configuration des applications développeur
- **Google Cloud** : créer un projet, activer *YouTube Data API v3* et *YouTube Analytics API*, client OAuth de type « Web ».
  - ⚠️ En statut **« Testing »**, les refresh tokens expirent au bout de **7 jours** → il faudra passer l'app en **« In production »** (sans vérification Google : écran d'avertissement « application non validée » à accepter une fois, limite 100 utilisateurs — sans impact pour un usage personnel).
  - ⚠️ URI de redirection : Google exige HTTPS sur un domaine public (ou `localhost`). L'URL `https://macmini.<tailnet>.ts.net` devrait convenir (`ts.net` est un suffixe public), **à tester en Phase 4**. Solution de repli : client OAuth « Desktop » avec redirection loopback `http://localhost`, l'autorisation étant faite une seule fois.
- **TikTok for Developers** : créer une app, ajouter *Login Kit* (Web) et les scopes ci-dessus.
  - ⚠️ Mode **Sandbox** : utilisable sans revue avec des comptes de test déclarés — devrait suffire pour un usage personnel ; à confirmer que tous les scopes listés y sont actifs.
  - ⚠️ Mode production : revue TikTok obligatoire (vidéo de démonstration, URL de politique de confidentialité et CGU).
  - URI de redirection : HTTPS obligatoire, enregistrée à l'avance.
- **Meta for Developers** : app de type « Business », produit *Instagram* → **« API Instagram avec connexion Instagram »** (pas besoin de Page Facebook).
  - En **mode Développement**, l'app fonctionne pour les comptes ayant un rôle sur l'app (ajouter ton compte Instagram comme « testeur Instagram ») → **pas de revue d'app nécessaire** pour un usage personnel.

---

## 6. Limitations des plateformes

### 6.1 Matrice des métriques

| Métrique | YouTube | TikTok (Display API) | Instagram (Insights) |
|---|---|---|---|
| Profil, abonnés | ✅ Data API (`subscriberCount`, arrondi à 3 chiffres significatifs) | ✅ `follower_count` | ✅ `followers_count` |
| Liste des publications | ✅ via playlist « uploads » | ✅ `video.list` (vidéos **publiques** uniquement ⚠️) | ✅ `/media` (posts, Reels, carrousels) |
| Vues | ✅ | ✅ `view_count` | ✅ `views` ⚠️ (métrique unifiée depuis 2025, remplace `plays`/`impressions`) |
| Likes / Commentaires | ✅ | ✅ | ✅ |
| Partages | ✅ Analytics (`shares`) | ✅ `share_count` | ✅ `shares` |
| Enregistrements | ❌ | ❌ | ✅ `saved` |
| Portée | ❌ | ❌ | ✅ `reach` |
| Impressions | ⚠️ pas dans Analytics API ; disponible via **YouTube Reporting API** (rapports « reach » quotidiens, différés) | ❌ | ⚠️ `impressions` dépréciée en 2025 → remplacée par `views` |
| CTR miniature | ⚠️ idem impressions (Reporting API) | ❌ | ❌ |
| Durée totale de visionnage | ✅ `estimatedMinutesWatched` | ❌ | ✅ Reels : `ig_reels_video_view_total_time` |
| Durée moyenne | ✅ `averageViewDuration` | ❌ | ✅ Reels : `ig_reels_avg_watch_time` |
| Taux de complétion | ✅ approché par `averageViewPercentage` | ❌ | ❌ |
| Abonnés gagnés par vidéo | ✅ `subscribersGained` (dimension `video`) | ❌ | ⚠️ `follows` (selon type de média) |
| Série journalière du compte | ✅ Analytics (dimension `day`) | ❌ → reconstruite à partir de nos propres snapshots | ⚠️ `follower_count` journalier limité aux **30 derniers jours** |
| Audience (âge, pays…) | ✅ (hors périmètre initial) | ❌ | ✅ à partir de 100 abonnés (hors périmètre initial) |

Toute case ❌ s'affiche dans l'UI comme **« Non fournie par l'API TikTok »** (par exemple), jamais comme 0, jamais estimée.

### 6.2 Contraintes par plateforme

**YouTube**
- Quota Data API : **10 000 unités/jour** par projet. `channels.list`, `playlistItems.list`, `videos.list` = 1 unité (50 vidéos par appel). `search.list` = 100 unités → **interdit dans nos connecteurs**. Besoin estimé : < 200 unités/jour.
- Données Analytics disponibles avec **24 à 72 h de retard** → les jalons 1 h et 24 h n'auront que vues/likes/commentaires (Data API) ; durée de visionnage et abonnés gagnés seront complétés plus tard.
- Shorts : pas de champ officiel « isShort » ⚠️ — détection par heuristique (durée ≤ 3 min + format vertical si disponible), affichée comme telle.

**TikTok**
- Display API = données **publiques** du compte, pas d'analytics créateur : ni durée de visionnage, ni portée, ni sources de trafic, ni démographie.
- Access token valable **24 h**, refresh token **365 jours** → refresh automatique quotidien ; reconnexion manuelle une fois par an.
- Les statistiques avancées (temps de visionnage, taux de complétion) existent dans l'API **TikTok for Business** pour les comptes *Business* uniquement, avec accès soumis à approbation ⚠️ — à étudier comme option en Phase 4, sans engagement. La *Research API* est réservée aux chercheurs académiques → hors sujet.
- Pas de webhook de publication → détection des nouvelles vidéos par interrogation périodique.

**Instagram**
- **Compte personnel classique : aucun accès API.** L'ancienne *Basic Display API* a été arrêtée le 4 décembre 2024. Il faut un compte **Créateur** ou **Professionnel** (bascule gratuite et réversible dans l'app Instagram).
- Token court (1 h) échangé contre un token long (**60 jours**), rafraîchissable s'il a plus de 24 h → refresh automatique hebdomadaire.
- Insights indisponibles sur les médias publiés **avant** la conversion en compte pro, et pour certains types (ex. stories expirées après 24 h si non relevées à temps).
- Limite de débit : environ 200 appels/heure par compte (Business Use Case rate limit) → les insights sont relevés uniquement pour les publications « chaudes » à haute fréquence.
- Meta déprécie régulièrement des métriques (à chaque version de Graph API) → version d'API **figée dans la config** et revue à chaque montée de version.

---

## 7. Synchronisation

### 7.1 Types de tâches
| Job | Rôle | Fréquence par défaut (configurable) |
|---|---|---|
| `RefreshAccountToken` | Renouveler les tokens avant expiration | toutes les heures (vérifie `token_expires_at` < 2 h / 7 j selon la plateforme) |
| `SyncAccountProfile` | Profil + abonnés → `account_snapshots` | toutes les 6 h |
| `DiscoverPublications` | Nouvelles publications → `publications` | toutes les 30 min (pages récentes uniquement) |
| `SyncPublicationMetrics` | Métriques → `statistics` + snapshots | dynamique selon l'âge (§8) |
| `SyncAccountDailyMetrics` | Séries journalières (YouTube Analytics, IG) | 1×/jour à 6 h (recharge les 3 derniers jours, données différées) |
| `PruneRawPayloads` | Purge des payloads bruts > 30 j | 1×/jour |

### 7.2 Fiabilité
- Jobs **idempotents** (upsert par `external_id`), `WithoutOverlapping` par compte, `ShouldBeUnique`.
- Retry avec backoff (`[60, 300, 900]` s) uniquement sur erreurs transitoires (5xx, timeout, 429). Les erreurs définitives (token révoqué, permission manquante) ne sont pas réessayées : le compte change de statut + notification.
- Chaque exécution crée une ligne `sync_logs` (statut `running` → `success` / `partial` / `failed`).
- **Alertes** : token expiré ou révoqué, permission manquante, quota atteint, 3 échecs consécutifs, aucune synchronisation réussie depuis 24 h, échec de sauvegarde.
- **Synchronisation manuelle** : bouton par compte → dispatch immédiat des jobs, suivi de l'état en direct (polling léger Alpine.js).
- **Déconnexion** : révocation côté plateforme quand l'API le permet + suppression des tokens ; l'historique (publications, snapshots) est **conservé**.

---

## 8. Snapshots statistiques

Deux mécanismes complémentaires, tous deux **append-only** :

1. **Jalons d'âge** (milestones) : un relevé quand la publication atteint 1 h, 24 h, 7 j, 30 j (liste configurable, ex. ajouter 3 h, 90 j). On enregistre `captured_at` et `age_seconds` réels (pas d'interpolation) — si le relevé a lieu à 1 h 12, c'est affiché tel quel.
2. **Relevés périodiques** : la fréquence diminue avec l'âge de la publication :

| Âge de la publication | Fréquence de relevé (par défaut) |
|---|---|
| < 48 h | toutes les heures |
| 2 – 30 jours | toutes les 24 h |
| 30 – 180 jours | toutes les semaines |
| > 180 jours | tous les 30 jours |

Conséquences :
- La courbe « évolution d'une vidéo depuis sa publication » se trace directement depuis `statistic_snapshots`.
- Comparaison équitable entre vidéos : « vues à 24 h », « vues à 7 j » grâce aux jalons.
- ⚠️ Le jalon 1 h n'est possible que si la publication est détectée à temps : détection toutes les 30 min → la vidéo est vue au plus tard ~30 min après la publication. Option : bouton « Je viens de publier » qui déclenche une détection immédiate.
- Volume estimé : ~50 publications actives × 24 relevés/jour au pire ≈ quelques milliers de lignes/jour au début, quelques dizaines de Mo/an → aucun souci pour MariaDB. Pas de suppression des anciens snapshots.

---

## 9. Architecture Docker (Mac mini M1, 8 Go)

### 9.1 Services
| Service | Image | Rôle | Mémoire limitée à |
|---|---|---|---|
| `app` | image maison `php:8.4-fpm-alpine` (arm64) + extensions `pdo_mysql`, `intl`, `gd`, `zip`, `bcmath`, `opcache`, `pcntl` + `ffmpeg` | PHP-FPM (`pm=ondemand`, 4 workers max) | 384 Mo |
| `worker` | même image | `php artisan queue:work --max-time=3600` | 256 Mo |
| `scheduler` | même image | `php artisan schedule:work` | 128 Mo |
| `nginx` | `nginx:1.27-alpine` | reverse proxy, statiques, streaming vidéo | 64 Mo |
| `mariadb` | `mariadb:11.4` (LTS) | base de données, `innodb_buffer_pool_size=256M` | 512 Mo |

**Total ≈ 1,3 Go max**, en pratique ~600 Mo au repos.

- **ffmpeg** (justification) : nécessaire pour lire la durée d'une vidéo uploadée et générer une miniature automatique ; utilisé uniquement en job de file d'attente.
- **Pas de Redis, pas de phpMyAdmin, pas de Node en production** : les assets (Tailwind, Chart.js, FullCalendar) sont compilés pendant le build de l'image (stage Node multi-stage), le conteneur final ne contient pas Node.
- **Volumes** : `db-data` (MariaDB), `storage` (vidéos, miniatures, logs Laravel), `backups`. Pour les vidéos, possibilité de monter un **disque externe** du Mac mini (bind mount) si le SSD interne est petit.
- **Docker sur macOS** : Docker Desktop fonctionne. Alternative recommandée pour 8 Go : **OrbStack** (compatible avec les mêmes commandes `docker compose`, consomme nettement moins de RAM et démarre au boot). À toi de choisir — ça ne change rien au projet.

### 9.2 Réseau et Tailscale
- Nginx publié sur **`127.0.0.1:8080` uniquement** → inaccessible depuis le LAN et Internet.
- MariaDB **non publiée** (réseau Docker interne). Pour l'administrer : `docker compose exec mariadb mariadb …` ou tunnel.
- Sur le Mac mini : application Tailscale + activer **MagicDNS** et **HTTPS Certificates** dans la console d'admin Tailscale, puis :
  ```
  tailscale serve --bg 8080
  ```
  → CreatorOS est servi sur `https://macmini.<tailnet>.ts.net`, avec certificat TLS valide, **uniquement** pour les appareils de ton tailnet. Aucune IP publique, aucun port ouvert sur la box.
- **Ne jamais utiliser `tailscale funnel`** (qui exposerait l'app sur Internet).
- Laravel : `APP_URL=https://macmini.<tailnet>.ts.net`, `TrustProxies` configuré, cookies `Secure` + `SameSite=Lax`.

### 9.3 Développement vs production
- `compose.yaml` (base) + `compose.override.yaml` (dev : code monté en volume, Vite en mode dev, Mailpit éventuel) + `compose.prod.yaml` (Mac mini : image construite, opcache strict, `restart: unless-stopped`).
- Flux : développement sur MacBook (ou ce PC Windows) → `git push` → sur le Mac mini `git pull && docker compose -f compose.yaml -f compose.prod.yaml up -d --build && php artisan migrate --force`. Un script `deploy.sh` encapsulera ces étapes.
- `.env`, tokens, vidéos, dumps : **hors Git** (`.gitignore` dès le premier commit).

### 9.4 Sécurité applicative (récapitulatif)
- Connexion par email + mot de passe (hash bcrypt/argon2), pas d'inscription, limitation à 5 tentatives/min, session sécurisée, option **TOTP 2FA** (proposée, à valider).
- CSRF natif Laravel, validation via FormRequest, Eloquent / requêtes paramétrées uniquement.
- Fichiers : stockés hors du dossier public, noms générés (UUID), vérification du type MIME réel, taille max configurable ; lecture via contrôleur authentifié + `X-Accel-Redirect` Nginx (gère les requêtes *Range* indispensables à la lecture vidéo sur iPhone/Safari).
- En-têtes de sécurité (CSP, HSTS, X-Frame-Options) dans Nginx.
- Logs Laravel en rotation journalière (14 jours).
- Sauvegardes : `mariadb-dump` quotidien compressé + rotation (7 quotidiennes, 4 hebdomadaires, 6 mensuelles) dans le volume `backups` ; copie vers disque externe / Time Machine du Mac mini. Les vidéos sont sauvegardées par synchronisation de fichiers (rsync), pas dans le dump.

---

## 10. Planning de développement

| Phase | Contenu | Livrables | Estimation (sessions de travail) |
|---|---|---|---|
| **1. Étude** | Ce document | Validation des choix | ✅ |
| **2. Initialisation** | Laravel 12, Tailwind v4 + Vite, Docker (5 services), MariaDB, `.env.example`, auth personnelle, `.gitignore`, script de déploiement | App vide connectable en local + sur le Mac mini | 1–2 |
| **3.1 Layout** | Design system (couleurs, typo, composants Blade), sidebar, dark mode, responsive | Shell de l'app | 1 |
| **3.2 Dashboard** | Cartes stats, Chart.js, filtres de période — sur données factices de seed | Dashboard | 1–2 |
| **3.3 Comptes** | Écrans comptes, statuts, historique sync (connecteurs simulés) | Module B (UI) | 1 |
| **3.4 Bibliothèque** | Migrations, upload, ffmpeg, dossiers, recherche, filtres, déclinaisons par plateforme | Module C | 2–3 |
| **3.5 Idées** | Éditeur de script (Markdown + aperçu), conversion idée → vidéo | Module F | 1 |
| **3.6 Calendrier** | FullCalendar, drag & drop, filtres, création rapide | Module D | 1–2 |
| **3.7 Analytics** | Évolution, classements, horaires, comparaisons | Module E (UI) | 2 |
| **4.1 YouTube** | Création du projet Google, connecteur, tests | Données réelles YouTube | 2 |
| **4.2 TikTok** | App TikTok (sandbox), connecteur, tests | Données réelles TikTok | 1–2 |
| **4.3 Instagram** | App Meta, passage compte pro, connecteur, tests | Données réelles Instagram | 1–2 |
| **5. Automatisation** | Scheduler, snapshots, alertes, sauvegardes | Système autonome | 1–2 |
| **6. Déploiement** | Mac mini, Tailscale serve, tests iPhone/MacBook | Production | 1 |
| **(7. Assistant IA)** | Interface `InsightProvider`, insights calculés puis LLM éventuel | Module G | plus tard |

Note : les écrans de la Phase 3 sont développés avec des **données de démonstration clairement identifiées** (seeders, désactivables), remplacées par les vraies données dès la Phase 4 — elles ne seront jamais mélangées aux données réelles.

---

## 11. Décisions à valider avant la Phase 2

1. **Remplacer** `Docker-compose.yaml` et `Dockerfile` existants par la nouvelle infrastructure ?
2. **phpMyAdmin** : supprimé, ou conservé en service optionnel local uniquement ?
3. **Redis** : d'accord pour démarrer sans (queue + cache sur MariaDB) ?
4. **2FA TOTP** sur la connexion : oui / non / plus tard ?
5. **Docker Desktop ou OrbStack** sur le Mac mini ?
6. **Stockage des vidéos** : SSD interne du Mac mini ou disque externe ? Taille max d'un fichier à prévoir (ex. 2 Go, 4 Go) ?
7. **Instagram** : ton compte est-il déjà en mode Créateur/Professionnel ?
8. **TikTok** : compte personnel ou Business ? (impacte l'accès aux statistiques avancées)
9. **Un seul compte par plateforme**, confirmé ?
10. **Langue de l'interface** : français uniquement ?
