<?php
/** @var array $items @var string $room @var string $nature */
use Chronos\Repositories\MuseumRepository as Museum;

$link = static fn (string $r, string $n): string => '/flux?' . http_build_query(array_filter(['salle' => $r !== 'toutes' ? $r : null, 'nature' => $n !== 'tout' ? $n : null])) . '#river';
$past = array_values(array_filter($items, static fn (array $a): bool => $a['status'] === 'historique'));
$future = array_values(array_filter($items, static fn (array $a): bool => $a['status'] === 'fiction'));
$n = 0;
?>
<div class="timeline-page">
  <header class="page-width page-intro">
    <?= eyebrow('Salle 04 · Flux temporel') ?>
    <h1>La rivière du <span>temps</span></h1>
    <p>40 années, de 2006 à 2046, <?= count(Museum::archives()) ?> archives : faits vérifiés jusqu’en 2026, futurs imaginés ensuite.</p>
    <div class="timeline-legend"><span class="gold">━━ ◆ Fait historique</span><span class="hope">┄┄ ◇ Scénario fictif</span></div>
    <nav class="filter-bar" aria-label="Filtrer le flux">
      <div><small>Salle</small>
        <a href="<?= e($link('toutes', $nature)) ?>"<?= $room === 'toutes' ? ' aria-current="true"' : '' ?>>Toutes</a>
        <?php foreach (Museum::rooms() as $r): ?><a href="<?= e($link($r['slug'], $nature)) ?>" style="--accent:<?= e($r['accent']) ?>"<?= $room === $r['slug'] ? ' aria-current="true"' : '' ?>>● <?= e($r['name']) ?></a><?php endforeach; ?>
      </div>
      <div><small>Nature</small>
        <a href="<?= e($link($room, 'tout')) ?>"<?= $nature === 'tout' ? ' aria-current="true"' : '' ?>>Tout</a>
        <a href="<?= e($link($room, 'historique')) ?>"<?= $nature === 'historique' ? ' aria-current="true"' : '' ?>>◆ Faits historiques</a>
        <a href="<?= e($link($room, 'fiction')) ?>"<?= $nature === 'fiction' ? ' aria-current="true"' : '' ?>>◇ Fiction</a>
      </div>
    </nav>
    <p class="label" role="status"><?= count($items) ?> archive<?= count($items) > 1 ? 's' : '' ?> affichée<?= count($items) > 1 ? 's' : '' ?></p>
  </header>
  <section class="river page-width" id="river">
    <?php if (!$items): ?><p class="empty-state">Aucune archive ne correspond à ce filtre. <a href="/flux">Tout afficher</a></p><?php endif; ?>
    <?php if ($past): ?><h2 id="past">◆ 2006 – 2026 · Faits vérifiés</h2><?php endif; ?>
    <div class="river-line" aria-hidden="true"></div>
    <?php foreach ($past as $a): ?>
      <article class="river-item scroll-reveal <?= $n++ % 2 ? 'right' : 'left' ?>">
        <span class="river-year"><?= (int) $a['year'] ?></span>
        <a href="/exposition/<?= e($a['id']) ?>"><small style="color:<?= e(Museum::roomAccent($a['room'])) ?>"><?= e(mb_strtoupper($a['room'])) ?> · <?= (int) $a['year'] ?></small><?= status_badge($a['status']) ?><h3><?= e($a['title']) ?></h3><p><?= e($a['summary']) ?></p><b>Aperçu →</b></a>
      </article>
    <?php endforeach; ?>
    <div class="present"><b>2026 · VOUS ÊTES ICI</b><span>Frontière du présent — au-delà, scénarios fictifs, jamais des prédictions.</span></div>
    <?php if ($future): ?><h2 id="future">◇ 2027 – 2046 · Scénarios fictifs</h2><?php endif; ?>
    <?php foreach ($future as $a): ?>
      <article class="river-item future scroll-reveal <?= $n++ % 2 ? 'right' : 'left' ?>">
        <span class="river-year"><?= (int) $a['year'] ?></span>
        <a href="/exposition/<?= e($a['id']) ?>"><small style="color:<?= e(Museum::roomAccent($a['room'])) ?>"><?= e(mb_strtoupper($a['room'])) ?> · <?= (int) $a['year'] ?></small><?= status_badge($a['status']) ?><h3><?= e($a['title']) ?></h3><p><?= e($a['summary']) ?></p><b>Aperçu →</b></a>
      </article>
    <?php endforeach; ?>
  </section>
</div>
