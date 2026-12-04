<?php
declare(strict_types=1);

/*
 * Tests unitaires sans dépendance (aucune base requise).
 * Usage : php tests/unit.php
 * Les moteurs PHP sont comparés aux sorties des moteurs TypeScript de référence (tests/fixtures).
 */
require dirname(__DIR__) . '/app/autoload.php';

use Chronos\Core\Config;
use Chronos\Core\Csrf;
use Chronos\Core\Database;
use Chronos\Core\Request;
use Chronos\Core\Router;
use Chronos\Repositories\MuseumRepository as Museum;
use Chronos\Services\ChallengeEngine;
use Chronos\Services\FutureEngine;
use Chronos\Services\Globe;
use Chronos\Services\NouakchottEngine;

$passed = 0;
$failures = [];
function check(bool $condition, string $label): void
{
    global $passed, $failures;
    $condition ? $passed++ : $failures[] = $label;
}

Config::set(require dirname(__DIR__) . '/config/app.php');
$fixtures = json_decode((string) file_get_contents(__DIR__ . '/fixtures/reference-engines.json'), true);

/* ---------- Contenu ---------- */
check(count(Museum::rooms()) === 6, 'six salles');
check(count(Museum::archives()) === 20, 'vingt archives');
foreach (Museum::archives() as $a) {
    check(Museum::primaryChallenge($a['id']) !== null, 'défi principal pour ' . $a['id']);
    check(Museum::room($a['room']) !== null, 'salle connue pour ' . $a['id']);
    if ($a['status'] === 'historique') {
        check(!empty($a['sources']), 'sources pour le fait historique ' . $a['id']);
    }
}

/* ---------- Future Lab : parité avec la référence ---------- */
foreach ($fixtures['lab'] as $i => $case) {
    $sim = FutureEngine::simulate($case['alloc']);
    foreach ($case['indicators'] as $ref) {
        $mine = $sim['indicators'][$ref['key']];
        check($mine['value'] === $ref['value'] && $mine['level'] === $ref['level'], "lab #$i {$ref['key']} valeur/niveau");
        check(abs($mine['penalty'] - $ref['penalty']) < 1e-9, "lab #$i {$ref['key']} pénalité");
        check($mine['tradeoff'] === str_replace("'", '’', $ref['tradeoff']), "lab #$i {$ref['key']} explication");
    }
    check(array_map(static fn ($n) => str_replace("'", '’', $n), $case['notes']) === $sim['notes'], "lab #$i notes");
    foreach ($case['missions'] as $m) {
        $mission = array_values(array_filter(Museum::lab()['missions'], static fn ($x) => $x['id'] === $m['id']))[0];
        $eval = FutureEngine::evaluateMission($mission, $case['alloc']);
        check($eval['met'] === $m['met'], "lab #$i mission {$m['id']} réussite");
        check($eval['feedback'] === str_replace("'", '’', $m['feedback']), "lab #$i mission {$m['id']} message");
    }
}
$form = FutureEngine::fromForm(['sante' => '10', 'education' => 'abc', 'energie' => '-3']);
check(count($form['errors']) === 2, 'Future Lab : entrées non entières refusées');
check(FutureEngine::fromForm(array_fill_keys(array_keys(FutureEngine::LEVERS), '20'))['errors'] !== [], 'Future Lab : budget dépassé refusé');

/* ---------- Nouakchott : parité avec la référence ---------- */
foreach ($fixtures['nouakchott'] as $i => $case) {
    $out = NouakchottEngine::simulate($case['plan']);
    foreach ($case['dimensions'] as $ref) {
        $mine = $out['dimensions'][$ref['key']];
        check($mine['value'] === $ref['value'] && $mine['level'] === $ref['level'] && $mine['capped'] === $ref['capped'], "nk #$i {$ref['key']} valeur");
        check($mine['explanation'] === str_replace("'", '’', $ref['explanation']), "nk #$i {$ref['key']} explication");
    }
    check($out['notes'] === array_map(static fn ($n) => str_replace("'", '’', $n), $case['notes']), "nk #$i notes");
    check($out['floodRisk'] === $case['floodRisk'], "nk #$i submersion");
}
check(NouakchottEngine::fromForm(['solaire' => '50'])['complete'] === false, 'Nouakchott : plan incomplet refusé');

