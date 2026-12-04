<?php
/** @var \Chronos\Services\Visitor $visitor @var array|null $next */
use Chronos\Repositories\MuseumRepository as Museum;

$count = $visitor->restoredCount();
$total = count(Museum::archives());
$percent = $visitor->progressPercent();
$remaining = $total - $count;
$explore = [
    ['Flux temporel', '2006 → 2046, les archives dans le temps', '/flux'],
    ['Future Lab', 'Répartissez 100 points et simulez votre 2046', '/labo'],
    ['Nouakchott 2046', 'Deux futurs possibles pour une capitale côtière', '/nouakchott-2046'],
    ['Terre 2046', 'Le globe : constats 2026 et futurs imaginés', '/terre'],
    ['Archives humaines', 'Les personnes derrière les progrès', '/archives-humaines'],
    ['Catalogue', 'Toutes les expositions, avec recherche et filtres', '/catalogue'],
];
?>
<section class="hall-hero page-width">
  <div class="hall-copy">
    <?= eyebrow('Le musée de demain · 2006 → 2046') ?>
    <h1>Le Hall des <span>mémoires</span></h1>
    <p>Les réussites de l’humanité entre 2006 et 2046 : faits vérifiés et futurs imaginés, toujours signalés. Relevez le défi de chaque archive pour rallumer le musée.</p>
    <div class="actions">
      <a class="button primary" href="<?= $next ? '/exposition/' . e($next['id']) : '/final' ?>"><?= $count ? 'Continuer la visite' : 'Commencer la visite' ?></a>
      <details class="guided-tour">
        <summary class="button secondary">◉ Lancer la visite guidée</summary>
        <div class="guided-panel" role="dialog" aria-labelledby="guided-title">
          <div class="guided-sheet">
            <p class="eyebrow">Visite guidée · 5 étapes</p>
            <h2 id="guided-title">Comprendre le musée</h2>
            <ol>
              <li><b>Le portail central</b><span>Il s’illumine au fil des restaurations et traverse cinq paliers.</span></li>
              <li><b>Les six salles</b><span>Chaque salle réunit des faits historiques et des scénarios fictifs.</span></li>
              <li><b>Fait ou fiction ?</b><span>◆ signale un fait sourcé ; ◇ un futur possible clairement fictif.</span></li>
              <li><b>Le temps et la Terre</b><span>Parcourez quarante ans d’archives, puis leur géographie.</span></li>
              <li><b>À vous de construire</b><span>Testez vos choix au Future Lab et écrivez à 2046.</span></li>
            </ol>
            <div class="actions"><a class="button secondary" href="/musee">Fermer</a><a class="button primary" href="/salles/gaia">Commencer par GAÏA</a></div>
          </div>
        </div>
      </details>
    </div>
  </div>
  <dl class="museum-status">
    <div><dt>Lumière du musée</dt><dd><?= $percent === 100 ? 'Rayonnant' : ($percent >= 50 ? 'Éveil' : 'Pénombre') ?> · <?= $percent ?> %</dd></div>
    <div><dt>État du musée</dt><dd><?= $remaining ? $remaining . ' fragments à restaurer' : 'Entièrement restauré' ?></dd></div>
  </dl>
  <div class="doors" aria-label="Les six salles">
    <div class="portal-wrap"><?= portal($percent) ?><p>Palier <?= min(5, intdiv($percent, 25) + 1) ?>/5 · <?= $percent ? 'Réactivation' : 'Pénombre' ?></p></div>
    <?php foreach (Museum::rooms() as $i => $room): [$lit, $roomTotal] = $visitor->roomProgress($room['slug']); ?>
      <a class="door door-<?= $i + 1 ?><?= $lit === $roomTotal ? ' door-complete' : '' ?>" href="/salles/<?= e($room['slug']) ?>" style="--accent:<?= e($room['accent']) ?>;--i:<?= $i ?>">
        <span class="door-art" aria-hidden="true"></span>
        <strong><?= e($room['name']) ?></strong><small><?= e($room['domain']) ?></small>
        <i aria-hidden="true"><?php for ($j = 0; $j < $roomTotal; $j++): ?><b class="<?= $j < $lit ? 'lit' : '' ?>"></b><?php endfor; ?></i>
        <em><?= $lit ?>/<?= $roomTotal ?><span class="sr-only"> archives restaurées</span></em>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<section class="page-width hall-progress">
  <div>
    <p class="label">Restauration des archives</p>
    <strong><?= $count ?><span>/<?= $total ?></span></strong> <small>fragments restaurés</small>
    <progress value="<?= $count ?>" max="<?= $total ?>"><?= $percent ?>%</progress>
  </div>
  <div>
    <p class="label">Prochaine archive</p>
    <?php if ($next): ?>
      <a href="/exposition/<?= e($next['id']) ?>"><span class="mono gold"><?= (int) $next['year'] ?></span><b><?= e($next['title']) ?></b><?= status_badge($next['status']) ?></a>
    <?php else: ?>
      <a href="/final"><b>L’épilogue complet vous attend</b></a>
    <?php endif; ?>
  </div>
</section>
<nav class="page-width explore-grid" aria-label="Explorer aussi">
  <p class="label">Explorer aussi</p>
  <div>
    <?php foreach ($explore as [$label, $desc, $href]): ?>
      <a href="<?= e($href) ?>"><b><?= e($label) ?></b><span><?= e($desc) ?></span></a>
    <?php endforeach; ?>
  </div>
</nav>
