# CreatorOS — Phase 6 : déploiement sur le Mac mini

Objectif : CreatorOS tourne en permanence sur le Mac mini M1 (8 Go). Il est accessible **uniquement** depuis tes
appareils Tailscale (iPhone, MacBook…), en HTTPS, sans aucun port ouvert sur Internet.

```
iPhone / MacBook ──(tailnet chiffré)──▶ tailscale serve (HTTPS) ──▶ 127.0.0.1:8080 ──▶ Nginx ─┬─▶ PHP-FPM (app)
                                                                                                 └─▶ vidéos (X-Accel)
                                       worker (file d'attente) · scheduler (synchros, sauvegardes) · MariaDB (interne)
```

| Conteneur | Rôle | Mémoire max |
|---|---|---|
| `web` | Nginx : statiques, diffusion des vidéos, proxy PHP | 64 Mo |
| `app` | PHP-FPM 8.4 (4 workers max, à la demande) | 384 Mo |
| `worker` | file d'attente (synchronisations) | 256 Mo |
| `scheduler` | planificateur (synchros, alertes, sauvegardes) | 128 Mo |
| `mariadb` | MariaDB 11.4 LTS, jamais exposée | 512 Mo |

Total ≈ 1,3 Go au maximum, beaucoup moins au repos.

Les fichiers `Dockerfile` et `Docker-compose.yaml` à la racine du dépôt restent ceux du développement (MySQL +
phpMyAdmin). La production utilise uniquement le dossier `deploy/`.

---

## 1. Préparer le Mac mini (une seule fois)

