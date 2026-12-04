# CHRONOS 2046 — PHP Edition

Musée numérique CHRONOS 2046 (défi « Re-bienvenue au PHP », Nuit de l’Info 2026) :
PHP 8 natif en MVC, HTML5 et CSS3 uniquement — **aucun JavaScript livré** (CSP `script-src 'none'`), aucun framework.
Persistance PostgreSQL via PDO `pdo_pgsql`.

## Lancement local (Docker)

Prérequis : Docker avec Compose.

```bash
docker compose up -d --build        # PHP 8.4 + Apache sur http://127.0.0.1:8080, PostgreSQL 17 sur 127.0.0.1:5433
docker compose logs -f app          # migrations appliquées automatiquement au démarrage
```

Ouvrir <http://127.0.0.1:8080>. Arrêt : `docker compose down` (ajouter `-v` pour effacer la base locale).

Commandes utiles :

```bash
docker compose exec app php bin/migrate.php --status   # état des migrations
docker compose exec app php bin/hash-password.php      # empreinte pour ADMIN_PASSWORD_HASH (modération)
docker compose exec app php bin/build-init-sql.php     # régénère database/init.sql
```

Sans Docker : PHP ≥ 8.2 avec `pdo_pgsql` et `mbstring`, une base PostgreSQL, un fichier `.env` copié depuis
`.env.example` (`DATABASE_URL`), puis `php bin/migrate.php` et `php -S 127.0.0.1:8000 -t public public/index.php`.

## Tests

```bash
docker compose exec app php tests/unit.php   # moteurs comparés à la référence TypeScript, routeur, sécurité (sans base)
docker compose exec app php tests/http.php   # parcours complet contre l'instance locale (CSRF, XSS, défis, labo, capsule…)
```

## Fonctionnalités

Introduction animée, hall, 6 salles, 20 expositions avec défis de restauration (5 types), flux temporel, catalogue filtrable,
archives humaines, Future Lab (6 leviers, missions), mission Nouakchott 2046, Terre 2046 (globe SVG rendu côté serveur),
capsule temporelle privée, passeport de progression, bâtisseurs (contributions modérées), administration, épilogue.
Interactions en CSS (`details`, `:checked`, `:has()`, animations liées au défilement) et formulaires PHP (PRG) ;
`prefers-reduced-motion`, navigation clavier et mobile respectés.

## Architecture

- `public/` : contrôleur frontal `index.php`, `.htaccess`, CSS, polices, images (seule racine web).
- `app/Core/` : application, routeur, requête/réponse, vues, base (reconnexion et reprise), sessions en base, CSRF, journaux.
- `app/Controllers/`, `app/Repositories/`, `app/Services/` (moteurs de défis, Future Lab, Nouakchott, globe), `app/Views/`.
- `app/Data/` : contenus statiques du musée ; `database/migrations/` : schéma PostgreSQL ; `database/init.sql` : script complet.
- `config/` : configuration et routes ; secrets uniquement par variables d’environnement (`.env.example`).

## Sécurité

Requêtes préparées natives, échappement systématique, jeton CSRF + contrôle d’origine, sessions PostgreSQL à identifiants
hachés, cookies `HttpOnly`/`SameSite`/`Secure`, CSP stricte, limitation de débit, mode résilient si la base est indisponible
(pages lisibles avec bandeau, écritures en 503 puis reprise automatique).

Le déploiement fera l’objet d’une mission séparée (`bin/deploy.sh` est préparé, non exécuté).
