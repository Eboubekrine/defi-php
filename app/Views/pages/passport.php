<?php
/** @var array $missions @var array $labMissions @var array $bonus @var \Chronos\Services\Visitor $visitor */
use Chronos\Repositories\MuseumRepository as Museum;

$count = $visitor->restoredCount();
$total = count(Museum::archives());
$visited = $visitor->visitedRooms();
$percent = $visitor->progressPercent();
?>
<div class="passport page-width page-pad">
  <header class="passport-head">
    <div>
      <?= eyebrow('Document de voyage temporel') ?>
      <h1>Passeport<br><span>CHRONOS</span></h1>
      <p class="mono">VISITEUR ANONYME · ORIGINE 2026 · DESTINATION 2046</p>
    </div>
    <?= portal($percent, 'passport-portal') ?>
  </header>
  <section class="passport-progress">
    <div><strong><?= pad2($count) ?><span>/<?= $total ?></span></strong><p>Fragments de mémoire restaurés</p><progress value="<?= $count ?>" max="<?= $total ?>"><?= $percent ?>%</progress></div>
    <div><strong><?= $percent ?>%</strong><p>Restauration globale · <?= count($visited) ?>/<?= count(Museum::rooms()) ?> salles visitées · <?= $visitor->solvedBonusCount() ?>/<?= count($bonus) ?> défis bonus</p></div>
  </section>
  <section class="stamp-grid" aria-label="Tampons des salles">
    <?php foreach (Museum::rooms() as $i => $room): [$lit, $rt] = $visitor->roomProgress($room['slug']); $seen = in_array($room['slug'], $visited, true); ?>
      <a href="/salles/<?= e($room['slug']) ?>" style="--accent:<?= e($room['accent']) ?>;--i:<?= $i ?>">
        <div class="stamp <?= $seen ? 'complete' : '' ?>"><?= icon_mark() ?><strong><?= e($room['name']) ?></strong><span><?= $seen ? 'Visitée' : 'À visiter' ?> · <?= $lit ?>/<?= $rt ?></span></div>
        <p><?= e($room['domain']) ?></p>
      </a>
    <?php endforeach; ?>
  </section>
  <section class="passport-missions">
    <h2>Missions</h2>
    <div>
      <?php foreach ($missions as [$id, $label, $href]): $done = $visitor->hasMission($id); ?>
        <a href="<?= e($href) ?>" class="<?= $done ? 'done' : '' ?>"><span aria-hidden="true"><?= $done ? '◆' : '◇' ?></span><b><?= e($label) ?></b><small><?= $done ? 'Accomplie' : 'À accomplir' ?></small></a>
      <?php endforeach; ?>
      <?php foreach ($labMissions as $m): $done = $visitor->hasMission('lab_' . $m['id']); ?>
        <a href="/labo#mission-<?= e($m['id']) ?>" class="<?= $done ? 'done' : '' ?>"><span aria-hidden="true"><?= $done ? '◆' : '◇' ?></span><b>Lab · <?= e($m['title']) ?></b><small><?= $done ? 'Accomplie' : 'À accomplir' ?></small></a>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="passport-archives">
    <h2>Fragments collectés</h2>
    <div>
      <?php foreach (Museum::archives() as $a): $done = $visitor->isRestored($a['id']); ?>
        <a href="/exposition/<?= e($a['id']) ?>" class="<?= $done ? 'done' : '' ?>"><span aria-hidden="true"><?= $done ? '◆' : '◇' ?></span><small><?= (int) $a['year'] ?> · <?= e(mb_strtoupper($a['room'])) ?></small><b><?= e($a['title']) ?></b><span class="sr-only"><?= $done ? ' (restaurée)' : ' (à restaurer)' ?></span></a>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="privacy-box">
    <h2>Vos données</h2>
    <p>Aucun compte, aucun traceur. Votre progression est liée à un jeton aléatoire stocké dans un cookie de cet appareil ; seule son empreinte est enregistrée, et tout est supprimé 180 jours après votre dernière visite.</p>
    <details class="danger-confirm reset-form">
      <summary class="button secondary">Effacer mon parcours</summary>
      <form method="post" action="/passeport/reinitialiser"><?= csrf_field() ?><input type="hidden" name="_return" value="/passeport">
        <p>Archives, salles, missions, laboratoire, défis et capsule seront définitivement supprimés de la base.</p>
        <button class="button primary">Tout effacer</button>
      </form>
    </details>
  </section>
</div>
