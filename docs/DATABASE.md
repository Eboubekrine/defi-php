# Base de données PostgreSQL

## Prérequis

PostgreSQL 13 ou plus (17 en local via Docker) ; PHP avec `pdo_pgsql`. Accès configuré par `DATABASE_URL`.

## Migrations

`schema_migrations` enregistre chaque fichier de `database/migrations/`, appliqué dans l’ordre, en transaction, sous verrou consultatif :

- `001_schema.sql` : schéma complet ;
- `002_seed_contributions.sql` : exemples éditoriaux fictifs (statut `seeded`, étiquetés dans l’interface).

```bash
docker compose exec app php bin/migrate.php            # applique puis synchronise le catalogue (6 salles, 20 archives)
docker compose exec app php bin/migrate.php --status   # migrations en attente
docker compose exec app php bin/build-init-sql.php     # régénère database/init.sql (base vide, exécution unique)
```

## Tables

| Table | Rôle |
|---|---|
| `museum_rooms`, `museum_archives` | clés de référence synchronisées depuis `app/Data/museum.json` |
| `visitors` | empreinte du jeton anonyme, expiration glissante |
| `restored_archives` | archives restaurées (unique par visiteur et archive) |
| `challenge_results` | défis réussis, tentatives |
| `visited_rooms`, `viewed_exhibitions` | parcours et consultations |
| `missions` | étapes du passeport et missions Future Lab |
| `visitor_state` | état courant `jsonb` (`lab`, `nouakchott`) |
| `simulations` | historique Future Lab et Nouakchott |
| `capsules` | capsule privée, une par visiteur |
| `contributions` | engagements publics : `pending`, `approved`, `rejected`, `seeded` |
| `rate_limits` | compteurs anti-abus par empreinte, action et fenêtre |
| `sessions` | sessions PHP (identifiant stocké haché) |

## Intégrité

- Clés étrangères avec `ON DELETE CASCADE` depuis `visitors` : la réinitialisation supprime tout.
- Clés primaires composées contre les doublons ; `CHECK` sur longueurs, statuts, types et compteurs.
- Index sur expirations, historiques, consultations, contributions et sessions.
- Écritures idempotentes par `INSERT … ON CONFLICT` ; limitation de débit atomique (`ON CONFLICT … RETURNING`).
- Totaux du musée jamais stockés : calculés depuis les vingt archives connues.

## Sauvegarde

```bash
docker compose exec db pg_dump -U chronos chronos > sauvegarde.sql   # ne jamais placer dans public/ ni dans Git
```

`docker compose down -v` efface la base locale.
