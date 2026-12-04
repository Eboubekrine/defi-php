<?php
declare(strict_types=1);

/*
 * Tests d'intégration HTTP contre une instance locale (jamais la production).
 * Usage (pile Docker de développement) : docker compose exec app php tests/http.php
 * Variable optionnelle : BASE_URL (défaut http://localhost).
 */
require dirname(__DIR__) . '/app/autoload.php';

use Chronos\Core\Config;
use Chronos\Repositories\MuseumRepository as Museum;
use Chronos\Services\ChallengeEngine;

Config::set(require dirname(__DIR__) . '/config/app.php');
$base = rtrim(getenv('BASE_URL') ?: 'http://localhost', '/');
if (!preg_match('#^http://(localhost|127\.0\.0\.1)(:\d+)?$#', $base)) {
    fwrite(STDERR, "BASE_URL doit désigner une instance locale.\n");
    exit(2);
}

$passed = 0;
$failures = [];
function check(bool $condition, string $label): void
{
    global $passed, $failures;
    $condition ? $passed++ : $failures[] = $label;
}

final class Client
{
    private string $jar;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'chronos-jar');
    }

    public function __destruct()
    {
        @unlink($this->jar);
    }

    /** @return array{status:int,headers:string,body:string,location:string} */
    public function request(string $method, string $path, array $form = [], array $headers = []): array
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
        }
        $raw = (string) curl_exec($ch);
        $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $head = substr($raw, 0, $size);
        preg_match('/^location:\s*(\S+)/mi', $head, $m);
        return ['status' => $status, 'headers' => $head, 'body' => substr($raw, $size), 'location' => $m[1] ?? ''];
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /** Envoie un formulaire avec le jeton CSRF de la page $from, puis suit la redirection PRG. */
    public function submit(string $from, string $action, array $form, ?string $origin = null): array
    {
        $page = $this->get($from);
        preg_match('/name="_csrf" value="([^"]+)"/', $page['body'], $m);
        $form['_csrf'] ??= $m[1] ?? '';
        $post = $this->request('POST', $action, $form, ['Origin: ' . ($origin ?? $this->base)]);
        if ($post['status'] === 303 || $post['status'] === 302) {
            $target = parse_url($post['location'], PHP_URL_PATH) ?: '/';
            $post['next'] = $this->get($target);
        }
        return $post;
    }
}

function form_for(array $challenge, mixed $answer): array
{
    $form = ['challenge' => $challenge['id']];
    return $form + match ($challenge['type']) {
        'fact-or-fiction' => ['verdict' => $answer],
        'fragments' => ['blank' => $answer],
        'innovation' => ['role' => $answer],
        'decision' => ['option' => $answer['optionId'], 'criterion' => $answer['criterionId']],
        'timeline' => ['position' => array_combine($answer, array_map('strval', range(1, count($answer))))],
    };
}

$visitor = new Client($base);

/* ---------- Pages publiques ---------- */
$routes = ['/', '/musee', '/flux', '/archives-humaines', '/final', '/catalogue', '/nouakchott-2046', '/labo', '/terre', '/capsule', '/passeport', '/batisseurs', '/robots.txt', '/sitemap.xml', '/sante'];
foreach (Museum::rooms() as $room) {
    $routes[] = '/salles/' . $room['slug'];
}
foreach (Museum::archives() as $archive) {
    $routes[] = '/exposition/' . $archive['id'];
}
foreach ($routes as $path) {
    $r = $visitor->get($path);
    check($r['status'] === 200, "GET $path → 200 (reçu {$r['status']})");
    check(!preg_match('/<script|\son[a-z]+\s*=\s*["\']|javascript:/i', $r['body']), "aucun JavaScript dans $path");
    check(!preg_match('/(Warning|Notice|Fatal error|Deprecated):/', $r['body']), "aucune erreur PHP dans $path");
    if (str_contains($r['headers'], 'text/html')) {
        check(str_contains($r['headers'], "script-src 'none'"), "CSP stricte sur $path");
        check((bool) preg_match('/^x-content-type-options:\s*nosniff/mi', $r['headers']), "nosniff sur $path");
        check(str_contains($r['body'], '<main') && str_contains($r['body'], 'lang="fr"'), "structure accessible sur $path");
    }
}
check($visitor->get('/inexistant')['status'] === 404, 'page inconnue → 404');
check($visitor->get('/exposition/inconnue')['status'] === 404, 'exposition inconnue → 404');
check($visitor->request('PUT', '/labo')['status'] === 405, 'méthode refusée → 405');
foreach (['/.env', '/app/autoload.php', '/config/app.php', '/database/init.sql', '/composer.json'] as $secret) {
    check(in_array($visitor->get($secret)['status'], [403, 404], true), "fichier interne inaccessible : $secret");
}
$health = json_decode($visitor->get('/sante')['body'], true);
check(($health['database'] ?? '') === 'ok', 'santé : base joignable');
check(!str_contains($visitor->get('/sante')['headers'], 'chronos_sid'), 'santé : aucune session ouverte');

