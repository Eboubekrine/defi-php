# Sécurité

## Injection SQL
PDO en mode exception, requêtes préparées natives (`ATTR_EMULATE_PREPARES=false`), paramètres typés ; aucune valeur dynamique concaténée dans le SQL. `DATABASE_URL` est filtrée (paramètres DSN autorisés uniquement, valeurs protégées).

## XSS
Toute donnée dynamique passe par `e()` (`htmlspecialchars`, `ENT_QUOTES | ENT_SUBSTITUTE`). CSP stricte : `script-src 'none'`, `frame-ancestors 'none'`, ressources limitées au site. Aucun JavaScript livré (vérifié par les tests).

## CSRF
Jeton de session aléatoire (`_csrf`, validité 2 h, `hash_equals`) sur chaque formulaire POST, plus contrôle `Origin`/`Referer` : une origine étrangère ou `null` est refusée (403) avant toute mutation.

## Sessions et cookies
- Sessions stockées dans PostgreSQL, identifiant haché en SHA-256, mode strict, régénération après connexion et réinitialisation.
- Cookies `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS ; session `chronos_sid`, visiteur `chronos_visitor` (180 jours glissants).
- Administration : empreinte argon2id/bcrypt en variable d’environnement, expiration après 30 min d’inactivité, désactivée si l’empreinte est vide.

## Validation et abus
- Corps POST ≤ 16 KiB ; listes blanches d’actions ; entiers bornés ; longueurs contrôlées en PHP et en SQL.
- Redirections internes uniquement (`safe_path` : pas de `//`, CR/LF ni URL absolue).
- Bâtisseurs : consentement explicite, champ piège anti-robots, modération obligatoire avant publication.
- Limites de débit (réponse 429 + `Retry-After`) :

| Action | Limite |
|---|---:|
| défis | 40 / min |
| Future Lab, Nouakchott | 60 / min |
| missions | 40 / min |
| capsule | 6 / h |
| réinitialisation | 5 / h |
| contribution | 3 / h |
| connexion administration | 5 / 15 min (par IP) |

- `TRUST_PROXY=1` seulement derrière un proxy de confiance ; l’IP retenue est alors la dernière entrée de `X-Forwarded-For` (les précédentes peuvent être forgées).

## En-têtes et fichiers
CSP, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Cache-Control: no-store` sur les pages, HSTS (sans `includeSubDomains`) en HTTPS. Seul `public/` est servi ; `.htaccess` refuse les fichiers cachés et chaque dossier interne contient `Require all denied`. Erreurs génériques côté visiteur, détails dans le journal (secrets masqués).

## Secrets
Aucun secret dans le code : `.env` (ignoré par Git, `chmod 600`) ou variables d’environnement. `.env.example` ne contient que des valeurs fictives. Le mot de passe `chronos-local` de `docker-compose.yml` ne sert qu’à la base de développement, exposée uniquement sur `127.0.0.1`.

## Limites
Un cookie visiteur volé agit comme jeton porteur (HTTPS obligatoire en production). Pas de récupération multi-appareil, volontairement. Ces mesures ne remplacent pas une revue de l’hébergement.
