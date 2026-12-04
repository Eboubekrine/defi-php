# Tests du backend

Suites sans dépendance externe, exécutées dans le conteneur de développement (PHP 8.4, `mbstring`, `pdo_pgsql`, `curl`).

## Tests unitaires (sans base)

```bash
docker compose exec app php tests/unit.php
```

Contenu (6 salles, 20 archives, sources) ; parité des moteurs PHP avec la référence TypeScript (`tests/fixtures/reference-engines.json`, généré par `tools/generate-engine-fixtures.mjs`) : 30 cas Future Lab, 29 plans Nouakchott, 27 défis (réponse juste, fausse, vide, formulaire) ; analyse de `DATABASE_URL` ; routeur ; échappement ; redirections locales ; contrôle d’origine ; IP derrière proxy ; projection du globe ; absence de JavaScript dans les vues et le CSS.

## Tests d’intégration HTTP (instance locale uniquement)

```bash
docker compose exec app php tests/http.php
```

Toutes les pages (statut, absence de script, CSP, structure) ; 404/405 ; fichiers internes inaccessibles ; `/sante` ; cookies ; CSRF absent, falsifié et origine étrangère → 403 ; réponse fausse puis restauration des 20 archives (100 %) et idempotence ; Future Lab (exemple, enregistrement, ajustement, valeurs invalides, mission) ; plans Nouakchott ; capsule avec charge XSS échappée ; contributions (modération obligatoire, validation) ; administration ; réinitialisation. L’URL cible est refusée si elle n’est pas locale.

Scénario d’administration activée : lancer un serveur de test avec `ADMIN_PASSWORD_HASH` et passer `ADMIN_TEST_PASSWORD` (connexion, publication, retrait, déconnexion, refus pour un visiteur).

## Résultats (4 décembre 2026)

- `tests/unit.php` : 1414 contrôles réussis.
- `tests/http.php` : 299 contrôles réussis ; 305 avec l’administration activée.
- Mode hors ligne (base arrêtée manuellement) : pages 200 avec bandeau, POST 503, reprise automatique après redémarrage.

## Non couvert

Charge concurrente prolongée, PostgreSQL distant, HTTPS réel, nouvelle passe visuelle navigateur et WCAG automatisée (les audits Playwright/Axe de `tools/` datent de la version précédente).