/* ---------- Cookies ---------- */
$page = $visitor->get('/passeport');
$first = $visitor->get('/musee');
$cookieHeaders = $page['headers'] . $first['headers'];
if (preg_match('/^set-cookie:\s*chronos_sid=[^\r\n]*/mi', $cookieHeaders, $m)) {
    check(stripos($m[0], 'httponly') !== false && stripos($m[0], 'samesite=lax') !== false, 'cookie de session HttpOnly + SameSite');
}

/* ---------- CSRF et origine ---------- */
$challenge = Museum::primaryChallenge('crispr') ?? Museum::primaryChallenge(Museum::archives()[0]['id']);
$archiveId = $challenge['archiveId'] ?? Museum::archives()[0]['id'];
$missing = $visitor->request('POST', "/exposition/$archiveId/defi", form_for($challenge, ChallengeEngine::correctAnswer($challenge)), ['Origin: ' . $base]);
check($missing['status'] === 403, 'POST sans jeton CSRF → 403 (reçu ' . $missing['status'] . ')');
$forged = $visitor->submit("/exposition/$archiveId", "/exposition/$archiveId/defi", form_for($challenge, ChallengeEngine::correctAnswer($challenge)), 'https://evil.example');
check($forged['status'] === 403, 'POST d’une origine étrangère → 403 (reçu ' . $forged['status'] . ')');
$bad = $visitor->submit("/exposition/$archiveId", "/exposition/$archiveId/defi", form_for($challenge, ChallengeEngine::correctAnswer($challenge)) + ['_csrf' => str_repeat('a', 64)]);
check($bad['status'] === 403, 'POST avec jeton falsifié → 403');
check(str_contains($visitor->get('/passeport')['body'], '00<span>/20'), 'aucune restauration après les POST refusés');

/* ---------- Défis : réponse fausse puis juste, 20 archives ---------- */
$restored = 0;
foreach (Museum::archives() as $archive) {
    $c = Museum::primaryChallenge($archive['id']);
    $answer = ChallengeEngine::correctAnswer($c);
    if ($restored === 0) {
        $wrong = $c['type'] === 'timeline' ? array_reverse($answer) : (is_array($answer) && !isset($answer['optionId']) ? array_map(static fn () => 'zzz', $answer) : ['optionId' => 'zzz', 'criterionId' => 'zzz']);
        $r = $visitor->submit('/exposition/' . $archive['id'], '/exposition/' . $archive['id'] . '/defi', form_for($c, $wrong));
        check($r['status'] === 303, 'réponse fausse → PRG 303');
        check(str_contains($visitor->get('/passeport')['body'], '00<span>/20'), 'réponse fausse : rien restauré');
    }
    $r = $visitor->submit('/exposition/' . $archive['id'], '/exposition/' . $archive['id'] . '/defi', form_for($c, $answer));
    check($r['status'] === 303 && ($r['next']['status'] ?? 0) === 200, 'réponse juste → PRG ' . $archive['id']);
    $restored++;
}
$passport = $visitor->get('/passeport')['body'];
check(str_contains($passport, '20<span>/20'), 'vingt fragments restaurés');
check(str_contains($passport, '100%'), 'restauration à 100 %');
// Rejouer un défi réussi ne double pas le compteur.
$c = Museum::primaryChallenge(Museum::archives()[0]['id']);
$visitor->submit('/exposition/' . $c['archiveId'], '/exposition/' . $c['archiveId'] . '/defi', form_for($c, ChallengeEngine::correctAnswer($c)));
check(str_contains($visitor->get('/passeport')['body'], '20<span>/20'), 'idempotence de la restauration');

