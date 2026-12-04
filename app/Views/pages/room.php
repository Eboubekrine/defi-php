<?php
/** @var array $room @var int $index @var array $historic @var array $future @var array $prev @var array $next @var \Chronos\Services\Visitor $visitor */
[$lit, $total] = $visitor->roomProgress($room['slug']);
?>
<article class="room-page" style="--room:<?= e($room['accent']) ?>">
  <header class="room-hero" style="--hero:url('/assets<?= e($room['image']) ?>')">
    <div class="hero-shade"></div><div class="room-motif"></div>
    <div class="room-hero-inner page-width">
      <div class="hero-top"><span class="crumb"><a href="/musee">Hall</a> / Salle <?= pad2($index + 1) ?></span><span class="image-note"><?= e($room['imageNote']) ?></span></div>
      <div>
        <p class="room-domain"><?= e($room['domain']) ?></p>
        <h1 class="reveal-title"><?= e($room['name']) ?></h1>
        <div class="room-bottom">
          <p><?= e($room['tagline']) ?></p>
          <div>
            <span class="label">Restauration de la salle</span>
            <i aria-hidden="true"><?php foreach (array_merge($historic, $future) as $a): ?><b class="<?= $visitor->isRestored($a['id']) ? 'lit' : '' ?>"></b><?php endforeach; ?></i>
            <em><?= $lit ?>/<?= $total ?> archives</em>
          </div>
        </div>
      </div>
    </div>
  </header>
  <div class="page-width">
    <section class="curator"><p class="label">Note du conservateur</p><p><?= e($room['intro']) ?></p></section>
    <section class="archive-list">
      <header><h2>Ce que nous avons accompli</h2><span>◆ Faits historiques vérifiés</span></header>
      <ol>
        <?php foreach ($historic as $a): ?>
          <li class="scroll-reveal"><a href="/exposition/<?= e($a['id']) ?>">
            <strong><?= (int) $a['year'] ?></strong>
            <span><?= status_badge($a['status']) ?><small><?= e($a['place']) ?></small><b><?= e($a['title']) ?></b><em><?= e($a['summary']) ?></em></span>
            <i><?= $visitor->isRestored($a['id']) ? '✓ Archive restaurée' : 'Restaurer l’archive' ?></i>
          </a></li>
        <?php endforeach; ?>
      </ol>
    </section>
    <section class="future-card">
      <p class="eyebrow">◇ Futur possible · Scénario fictif</p>
      <?php foreach ($future as $a): ?>
        <div>
          <span><?= status_badge($a['status']) ?><strong><?= (int) $a['year'] ?></strong><h2><?= e($a['title']) ?></h2><p><?= e($a['summary']) ?></p>
            <a class="button primary" href="/exposition/<?= e($a['id']) ?>"><?= $visitor->isRestored($a['id']) ? '✓ Revoir l’archive' : 'Restaurer l’archive' ?></a></span>
          <div class="future-visual" aria-hidden="true"></div>
        </div>
      <?php endforeach; ?>
    </section>
    <section class="story-actions">
      <figure>
        <p class="label">Histoire humaine &nbsp; <span class="badge badge-fiction">◇ Témoignage fictif</span></p>
        <blockquote>« <?= e($room['story']['quote']) ?> »</blockquote>
        <figcaption><b><?= e($room['story']['author']) ?></b><span><?= e(str_replace(' (témoignage fictif)', '', $room['story']['role'])) ?></span></figcaption>
      </figure>
      <div><p class="eyebrow">Agir dès aujourd’hui</p><ol><?php foreach ($room['actions'] as $i => $act): ?><li><span><?= pad2($i + 1) ?></span><?= e($act) ?></li><?php endforeach; ?></ol></div>
    </section>
    <nav class="neighbor" aria-label="Salles voisines">
      <a href="/salles/<?= e($prev['slug']) ?>"><small>← Salle précédente</small><b><?= e($prev['name']) ?></b></a>
      <a href="/salles/<?= e($next['slug']) ?>"><small>Salle suivante →</small><b><?= e($next['name']) ?></b></a>
    </nav>
  </div>
</article>
