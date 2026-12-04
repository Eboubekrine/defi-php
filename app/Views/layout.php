<?php
/** @var string $title @var string $content @var \Chronos\Services\Visitor|null $visitor @var string $currentPath */
use Chronos\Core\Session;
use Chronos\Repositories\MuseumRepository as Museum;

$visitor ??= null;
$currentPath ??= '/';
$intro ??= false;
$noindex ??= false;
$refresh ??= null;
$percent = $visitor ? $visitor->progressPercent() : 0;
$notice = session_status() === PHP_SESSION_ACTIVE ? Session::pull('notice') : null;
$quick = [['Hall', '/musee'], ['Flux temporel', '/flux'], ['Future Lab', '/labo'], ['Nouakchott 2046', '/nouakchott-2046'], ['Terre 2046', '/terre']];
$nav = [['01', 'Introduction', '/'], ['02', 'Hall du musée', '/musee'], ['03', 'Salles thématiques', '/salles/gaia'], ['04', 'Flux temporel', '/flux'], ['05', 'Expositions', '/catalogue'], ['06', 'Future Lab', '/labo'], ['07', 'Nouakchott 2046', '/nouakchott-2046'], ['08', 'Terre 2046', '/terre'], ['09', 'Archives humaines', '/archives-humaines'], ['10', 'Capsule temporelle', '/capsule'], ['11', 'Passeport', '/passeport'], ['12', 'Épilogue', '/final'], ['13', 'Catalogue', '/catalogue'], ['14', 'Bâtisseurs de demain', '/batisseurs']];
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#080D16">
<meta name="description" content="CHRONOS 2046 — Le Musée de Demain. Les réussites de l’humanité de 2006 à 2046 : faits sourcés et futurs imaginés, toujours signalés.">
<?php if ($refresh): ?><meta http-equiv="refresh" content="<?= e($refresh) ?>"><?php endif; ?>
<?php if ($noindex): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<title><?= e($title) ?> · CHRONOS 2046</title>
<link rel="icon" href="/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-icon.png">
<link rel="preload" href="/assets/fonts/36966cca54120369-s.p.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/style.css?v=3">
<link rel="stylesheet" href="/assets/css/php-edition.css?v=3">
</head>
<body class="<?= $intro ? 'intro-body' : '' ?> lumen-<?= min(5, intdiv($percent, 25) + 1) ?>">
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?php if (!$intro): ?>
<header class="site-header">
  <a class="brand" href="/musee"><?= icon_mark() ?><span>CHRONOS <b>2046</b></span></a>
  <nav class="quick-nav" aria-label="Accès rapide">
    <?php foreach ($quick as [$label, $href]): ?>
      <a href="<?= e($href) ?>"<?= str_starts_with($currentPath, $href) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="header-progress" href="/passeport" aria-label="Mémoire restaurée : <?= $percent ?> pour cent. Ouvrir le passeport"><i style="--p:<?= $percent ?>%"></i><span><?= $percent ?>%</span></a>
  <details class="menu">
    <summary class="button secondary">☰&nbsp; Explorer</summary>
    <div class="menu-panel">
      <div class="menu-head"><span>Navigation du musée</span><a class="button secondary" href="<?= e($currentPath) ?>">Fermer</a></div>
      <nav aria-label="Menu principal"><ol>
        <?php foreach ($nav as [$n, $label, $href]): ?>
          <li><a href="<?= e($href) ?>"<?= $currentPath === $href ? ' aria-current="page"' : '' ?>><small><?= $n ?></small><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ol></nav>
      <div class="menu-rooms">
        <?php foreach (Museum::rooms() as $r): ?>
          <a href="/salles/<?= e($r['slug']) ?>" style="--accent:<?= e($r['accent']) ?>"><b><?= e($r['name']) ?></b><small><?= e($r['domain']) ?></small></a>
        <?php endforeach; ?>
      </div>
    </div>
  </details>
</header>
<div class="ambient" aria-hidden="true"></div>
<?php endif; ?>
<?php if ($visitor && $visitor->isOffline()): ?>
  <p class="offline-banner" role="status">◌ Mémoire persistante momentanément hors ligne : vous pouvez visiter librement, votre progression s’affichera dès le retour du signal.</p>
<?php endif; ?>
<?php if (is_array($notice)): ?>
  <div class="notice notice-<?= e($notice['tone'] ?? 'success') ?>" role="status"><?= e($notice['text'] ?? '') ?></div>
<?php endif; ?>
<main id="contenu" tabindex="-1"><?= $content ?></main>
<?php if (!$intro): ?>
<footer class="site-footer page-width">
  <p><?= icon_mark() ?> CHRONOS 2046 · Nuit de l’Info 2026 · Défi « Re-bienvenue au PHP »</p>
  <p class="muted">PHP natif, HTML et CSS, sans aucune ligne de JavaScript. ◆ faits sourcés · ◇ scénarios fictifs, jamais des prédictions.</p>
  <nav aria-label="Pied de page"><a href="/catalogue">Catalogue</a><a href="/passeport">Mon passeport</a><a href="/batisseurs">Bâtisseurs</a><a href="/sitemap.xml">Plan du site</a></nav>
</footer>
<?php endif; ?>
</body>
</html>
