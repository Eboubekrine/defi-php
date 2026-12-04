# Audit du prototype CHRONOS 2046 — PHP Edition

Date de clôture : 4 décembre 2026  
Périmètre : interface publique PHP, 6 salles, 20 expositions, parcours, sessions et responsive.  
Projet de référence : `~/Downloads/chronos-2046` (consulté uniquement).  
Prototype audité : `~/Downloads/defi-php`.

## Conclusion

Le prototype est navigable et présentable avec la commande prévue :

```bash
php -S localhost:8000 -t public
```

La passe finale valide 39 URL, les 6 salles, les 20 défis d’exposition, la progression jusqu’à 100 %, le Future Lab, la mission Nouakchott, la capsule, le passeport, le globe/liste terrestre et les liens internes. Le site public ne contient ni JavaScript, ni framework, ni CDN, ni Firebase, ni dépendance d’exécution envers le dépôt Next.js.

La fidélité n’est pas annoncée à 100 %. Les composants impossibles à reproduire strictement sans JavaScript — WebGL, mise à jour instantanée des curseurs et dialogues pilotés par React — sont adaptés en PHP/HTML/CSS. Les captures comparatives sont conservées dans `artifacts/reference/` et `artifacts/audit/screenshots/`.

## Résultats des tests

| Contrôle | Résultat final |
|---|---:|
| Syntaxe PHP, tous les fichiers de `app/`, `public/` et `tests/` | Réussi |
| Test structurel `tests/smoke.php` | Réussi |
| Routes contrôlées par Playwright | 39 |
| Contrôles Playwright fonctionnels et responsive | 364 réussis, 0 échec |
| Pages publiques contrôlées par Axe WCAG A/AA | 38 |
| Violations Axe finales | 0 |
| Captures finales desktop/tablette/mobile | 48 |
| Liens de sources externes uniques | 9 sur 9 en HTTP 200 |
| Débordements horizontaux | 0 à 1440, 768, 390 et 320 px |
| Éléments `<script>` dans les pages | 0 |
| Fichiers JS/TS dans `app/` et `public/` | 0 |
| Boutons `type="button"` inertes | 0 |

Les rapports machine sont dans :

- `artifacts/audit/browser-report.json` ;
- `artifacts/audit/accessibility-report.json` ;
- `artifacts/audit/screenshots/`.

## Fonctionnalités validées

- Introduction cinématographique CSS, passage immédiat, pause native et réduction des mouvements.
- Hall vivant, portail et cinq paliers de progression calculés à partir des 20 archives.
- Navigation vers les 6 salles et leurs 20 expositions.
- Un défi sans chronomètre pour chaque exposition, réponse incorrecte réessayable et restauration unique.
- Progression bornée et dédupliquée dans la session PHP ; état des salles, archives, missions et épilogue complet.
- Flux temporel 2006–2046 avec séparation visible entre faits historiques et scénarios fictifs.
- Future Lab : six allocations, budget exact de 100, trois exemples, six indicateurs déterministes et quatre missions vérifiables.
- Mission Nouakchott : six investissements, quatre plans d’exemple, validation à 100 points et enregistrement dans le passeport.
- Terre 2046 : globe CSS décoratif, six régions interactives via `details` et alternative textuelle accessible.
- Capsule privée en session : validation serveur, scellement, lecture et effacement confirmé.
- Catalogue : recherche, tri, filtres par statut et salle, compteur et état vide, sans JavaScript.
- Passeport : archives, salles visitées, missions, capsule et réinitialisation confirmée.
- Épilogue court à toute progression et version complète à 100 %.
- Menu, liens, formulaires et sources externes contrôlés.

## Différences visuelles corrigées

- Suppression des avertissements PHP qui apparaissaient au-dessus de l’interface lorsque le dossier système des sessions était absent ; utilisation d’un dossier temporaire dédié et cookie `HttpOnly`/`SameSite=Lax`.
- Réalignement du hall sur les captures de référence : portes abstraites colorées et motif architectural, sans photographies ajoutées dans ces cartes.
- Conservation des tokens d’origine : fond `#080D16`, surface `#101B2B`, cyan `#54E6E7`, or `#E9C77B`, espoir `#50C99A`, texte `#F4F5F7` et couleurs propres aux six salles.
- Polices locales Space Grotesk, Inter et IBM Plex Mono vérifiées ; aucun chargement distant.
- Ajout des commandes et sections manquantes du Future Lab et de Nouakchott avec la même grille éditoriale, les mêmes bordures, teintes et hiérarchies.
- Catalogue rendu réellement fonctionnel tout en conservant les cartes, badges, années et couleurs des salles.
- Correction du débordement de 16 px de l’épilogue à 320 px.
- Correction de 34 contrastes insuffisants sur le passeport : l’atténuation ne touche plus le texte, seulement les symboles décoratifs des états incomplets.
- Ajustements responsive des formulaires, missions, filtres et dialogues sur tablette et mobile.

## Problèmes classés par priorité

### Critique

Aucun problème critique ouvert.

Problèmes critiques corrigés : avertissements de session visibles, boutons de mission inertes, absence de validation de plusieurs actions et restauration complète non testée.

### Haute