/* ---------- Défis ---------- */
foreach ($fixtures['challenges'] as $ref) {
    $c = Museum::challenge($ref['id']);
    check($c !== null, 'défi présent ' . $ref['id']);
    $answer = ChallengeEngine::correctAnswer($c);
    check($answer == $ref['correct'], 'réponse juste identique à la référence ' . $ref['id']);
    check(ChallengeEngine::evaluate($c, $answer)['correct'] === true, 'réponse juste acceptée ' . $ref['id']);
    $empty = ChallengeEngine::evaluate($c, $c['type'] === 'timeline' ? [] : ($c['type'] === 'decision' ? ['optionId' => '', 'criterionId' => ''] : []));
    check($empty['valid'] === false && $empty['explanation'] === $ref['empty']['explanation'], 'réponse vide signalée ' . $ref['id']);
    // Réponse erronée : jamais acceptée.
    $wrong = match ($c['type']) {
        'fact-or-fiction' => array_map(static fn ($v) => $v === 'fait' ? 'fiction' : 'fait', $answer),
        'timeline' => array_reverse($answer),
        'decision' => ['optionId' => array_values(array_filter($c['options'], static fn ($o) => !$o['defensible']))[0]['id'] ?? $answer['optionId'], 'criterionId' => $answer['criterionId']],
        default => array_combine(array_keys($answer), array_reverse(array_values($answer))),
    };
    if ($wrong != $answer) {
        check(ChallengeEngine::evaluate($c, $wrong)['correct'] === false, 'réponse erronée refusée ' . $ref['id']);
    }
    // Aller-retour formulaire HTML -> réponse.
    if ($c['type'] === 'timeline') {
        $positions = [];
        foreach ($answer as $k => $id) {
            $positions[$id] = (string) ($k + 1);
        }
        check(ChallengeEngine::answerFromForm($c, ['position' => $positions]) === $answer, 'formulaire chronologie ' . $ref['id']);
        $dup = $positions;
        $dup[array_key_first($dup)] = '2';
        check(ChallengeEngine::answerFromForm($c, ['position' => $dup]) === null, 'rang dupliqué refusé ' . $ref['id']);
    }
}
$c = Museum::challenges()[0];
check(ChallengeEngine::evaluate($c, ['injected' => 'x'])['valid'] === false, 'clé inconnue refusée');
check(ChallengeEngine::evaluate(['type' => 'inconnu'], [])['valid'] === false, 'type inconnu sans exception');

/* ---------- DATABASE_URL ---------- */
$p = Database::parseUrl('postgresql://u%40ser:p%3Aa%40ss@host.example.net/db?sslmode=require&channel_binding=require');
check($p['user'] === 'u@ser' && $p['password'] === 'p:a@ss', 'identifiants décodés');
check(str_contains($p['dsn'], 'host=host.example.net') && str_contains($p['dsn'], 'sslmode=require') && str_contains($p['dsn'], 'channel_binding=require'), 'DSN Neon/Alwaysdata');
check(str_contains(Database::parseUrl('postgres://u:p@remote.example/db')['dsn'], 'sslmode=require'), 'TLS par défaut pour un hôte distant');
check(str_contains(Database::parseUrl('postgres://u:p@db/db')['dsn'], 'sslmode=disable'), 'pas de TLS en local');
check(str_contains(Database::parseUrl("postgres://u:p@h/db?options=endpoint%3Dep-1")['dsn'], "options='endpoint=ep-1'"), 'valeur DSN protégée');
check(!str_contains(Database::parseUrl('postgres://u:p@h/db?password=x;host=evil')['dsn'], 'evil'), 'paramètre non autorisé ignoré');
foreach (['mysql://u:p@h/db', 'postgresql:///db', 'postgresql://u:p@h'] as $bad) {
    try {
        Database::parseUrl($bad);
        check(false, 'URL invalide refusée : ' . $bad);
    } catch (InvalidArgumentException) {
        check(true, 'URL invalide refusée');
    }
}
check(Database::isTransient(new PDOException('SQLSTATE[08006] could not connect to server')), 'erreur transitoire reconnue');

