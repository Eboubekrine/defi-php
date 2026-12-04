<?php
/**
 * @var array $regions @var array $region @var string $era @var array $eras @var string $globe @var array $groups
 * @var string $roomFilter @var int $maxYear @var int $filteredCount @var array $regionArchives
 */
use Chronos\Repositories\MuseumRepository as Museum;

$url = static fn (array $params): string => '/terre?' . http_build_query($params);
$state = ['region' => $region['id'], 'epoque' => $era, 'salle' => $roomFilter, 'annee' => (string) $maxYear];
$constats = $era === '2046' ? $region['future'] : $region['now'];
?>
<div class="earth page-width page-pad era-<?= e($era) ?>">
  <header class="page-intro split-intro">
    <div>
      <?= eyebrow('Observatoire · Terre 2046') ?>
      <h1>Une planète,<br><span>plusieurs futurs.</span></h1>
      <p>Explorez les constats vérifiés de 2026 et des scénarios fictifs pour 2046. Le globe est calculé en PHP et doublé d’une liste accessible.</p>
    </div>
    <div class="earth-stat"><strong><?= pad2(count($regions)) ?></strong><span>régions observées</span><strong><?= count(Museum::archives()) ?></strong><span>archives reliées</span></div>
  </header>

  <section class="globe-section" id="globe">
    <div class="globe-stage">
      <?= $globe ?>
      <p class="globe-legend"><span class="mk-history">● Fait historique</span><span class="mk-fiction">● Scénario fictif</span></p>
    </div>
    <div class="region-panel">
      <nav class="era-switch" aria-label="Époque">
        <?php foreach ($eras as $key => $info): ?>
          <a href="<?= e($url(['epoque' => (string) $key] + $state) . '#globe') ?>"<?= (string) $key === $era ? ' aria-current="true"' : '' ?>><b><?= e($info['title']) ?></b><small><?= e($info['detail']) ?></small></a>
        <?php endforeach; ?>
      </nav>
      <nav class="region-tabs" aria-label="Choisir une région">
        <?php foreach ($regions as $r): ?>
          <a href="<?= e($url(['region' => $r['id']] + $state) . '#globe') ?>"<?= $r['id'] === $region['id'] ? ' aria-current="true"' : '' ?>><?= e($r['label']) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="lens" aria-live="polite">
        <h2><?= e($region['label']) ?> · <span><?= $era === '2046' ? '2046, futur imaginé' : '2026, monde réel' ?></span></h2>
        <ul class="constats">
          <?php foreach ($constats as $c): ?>
            <li class="constat-<?= e($c['kind']) ?>">
              <?= $c['kind'] === 'fait' ? '<span class="badge badge-history">◆ Fait sourcé</span>' : '<span class="badge badge-fiction">◇ Scénario fictif</span>' ?>
              <p><?= e($c['text']) ?></p>
              <?php if (!empty($c['sources'])): ?><ul class="sources"><?php foreach ($c['sources'] as $s): ?><li><a href="<?= e($s['url']) ?>" rel="noopener noreferrer" target="_blank"><?= e($s['label']) ?> ↗</a></li><?php endforeach; ?></ul><?php endif; ?>
              <?php if (!empty($c['archiveIds'])): ?><p class="small">Voir : <?php foreach ($c['archiveIds'] as $i => $aid): $a = Museum::archive($aid); if ($a): ?><?= $i ? ', ' : '' ?><a href="/exposition/<?= e($aid) ?>"><?= e($a['title']) ?></a><?php endif; endforeach; ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php if ($regionArchives): ?>
          <p class="label">Archives de cette région</p>
          <ul class="region-archives"><?php foreach ($regionArchives as $a): ?><li><a href="/exposition/<?= e($a['id']) ?>"><span><?= (int) $a['year'] ?></span> <?= e($a['title']) ?></a> <?= status_badge($a['status']) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="earth-list" aria-labelledby="earth-list-title">
    <h2 id="earth-list-title">Explorer sans le globe</h2>
    <p>Chaque archive reste accessible dans cette liste, au clavier et aux lecteurs d’écran. Les filtres mettent aussi à jour le globe.</p>
    <form method="get" action="/terre#globe" class="catalogue-filters">
      <input type="hidden" name="region" value="<?= e($region['id']) ?>"><input type="hidden" name="epoque" value="<?= e($era) ?>">
      <label>Salle<select name="salle"><option value="toutes">Toutes</option><?php foreach (Museum::rooms() as $r): ?><option value="<?= e($r['slug']) ?>"<?= $roomFilter === $r['slug'] ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></label>
      <label>Jusqu’à<select name="annee"><option value="2046"<?= $maxYear === 2046 ? ' selected' : '' ?>>2046 (faits et fictions)</option><option value="2026"<?= $maxYear === 2026 ? ' selected' : '' ?>>2026 (faits seulement)</option></select></label>
      <button class="button primary">Filtrer</button>
    </form>
    <p class="label" role="status"><?= $filteredCount ?> archive<?= $filteredCount > 1 ? 's' : '' ?> affichée<?= $filteredCount > 1 ? 's' : '' ?></p>
    <div class="continent-groups">
      <?php foreach ($groups as $continent => $items): ?>
        <section><h3><?= e($continent) ?> <small>(<?= count($items) ?>)</small></h3>
          <?php if (!$items): ?><p class="muted small">Aucune archive.</p><?php else: ?>
            <ul><?php foreach ($items as $a): ?><li><a href="/exposition/<?= e($a['id']) ?>"><span><?= (int) $a['year'] ?></span> <?= e($a['title']) ?></a> <small><?= e($a['place']) ?></small></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>
  </section>
</div>