Ouvert : avec la commande PHP imposée, une URL arbitraire qui ne possède aucun dossier physique reçoit la page 404 générique du serveur intégré. La route de démonstration `/inexistante` possède bien la 404 CHRONOS, et toutes les routes réelles ont un point d’entrée physique. Une réécriture serveur ou un script routeur serait nécessaire pour généraliser cette page sans changer la commande de lancement.

Corrigés : filtres du catalogue, mission Nouakchott, suivi des salles et missions, validation serveur de la capsule, confirmation des effacements, contraste du passeport et débordement à 320 px.

### Moyenne

- Le globe WebGL/Three.js du projet principal est remplacé par un globe CSS et une liste régionale accessible. Toutes les informations restent accessibles, mais la rotation 3D n’est pas reproduite.
- Les curseurs du laboratoire ne recalculent pas l’écran pendant le glissement : ils sont évalués après envoi du formulaire PHP. Les exemples réduisent le nombre d’allers-retours.
- La visite guidée expose les cinq étapes dans un panneau natif unique plutôt que dans un dialogue étape par étape.
- Les 20 défis sont reliés aux 20 archives, mais emploient une mécanique HTML volontairement homogène à deux choix ; le projet principal possède davantage de variantes de défis.
- Les sessions PHP persistent pendant la session navigateur, pas après expiration comme le stockage local du prototype Next.js.
- Le mode de démonstration isolé du passeport, l’export texte de capsule et la comparaison de deux allocations de laboratoire ne sont pas encore reproduits.

### Faible

- Le catalogue PHP filtre une salle à la fois ; le prototype React autorise une sélection multiple.
- Le bouton de fermeture du menu recharge la route courante afin de fermer le composant `details`, adaptation nécessaire sans script.
- `:has()` est utilisé pour la pause CSS de l’introduction ; les navigateurs modernes ciblés le prennent en charge, mais un navigateur ancien conservera seulement le bouton « Passer » et `prefers-reduced-motion`.

## Contraintes PHP auditées

- Le HTML livré contient zéro balise `<script>` et aucune URL `javascript:`.
- `app/` et `public/` ne contiennent aucun fichier `.js`, `.jsx`, `.ts` ou `.tsx`.
- Aucun React, Next.js, Tailwind, Bootstrap, Firebase ou autre framework n’est chargé par le site.
- Les interactions reposent sur liens, formulaires POST/GET, sessions PHP, contrôles HTML natifs, `details`, SVG et CSS.
- Les images et polices sont des copies locales ; aucun lien symbolique ne pointe vers le projet principal.
- La CSP renvoyée contient `script-src 'none'`.
- Les scripts Node de `tools/` servent exclusivement aux tests Playwright externes autorisés ; ils ne sont ni publiés ni chargés par les pages.

## Vérification du sujet national 2026

L’énoncé local `La Nuit de l’Info 2026 - Sujet.pdf` a été lu. Le prototype répond aux éléments centraux : musée des réussites de l’humanité, période 2006–2046, inventions/découvertes/innovations, aventures humaines, salles, collections, visite guidée, transmission, inspiration et ouverture au plus grand nombre. Les visites guidées et formes d’exposition sont présentées par le sujet comme des pistes créatives, pas comme une liste technique obligatoire.

Le dépôt de référence rappelle que l’éligibilité d’un prototype préparé avant la Nuit et les modalités exactes du concours doivent être confirmées auprès des organisateurs. Cet audit technique ne constitue pas cette confirmation.

## Limitations techniques

- Pas de base de données, d’authentification, de Firebase, de publication communautaire ni de modération, conformément au périmètre demandé.
- Les données de session sont privées côté serveur local mais temporaires ; un hébergement futur devra configurer un stockage de sessions fiable, HTTPS et une politique de conservation.
- Axe ne remplace pas une revue humaine complète au lecteur d’écran. Les contrôles clavier, focus visible, libellés, réduction des mouvements et 320 px ont toutefois été vérifiés.
- La comparaison visuelle utilise les captures de référence existantes et une revue par gabarit. Les 20 expositions partagent le même gabarit et ont toutes été parcourues en desktop/mobile ; une mesure de différence pixel brute n’est pas pertinente pour les composants animés et les adaptations CSS imposées.

## Recommandations pour la prochaine phase

1. Ajouter un routeur frontal/rewrite pour servir la 404 CHRONOS sur toute URL inconnue dans l’environnement de production.
2. Enrichir les 20 défis à partir des variantes de `challenge-data.ts`, en conservant des contrôles HTML natifs et une évaluation PHP.
3. Ajouter un mode démonstration PHP isolé de la progression réelle, puis l’export texte de capsule.
4. Ajouter la comparaison de deux simulations enregistrées et des résultats Nouakchott plus détaillés, toujours présentés comme pédagogiques.
5. Effectuer une revue manuelle NVDA/VoiceOver et un test zoom 200 % avant présentation finale.
6. Ne connecter un backend qu’après définition du consentement, de la modération, des règles de sécurité et de la conservation des données.

## Commandes de reproduction

```bash
php -S localhost:8000 -t public
php -l app/functions.php
php -l app/views.php
php tests/smoke.php
node tools/audit-browser.mjs
node tools/audit-a11y.mjs
node tools/capture-audit.mjs
```

Les trois dernières commandes sont des outils de test externes et nécessitent Playwright/Axe dans l’environnement d’audit. Elles ne sont pas nécessaires pour exécuter le site.