/* ---------- Routeur ---------- */
$router = new Router();
(require dirname(__DIR__) . '/config/routes.php')($router);
check($router->match('GET', '/exposition/crispr')['params'] === ['id' => 'crispr'], 'paramètre de route');
check($router->match('GET', '/exposition/CRISPR')['status'] === 404, 'paramètre hors motif refusé');
check($router->match('GET', '/exposition/../config')['status'] === 404, 'traversée refusée');
check($router->match('DELETE', '/labo')['status'] === 405, 'méthode refusée');
check($router->match('HEAD', '/musee')['status'] === 200, 'HEAD accepté');

/* ---------- Sécurité ---------- */
check(e('<script>"\'&') === '&lt;script&gt;&quot;&apos;&amp;', 'échappement HTML');
check(safe_path('//evil.example') === '/' && safe_path("/a\r\nLocation: x") === '/' && safe_path('/labo#x') === '/labo#x', 'redirection locale uniquement');
$req = static fn (array $server): Request => new Request('POST', '/', [], [], [], $server + ['HTTP_HOST' => 'chronos.example']);
check(Csrf::sameOrigin($req(['HTTP_ORIGIN' => 'https://chronos.example'])), 'origine identique acceptée');
check(!Csrf::sameOrigin($req(['HTTP_ORIGIN' => 'https://evil.example'])), 'origine étrangère refusée');
check(!Csrf::sameOrigin($req(['HTTP_ORIGIN' => 'null'])), 'origine null refusée');
check(Csrf::sameOrigin($req([])), 'absence d’origine tolérée (jeton requis)');

Config::set(['trust_proxy' => true] + require dirname(__DIR__) . '/config/app.php');
check($req(['HTTP_X_FORWARDED_FOR' => '6.6.6.6, 203.0.113.9', 'REMOTE_ADDR' => '10.0.0.1'])->ip() === '203.0.113.9', 'IP : entrée forgée par le client ignorée');
Config::set(['trust_proxy' => false] + require dirname(__DIR__) . '/config/app.php');
check($req(['HTTP_X_FORWARDED_FOR' => '6.6.6.6', 'REMOTE_ADDR' => '10.0.0.1'])->ip() === '10.0.0.1', 'IP : en-tête ignoré sans proxy de confiance');

/* ---------- Globe ---------- */
[$x, $y, $v] = Globe::project(-10.5, 20, -10.5, 20);
check(abs($x) < 1e-9 && abs($y) < 1e-9 && $v, 'centre de projection');
check(Globe::project(169.5, -20, -10.5, 20)[2] === false, 'antipode caché');
check(str_contains(Globe::svg([10.5, -20], [], 'Test'), '<svg'), 'globe SVG');

/* ---------- Aucun JavaScript livré ---------- */
$files = array_merge(glob(dirname(__DIR__) . '/app/Views/*.php'), glob(dirname(__DIR__) . '/app/Views/*/*.php'), glob(dirname(__DIR__) . '/public/assets/css/*.css'));
foreach ($files as $file) {
    $src = (string) file_get_contents($file);
    check(!preg_match('/<script|\son[a-z]+\s*=|javascript:/i', $src), 'aucun script dans ' . basename($file));
}
check(glob(dirname(__DIR__) . '/public/**/*.js') === [] && glob(dirname(__DIR__) . '/public/*.js') === [], 'aucun fichier .js public');

echo $failures ? 'ÉCHEC — ' . count($failures) . " contrôle(s) :\n  - " . implode("\n  - ", array_slice($failures, 0, 30)) . "\n" : '';
echo "$passed contrôles réussis" . ($failures ? '' : ' — OK') . PHP_EOL;
exit($failures ? 1 : 0);
