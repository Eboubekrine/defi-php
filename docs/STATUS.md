# État de livraison — CHRONOS 2046 PHP Edition

Date : 4 décembre 2026

## CHR-PHP-01 — Migration visuelle et fonctionnelle

Statut : **implémenté et testé localement**.

### Périmètre livré

- 14 espaces publics du menu, 6 salles et 20 routes d’exposition.
- Reproduction du système visuel : palette, polices locales, images, trames, portail, cartes de salles, hiérarchie éditoriale, timeline et laboratoire.
- Interactions sans JavaScript : navigation, menu `details`, formulaires, restauration par défi, progression, capsule et Future Lab via sessions PHP.
- Responsive desktop, tablette, mobile 390 px et 320 px.
- Accessibilité : skip link, landmarks, labels, contrôles natifs, focus visible, information non portée par la couleur seule et réduction des mouvements.

### Fichiers principaux

- `app/functions.php`, `app/views.php`, `app/museum.json`
- `public/index.php`, `public/assets/css/style.css`
- `public/assets/images/*`, `public/assets/fonts/*`
- points d’entrée dans `public/{route}/index.php`
- `README.md`, `tests/smoke.php`

### Tests réellement exécutés

- Lint PHP sur tous les fichiers PHP : réussi, aucune erreur de syntaxe.
- Test HTTP de session : restauration d’une archive et progression `01/20` dans le passeport.
- Playwright initial sur 16 routes en 1440×900, 768×1024, 390×844 et 320×640, puis passe finale sur 13 routes en desktop et mobile : aucune erreur console et aucun débordement horizontal sur le prototype PHP ; route inexistante correctement servie en 404.
- Comparaison visuelle manuelle des captures du hall, de GAÏA, d’une exposition, du flux et du Future Lab.

### Limites et preuves

- La fidélité visuelle est élevée sur les vues comparées, mais n’est pas annoncée comme 100 % : les interactions React/Three.js du prototype de référence ont été adaptées en CSS/SVG/HTML natif, conformément à l’interdiction de JavaScript.
- Le serveur Next.js de référence a produit une erreur de compilation tardive sur l’export `Island` lors de la passe mobile/narrow ; les captures desktop et tablette antérieures étaient exploitables. Le dépôt original n’a pas été corrigé ni modifié.
- PHP n’était pas installé au niveau système dans l’environnement de travail. Un paquet PHP a été décompressé dans `/tmp` sans installation globale pour le lint, le serveur et les tests. Le lancement livré reste la commande standard du README.
- La console `/administration/chronos` dépend de Firebase et n’est pas incluse dans le prototype public, conformément au backend différé.

## CHR-PHP-02 — Audit complet et corrections

Statut : **terminé le 4 décembre 2026**.

- 364 contrôles Playwright finaux : 0 échec.
- 38 pages analysées par Axe WCAG A/AA : 0 violation finale.
- 48 captures finales desktop, tablette et mobile.
- 9 liens de sources externes sur 9 répondent en HTTP 200.
- Visite guidée, filtres, missions Future Lab, mission Nouakchott, suivi du passeport, capsule, pause d’introduction, contraste et responsive corrigés.
- Rapport détaillé : `docs/AUDIT-PROTOTYPE.md`.

## CHR-PHP-03 — Backend définitif et persistance

Statut : **implémenté et validé localement le 4 décembre 2026**.

- PDO SQLite centralisé, migrations versionnées, contraintes, index, transactions et requêtes préparées.
- Identité anonyme 256 bits, empreinte seule en base, conservation glissante de 180 jours et suppression complète.
- Progression, salles, consultations, défis, missions, passeport, simulations, capsule et contributions persistés.
- CSRF, cookies sécurisés, rotation de session, validation serveur, rate limiting, erreurs 503 génériques et stockage hors webroot.
- Tests : 29 contrôles backend PHP et 13 contrôles backend navigateur, tous réussis.
- Régression : 364 contrôles Playwright sans échec, 38 pages Axe sans violation automatisée, 48 captures régénérées.
- Documentation : `docs/BACKEND.md`, `docs/DATABASE.md`, `docs/SECURITY.md`, `docs/BACKEND-TESTS.md`.

Limites : SQLite nécessite un volume persistant et une instance d’écriture principale ; les contributions publiques et la modération opérationnelle restent désactivées ; PostgreSQL demandera un jeu de migrations SQL adapté.

## CHR-PHP-04 — MVC natif et PostgreSQL

Statut : **fonctionnel en local (Docker) le 4 décembre 2026**. Déploiement non effectué (mission séparée).

- MVC natif (routeur, contrôleurs, dépôts, services, vues), PostgreSQL via PDO `pdo_pgsql`, sessions en base, reconnexion automatique.
- Moteurs défis / Future Lab / Nouakchott portés depuis la référence TypeScript ; globe SVG côté serveur.
- Tests réellement exécutés : `tests/unit.php` 1414 contrôles OK (parité moteurs sur 30 + 29 cas et 27 défis) ;
  `tests/http.php` 299 contrôles OK (305 avec administration activée) ; mode hors ligne vérifié (base arrêtée : pages 200 + bandeau,
  POST 503, reprise après redémarrage) ; aucun avertissement PHP dans les journaux.
- Corrections : coupe-circuit de connexion par requête (7 s → 2,3 s base arrêtée), bandeau hors ligne pour tout visiteur,
  IP client prise en fin de `X-Forwarded-For` (anti-usurpation), HSTS sans `includeSubDomains`.
- Limites : pas de nouvelle passe visuelle navigateur (aucun navigateur headless disponible) ; 6 vues créées en parallèle par un
  autre processus ont été réécrites (version antérieure non récupérable, sauvegarde du projet : `../defi-php-backup-20261204.tar.gz`).

## CHR-PHP-05 — Finitions documentaires et vérifications

- Documentation technique (`BACKEND`, `DATABASE`, `SECURITY`, `BACKEND-TESTS`) réécrite pour PostgreSQL et l’architecture MVC.
- Six vues réécrites comparées à l’original (sauvegarde) : aucune classe de design perdue sauf l’avertissement `builder-note`, rétabli ; formulaires avec CSRF et libellés.
- Git : `.env`, sauvegardes, bases et journaux ignorés ; aucun secret trouvé (le projet n’est pas encore un dépôt Git).
- Tests : `tests/unit.php` 1414 OK, `tests/http.php` 299 OK.