/* ---------- Future Lab ---------- */
$preset = Museum::lab()['presets'][0];
$r = $visitor->submit('/labo', '/labo', ['op' => 'preset:0']);
check($r['status'] === 303 && str_contains($r['next']['body'] ?? '', $preset['name']), 'exemple Future Lab chargé');
$alloc = array_fill_keys(['sante', 'education', 'energie', 'eau', 'mobilite', 'numerique'], '0');
$keys = array_keys($alloc);
$r = $visitor->submit('/labo', '/labo', ['op' => 'save', 'alloc' => $alloc] + $alloc);
check($r['status'] === 303, 'Future Lab : enregistrement');
$r = $visitor->submit('/labo', '/labo', ['op' => 'adjust:' . $keys[0] . ':5'] + $alloc + ['alloc' => $alloc]);
check($r['status'] === 303, 'Future Lab : ajustement ±5');
$r = $visitor->submit('/labo', '/labo', ['op' => 'adjust:inconnu:5'] + $alloc);
check($r['status'] === 400, 'Future Lab : ajustement inconnu → 400');
$r = $visitor->submit('/labo', '/labo', ['op' => 'save', 'sante' => '-5'] + $alloc);
check($r['status'] === 303 && str_contains($r['next']['body'] ?? '', 'corrigez'), 'Future Lab : valeur négative refusée');
$mission = Museum::lab()['missions'][0];
$r = $visitor->submit('/labo', '/labo/mission', ['mission' => $mission['id']]);
check($r['status'] === 303 && ($r['next']['status'] ?? 0) === 200, 'mission évaluée');
check($visitor->submit('/labo', '/labo/mission', ['mission' => 'inconnue'])['status'] === 400, 'mission inconnue → 400');

/* ---------- Nouakchott ---------- */
foreach (Museum::nouakchott()['presets'] as $p) {
    $r = $visitor->submit('/labo', '/labo/nouakchott', ['op' => 'preset:' . $p['id']]);
    check($r['status'] === 303 && str_contains($r['next']['body'] ?? '', $p['name']), 'plan Nouakchott ' . $p['id']);
}
check($visitor->submit('/labo', '/labo/nouakchott', ['op' => 'preset:inconnu'])['status'] === 400, 'plan inconnu → 400');

/* ---------- Capsule : échappement XSS ---------- */
$payload = '<img src=x onerror=alert(1)><script>alert(2)</script>"\'';
$r = $visitor->submit('/capsule', '/capsule', ['problem' => $payload, 'innovation' => 'Dessalement solaire', 'commitment' => 'Planter des arbres', 'signature' => 'Test']);
$html = $r['next']['body'] ?? '';
check($r['status'] === 303 && str_contains($html, 'Capsule scellée'), 'capsule scellée');
check(!str_contains($html, '<img src=x') && !str_contains($html, '<script>alert') && str_contains($html, '&lt;img src=x'), 'capsule : contenu échappé (XSS)');
$r = $visitor->submit('/capsule', '/capsule', ['problem' => '', 'innovation' => '', 'commitment' => '']);
check(str_contains($r['next']['body'] ?? '', 'complétez les champs'), 'capsule vide refusée');

