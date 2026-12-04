<?php
/** @var string $q @var string $status @var string $room @var string $sort @var array $shown @var \Chronos\Services\Visitor $visitor */
use Chronos\Repositories\MuseumRepository as Museum;

$total = count(Museum::archives());
$count = count($shown);
?>
<div class="catalogue page-width page-pad">
  <header class="page-intro">
    <?= eyebrow('Registre du musée') ?>
    <h1>Catalogue des <span>expositions</span></h1>
    <p><?= $total ?> expositions réparties dans <?= count(Museum::rooms()) ?> salles : faits historiques établis jusqu’en 2026 et scénarios fictifs imaginés au-delà.</p>
  </header>
  <form method="get" action="/catalogue" class="catalogue-filters" role="search">
    <label>Rechercher<input type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Titre, lieu ou résumé"></label>
    <label>Trier par<select name="sort">
      <?php foreach (['annee' => 'Année', 'salle' => 'Salle', 'statut' => 'Statut'] as $v => $l): ?><option value="<?= $v ?>"<?= $sort === $v ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select></label>
    <label>Statut<select name="status">
      <?php foreach (['tous' => 'Tous', 'historique' => 'Faits historiques', 'fiction' => 'Scénarios fictifs'] as $v => $l): ?><option value="<?= $v ?>"<?= $status === $v ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select></label>
    <label>Salle<select name="room">
      <option value="toutes">Toutes</option>
      <?php foreach (Museum::rooms() as $r): ?><option value="<?= e($r['slug']) ?>"<?= $room === $r['slug'] ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
    </select></label>
    <button class="button primary">Appliquer</button>
    <a class="button secondary" href="/catalogue">Réinitialiser</a>
  </form>
  <div class="catalogue-toolbar"><span class="label" role="status"><?= $count ?> exposition<?= $count > 1 ? 's' : '' ?> affichée<?= $count > 1 ? 's' : '' ?> sur <?= $total ?></span></div>
  <?php if (!$shown): ?>
    <section class="empty-state"><h2>Aucune exposition ne correspond.</h2><p>Essayez un autre mot ou retirez un filtre.</p></section>
  <?php else: ?>
    <section class="catalogue-grid">
      <?php foreach ($shown as $i => $a): ?>
        <a href="/exposition/<?= e($a['id']) ?>" class="scroll-reveal" style="--accent:<?= e(Museum::roomAccent($a['room'])) ?>;--i:<?= $i ?>">
          <span class="catalogue-year"><?= (int) $a['year'] ?></span><?= status_badge($a['status']) ?>
          <small><?= e(mb_strtoupper($a['room'])) ?> · <?= e($a['place']) ?></small>
          <h2><?= e($a['title']) ?></h2><p><?= e($a['summary']) ?></p>
          <b><?= $visitor->isRestored($a['id']) ? '✓ Restaurée' : 'Explorer l’archive' ?></b>
        </a>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</div>