1. **Docker** : installe [OrbStack](https://orbstack.dev) (recommandé avec 8 Go : plus léger, démarre avec le Mac).
   Docker Desktop fonctionne aussi. Active « démarrer à l'ouverture de session ».
2. **Tailscale** : installe l'application, connecte-toi avec le même compte que sur l'iPhone et le MacBook.
   Dans la console d'administration Tailscale (*DNS*), active **MagicDNS** et **HTTPS Certificates**.
3. **Git** : `xcode-select --install` si `git` n'est pas encore disponible.
4. Dans *Réglages Système › Énergie*, empêche la mise en veille automatique, pour que les synchronisations tournent la nuit.

## 2. Installer CreatorOS

```bash
git clone <url-de-ton-depot> ~/CreatorOS
cd ~/CreatorOS
cp app/.env.production.example app/.env
```

Complète `app/.env` :

| Variable | Valeur |
|---|---|
| `APP_URL` | `https://<nom-du-mac>.<ton-tailnet>.ts.net` (visible avec `tailscale status`) |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | deux mots de passe aléatoires : `openssl rand -base64 32` |
| `LIBRARY_HOST_PATH` | (facultatif) dossier des vidéos sur le Mac, par exemple sur un disque externe |
| `BACKUPS_HOST_PATH` | (facultatif) dossier des sauvegardes, idéalement inclus dans Time Machine |

Ensuite :

```bash
# Clé de chiffrement (les jetons OAuth sont chiffrés avec elle) : colle le résultat dans APP_KEY.
docker compose --env-file app/.env -f deploy/compose.yaml run --rm --no-deps app php artisan key:generate --show

# Construction, démarrage, migrations, mise en cache.
./deploy/deploy.sh --no-pull

# Ton compte (mot de passe de 12 caractères minimum).
docker compose --env-file app/.env -f deploy/compose.yaml exec -u www-data app php artisan creatoros:user
```

> ⚠️ **Garde précieusement `APP_KEY`.** Sans elle, les jetons OAuth enregistrés deviennent illisibles et il faut
> reconnecter les comptes. Garde-la dans ton gestionnaire de mots de passe.

## 3. Ouvrir l'accès via Tailscale

```bash
tailscale serve --bg 8080
tailscale serve status
```

CreatorOS répond sur `https://<nom-du-mac>.<ton-tailnet>.ts.net`, avec un certificat valide, uniquement pour les
appareils de ton tailnet. Sur l'iPhone, Safari › Partager › « Sur l'écran d'accueil » pour l'utiliser comme une app.

> 🚫 **N'utilise jamais `tailscale funnel`** : cette commande publierait CreatorOS sur Internet.

Vérifications :
- `docker compose --env-file app/.env -f deploy/compose.yaml ps` : tous les services sont `running` (MariaDB `healthy`) ;
- depuis un autre ordinateur du réseau local, `http://<ip-du-mac>:8080` **ne doit pas** répondre (port lié à 127.0.0.1).

## 4. Connecter les réseaux (lecture seule)

Pour chaque plateforme, l'URI de redirection est affichée sur la page **Comptes connectés**. Elle vaut
`APP_URL` + `/comptes/<plateforme>/retour` et doit être déclarée **à l'identique** dans la console développeur.
Renseigne ensuite les identifiants dans `app/.env`, puis relance `./deploy/deploy.sh --no-pull`.

### YouTube (Google Cloud)
1. [console.cloud.google.com](https://console.cloud.google.com) › nouveau projet « CreatorOS ».
2. *API et services › Bibliothèque* : active **YouTube Data API v3** et **YouTube Analytics API**.
3. *Écran de consentement OAuth* : type « Externe », ajoute ton adresse comme utilisateur test. Scopes :
   `youtube.readonly` et `yt-analytics.readonly`.
4. *Identifiants › Créer un ID client OAuth* : type « Application Web », URI de redirection autorisée =
   `https://<mac>.<tailnet>.ts.net/comptes/youtube/retour`.
5. `YOUTUBE_CLIENT_ID` / `YOUTUBE_CLIENT_SECRET` dans `app/.env`.
6. **Publie l'application** (statut « En production »). En mode « Test », Google invalide la connexion tous les
   7 jours. Sans validation Google, un écran « application non validée » s'affiche à la connexion : accepte-le
   une fois (« Paramètres avancés › Accéder à CreatorOS »).

Quota : la synchronisation consomme quelques centaines d'unités par jour sur les 10 000 gratuites.
`search.list`, qui coûte 100 unités, n'est jamais utilisé.

### TikTok (TikTok for Developers)
1. [developers.tiktok.com](https://developers.tiktok.com) › *Manage apps* › nouvelle app.
2. Ajoute le produit **Login Kit** (Web), URI de redirection = `https://<mac>.<tailnet>.ts.net/comptes/tiktok/retour`.
3. Scopes : `user.info.basic`, `user.info.profile`, `user.info.stats`, `video.list`. Rien d'autre (pas de
   `video.upload` ni `video.publish`).
4. Utilise le mode **Sandbox** et ajoute ton compte TikTok comme utilisateur de test. Aucune revue n'est
   nécessaire pour un usage personnel.
5. `TIKTOK_CLIENT_KEY` / `TIKTOK_CLIENT_SECRET` dans `app/.env`.

Limites : seules les données **publiques** sont accessibles (vues, likes, commentaires, partages des vidéos publiques).
Le jeton se renouvelle automatiquement. Il faudra reconnecter le compte au plus tard tous les 180 jours.

### Instagram (Meta for Developers)
1. Dans l'app Instagram : *Paramètres › Type de compte* › passe en compte **Créateur** (gratuit et réversible).
   Un compte personnel n'a aucun accès API.
2. [developers.facebook.com](https://developers.facebook.com) › *Créer une app* › type « Entreprise », produit
   **Instagram › API avec connexion Instagram**.
3. URI de redirection OAuth = `https://<mac>.<tailnet>.ts.net/comptes/instagram/retour`.
4. *Rôles › Testeurs Instagram* : ajoute ton compte, puis accepte l'invitation dans l'app Instagram.
   L'app reste en mode Développement : aucune revue n'est nécessaire.
5. `INSTAGRAM_CLIENT_ID` (l'**ID d'app Instagram**, pas l'ID Facebook) et `INSTAGRAM_CLIENT_SECRET` dans `app/.env`.

Limites : les statistiques des publications antérieures au passage en compte Créateur ne sont pas disponibles.
La légende des posts n'est pas demandée par défaut (champ documenté pour la seule connexion Facebook) : si un
essai montre qu'elle est acceptée, ajoute `caption` à `INSTAGRAM_MEDIA_FIELDS`.

## 5. Fonctionnement automatique

| Tâche | Fréquence |
|---|---|
| Renouvellement des jetons proches de l'expiration | toutes les heures |
| Nouvelles publications | toutes les 30 min |
| Statistiques des publications (selon l'âge, jalons 1 h / 24 h / 7 j / 30 j) | vérification toutes les 15 min |
| Profil et abonnés | toutes les 6 h |
| Séries journalières (YouTube, portée Instagram) | chaque jour à 6 h |
| Contrôle « synchronisation à l'arrêt » | toutes les heures |
| Sauvegarde de la base | chaque jour à 3 h (14 conservées) |
| Purge des réponses brutes d'API de plus de 30 jours | chaque jour à 3 h 30 |

Les erreurs (jeton expiré, permission refusée, échecs répétés, sauvegarde ratée) apparaissent dans **Alertes**,
sur le tableau de bord. Le détail de chaque exécution est dans *Comptes › Historique des synchronisations*.

## 6. Sauvegardes et restauration

- **Base** : `storage/app/backups/creatoros-AAAA-MM-JJ-HHMMSS.sql.gz` (ou `BACKUPS_HOST_PATH`). Lancer à la main :
  `docker compose --env-file app/.env -f deploy/compose.yaml exec -u www-data app php artisan creatoros:backup`
- **Vidéos** : non incluses dans le dump. Place `LIBRARY_HOST_PATH` sur un disque sauvegardé par Time Machine,
  ou copie-le régulièrement (`rsync -a`).
- **`app/.env`** : contient `APP_KEY` et les secrets. Garde une copie chiffrée.

Restaurer une sauvegarde :

```bash
gunzip -c /chemin/creatoros-2026-12-01-030000.sql.gz \
  | docker compose --env-file app/.env -f deploy/compose.yaml exec -T mariadb \
    sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'
```

## 7. Mettre à jour

Depuis le poste de développement : `git push`. Puis, sur le Mac mini :

```bash
cd ~/CreatorOS && ./deploy/deploy.sh
```

Le script récupère le code, reconstruit les images, applique les migrations, met en cache la configuration et
redémarre le worker.

## 8. Commandes utiles

```bash
alias cos='docker compose --env-file ~/CreatorOS/app/.env -f ~/CreatorOS/deploy/compose.yaml'

cos ps                                                       # état des services
cos logs -f worker scheduler                                 # synchronisations en direct
cos exec -u www-data app php artisan creatoros:sync all --now  # synchronisation complète immédiate
cos exec -u www-data app php artisan creatoros:health        # contrôle des synchronisations
cos exec mariadb sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD"'  # console SQL
cos down                                                     # arrêt (les données restent dans les volumes)
```

## 9. Développement local (rappel)

- Base : le `Docker-compose.yaml` de la racine (MySQL + phpMyAdmin), inchangé.
- `php artisan serve` et `npm run dev`, ou `composer run dev`.
- Pour tester les synchronisations en local : `php artisan schedule:work` et `php artisan queue:work`
  (le bouton « Synchroniser » fonctionne sans worker : il s'exécute juste après la réponse).
- Envoi de vidéos : relève les limites de ton PHP local (`upload_max_filesize` / `post_max_size`).
- Données de démonstration : `php artisan creatoros:demo` / `php artisan creatoros:demo --remove`.

## 10. Liste de contrôle sécurité

- [ ] Le compte de test `admin@admin.fr` / `admin` n'existe pas en production (recrée ton compte avec `creatoros:user`).
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`.
- [ ] `app/.env` n'est pas dans Git (`git status` ne doit jamais le montrer).
- [ ] Seul `127.0.0.1:8080` est publié (`cos ps`) et `tailscale funnel status` ne montre rien.
- [ ] Les applications Google, TikTok et Meta ne demandent que les scopes en lecture seule listés ci-dessus.