/* ---------- Bâtisseurs : modération ---------- */
$unique = 'Rêve de test ' . bin2hex(random_bytes(4));
$r = $visitor->submit('/batisseurs', '/batisseurs', ['pseudonym' => 'Testeur', 'location' => 'Nouakchott', 'dream' => $unique, 'action' => 'Planter un arbre', 'consent' => 'oui', 'website' => '']);
check($r['status'] === 303 && str_contains($r['next']['body'] ?? '', 'en attente de modération'), 'contribution reçue');
check(!str_contains($r['next']['body'] ?? '', $unique), 'contribution non publiée avant modération');
$r = $visitor->submit('/batisseurs', '/batisseurs', ['pseudonym' => 'X', 'location' => 'Y', 'dream' => 'court', 'action' => 'non', 'website' => '']);
check(str_contains($r['next']['body'] ?? '', 'corrigez les champs'), 'contribution invalide refusée');

/* ---------- Administration ---------- */
$admin = $visitor->get('/administration');
$adminPassword = (string) getenv('ADMIN_TEST_PASSWORD');
if ($adminPassword !== '') {
    // Serveur de test démarré avec l'empreinte correspondante (voir README, section Tests).
    $moderator = new Client($base);
    $r = $moderator->submit('/administration', '/administration/connexion', ['password' => 'mauvais-mot-de-passe']);
    check(str_contains($r['next']['body'] ?? '', 'Mot de passe incorrect'), 'administration : mauvais mot de passe refusé');
    $r = $moderator->submit('/administration', '/administration/connexion', ['password' => $adminPassword]);
    $dashboard = $moderator->get('/administration')['body'];
    check(str_contains($dashboard, 'Se déconnecter'), 'administration : connexion réussie');
    $at = strpos($dashboard, e($unique));
    check($at !== false && preg_match('#/administration/contributions/(\d+)#', $dashboard, $m, 0, $at) === 1, 'administration : contribution en attente listée');
    $id = $m[1] ?? '0';
    check($visitor->submit('/batisseurs', "/administration/contributions/$id", ['decision' => 'approuver'])['status'] === 403, 'modération refusée à un visiteur');
    $r = $moderator->submit('/administration', "/administration/contributions/$id", ['decision' => 'approuver']);
    check(str_contains($r['next']['body'] ?? '', 'Contribution publiée'), 'administration : contribution publiée');
    check(str_contains($visitor->get('/batisseurs')['body'], e($unique)), 'contribution visible après modération');
    $moderator->submit('/administration', "/administration/contributions/$id", ['decision' => 'refuser']);
    check(!str_contains($visitor->get('/batisseurs')['body'], e($unique)), 'contribution retirée');
    $moderator->submit('/administration', '/administration/deconnexion', []);
    check(!str_contains($moderator->get('/administration')['body'], 'Se déconnecter'), 'administration : déconnexion');
} elseif ((string) Config::get('admin.password_hash', '') === '') {
    check($admin['status'] === 200 && !str_contains($admin['body'], 'type="password"'), 'administration désactivée : aucun formulaire de connexion');
    $login = $visitor->submit('/passeport', '/administration/connexion', ['password' => 'nimporte-quoi-123']);
    check(in_array($login['status'], [303, 403, 404], true) && !str_contains($login['next']['body'] ?? '', 'Connexion réussie'), 'administration désactivée : connexion impossible');
}
check(str_contains($admin['headers'], 'noindex') || str_contains($admin['body'], 'noindex'), 'administration non indexée');

/* ---------- Réinitialisation ---------- */
$r = $visitor->submit('/passeport', '/passeport/reinitialiser', []);
check($r['status'] === 303, 'réinitialisation acceptée');
check(str_contains($visitor->get('/passeport')['body'], '00<span>/20'), 'parcours effacé');

echo $failures ? 'ÉCHEC — ' . count($failures) . " contrôle(s) :\n  - " . implode("\n  - ", $failures) . "\n" : '';
echo "$passed contrôles HTTP réussis" . ($failures ? '' : ' — OK') . PHP_EOL;
exit($failures ? 1 : 0);
