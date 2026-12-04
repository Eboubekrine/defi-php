# Backend PHP natif

PHP 8 natif en MVC, sans framework, ORM ni JavaScript. Persistance PostgreSQL via PDO `pdo_pgsql`.
Contenus du musée statiques et versionnés dans `app/Data/` ; seules les données de visite sont en base.

## Architecture

| Dossier | Rôle |
|---|---|
| `public/index.php` | contrôleur frontal (Apache via `.htaccess`, ou routeur du serveur intégré PHP) |
| `app/Core/` | `Application`, `Router`, `Request`/`Response`, `View`, `Database`, `Migrator`, `Session` + `DatabaseSessionHandler`, `Csrf`, `Env`, `Config`, `Logger` |
| `app/Controllers/` | musée, expositions/défis, Future Lab + Nouakchott, Terre, capsule, passeport, bâtisseurs, administration, système |
| `app/Repositories/` | `MuseumRepository` (JSON statique), `VisitorRepository`, `ContributionRepository`, `RateLimiter`, `CatalogSync` |
| `app/Services/` | `Visitor`, `ChallengeEngine`, `FutureEngine`, `NouakchottEngine`, `Globe` (SVG côté serveur, cache disque) |
| `app/Views/` | `layout.php`, `pages/`, `partials/` |
| `config/` | `app.php` (lit l’environnement), `routes.php` |
| `database/` | `migrations/*.sql`, `init.sql` (généré par `bin/build-init-sql.php`) |
| `bin/` | `migrate.php`, `hash-password.php`, `build-init-sql.php`, `deploy.sh` (non utilisé en local) |

## Cycle d’une requête

1. `Env` charge `.env` (sans écraser les vraies variables d’environnement), `Config` puis le routeur (200/404/405).
2. Pages de visite : session PostgreSQL, puis visiteur anonyme chargé en une requête (CTE + `json_agg`).
3. POST : taille maximale, disponibilité du stockage, jeton CSRF + contrôle d’origine, limitation de débit, validation métier.
4. Écriture préparée (transaction si nécessaire), puis redirection 303 (PRG) avec message flash.
5. Rendu HTML échappé, en-têtes de sécurité, cookie visiteur glissant.

## Connexion et résilience

- Connexion paresseuse depuis `DATABASE_URL` (`postgresql://…`), TLS `require` par défaut pour un hôte distant, `disable` en local.
- Erreurs transitoires (SQLSTATE `08*`, `57P0x`, `53300`…) : nouvelles tentatives à délai exponentiel ; une requête coupée est rejouée une fois hors transaction ; une transaction coupée avant COMMIT est relancée une fois.
- Coupe-circuit par requête : après un échec de connexion, les appels suivants échouent immédiatement.
- Mode résilient : base indisponible → pages GET affichées avec bandeau, POST en 503 avec rafraîchissement automatique, `/sante` en 503 ; reprise automatique au retour de la base.
- Migrations protégées par un verrou consultatif PostgreSQL ; purge opportuniste des données expirées.

## Visiteur anonyme

Cookie `chronos_visitor` : jeton 256 bits, seule son empreinte SHA-256 est en base. Identité créée à la première action à enregistrer, conservation glissante de 180 jours, suppression complète via « Réinitialiser mon parcours ». Aucune IP, e-mail ou user-agent n’est stocké (les compteurs anti-abus n’enregistrent qu’une empreinte).

## Configuration

Voir `.env.example` : `DATABASE_URL`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `TRUST_PROXY`, `DB_CONNECT_TIMEOUT`, `DB_CONNECT_RETRIES`, `DB_RETRY_BASE_MS`, `ADMIN_PASSWORD_HASH` (vide = administration désactivée).

En local, Docker Compose fournit PHP 8.4 + Apache (`127.0.0.1:8080`) et PostgreSQL 17 (`127.0.0.1:5433`) ; les migrations sont appliquées au démarrage du conteneur.
