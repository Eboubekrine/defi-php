<?php
/** @var array $archive @var array $room @var int $index @var array $nextArchive @var ?array $primary @var array $bonus @var ?array $attempt @var bool $justRestored @var \Chronos\Services\Visitor $visitor */
use Chronos\Core\View;
use Chronos\Repositories\MuseumRepository as Museum;

$fiction = $archive['status'] === 'fiction';
$restored = $visitor->isRestored($archive['id']);
[$lit, $total] = $visitor->roomProgress($room['slug']);
$tone = $fiction ? '#50C99A' : '#E9C77B';
?>
<article class="exhibit<?= $justRestored ? ' just-restored' : '' ?>" style="--room:<?= e($room['accent']) ?>;--tone:<?= $tone ?>">
  <header class="exhibit-hero" style="--hero:url('/assets<?= e($room['image']) ?>')">
    <div class="hero-shade"></div><div class="room-motif"></div>
    <div class="page-width exhibit-hero-inner">
      <div class="hero-top"><span class="crumb"><a href="/musee">Hall</a> / <a href="/salles/<?= e($room['slug']) ?>"><?= e($room['name']) ?></a> / Archive <?= pad2($index + 1) ?></span><span class="image-note"><?= e($room['imageNote']) ?></span></div>
      <div>
        <?= status_badge($archive['status']) ?>
        <span class="id-label">ID CHR-<?= (int) $archive['year'] ?>-<?= str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT) ?> · <?= e($archive['place']) ?></span>
        <p class="exhibit-year<?= $restored ? '' : ' damaged' ?>" data-text="<?= (int) $archive['year'] ?>"><?= (int) $archive['year'] ?></p>
        <h1><?= e($archive['title']) ?></h1>
        <p class="summary"><?= e($archive['summary']) ?></p>
        <?php if (!$restored && $primary): ?><a class="button primary" href="#defi-<?= e($primary['id']) ?>">Relever le défi</a><?php endif; ?>
        <?php if ($fiction): ?><p class="fiction-note">Ce récit est un scénario prospectif imaginé par le musée. Il ne décrit pas un événement réel et ne constitue pas une prédiction.</p><?php endif; ?>
      </div>
    </div>
  </header>
  <div class="page-width">
    <section class="problem-discovery">
      <div><p class="label">01 · Le problème</p><p><?= e($archive['problem']) ?></p></div>
      <div><p class="label tone">02 · <?= $fiction ? 'L’innovation imaginée' : 'La découverte' ?></p><p><?= e($archive['discovery']) ?></p></div>
    </section>
    <section class="mechanism"><p class="label">03 · Le mécanisme</p><ol>
      <?php foreach ($archive['mechanism'] as $i => $step): ?><li class="scroll-reveal"><strong><?= pad2($i + 1) ?></strong><p><?= e($step) ?></p></li><?php endforeach; ?>
    </ol></section>
    <section class="contributors">
      <div><p class="label">04 · Les contributeurs</p><p><?= e($archive['contributors']) ?></p></div>
      <div><p class="label">05 · Impact sur l’humanité</p><p><?= e($archive['impact']) ?></p></div>
    </section>

    <section class="restore<?= $restored ? ' is-restored' : '' ?>" aria-labelledby="restore-heading">
      <?php if ($justRestored): ?><div class="restore-burst" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><?php endif; ?>
      <p class="label"><?= $restored ? 'Archive restaurée' : 'Restaurer la mémoire' ?></p>
      <h2 id="restore-heading"><?php if ($restored): ?>Mémoire reconnectée. <?= $visitor->restoredCount() ?>/<?= count(Museum::archives()) ?> fragments restaurés.<?php else: ?>Ce fragment est endommagé.<br>Relève le défi pour le restaurer.<?php endif; ?></h2>
      <p class="label">Salle <?= e($room['name']) ?> · <?= $lit ?>/<?= $total ?> archives restaurées</p>
      <?php if ($primary): ?>
        <?= View::render('partials/challenge', ['challenge' => $primary, 'archive' => $archive, 'room' => $room, 'attempt' => ($attempt['id'] ?? null) === $primary['id'] ? $attempt : null, 'solved' => $restored, 'bonus' => false]) ?>
      <?php endif; ?>
      <?php if ($restored): ?>
        <div class="actions"><a class="button primary" href="/exposition/<?= e($nextArchive['id']) ?>">Archive suivante : <?= e($nextArchive['title']) ?></a><a class="button secondary" href="/passeport">Voir mon passeport</a></div>
      <?php endif; ?>
    </section>

    <?php if ($bonus): ?>
      <section class="bonus-challenges" aria-labelledby="bonus-heading">
        <p class="eyebrow">Pour aller plus loin</p>
        <h2 id="bonus-heading">Défi<?= count($bonus) > 1 ? 's' : '' ?> bonus</h2>
        <?php if (!$restored): ?><p class="muted">Restaurez d’abord l’archive : les défis bonus se débloquent ensuite.</p><?php else: ?>
          <?php foreach ($bonus as $challenge): ?>
            <?= View::render('partials/challenge', ['challenge' => $challenge, 'archive' => $archive, 'room' => $room, 'attempt' => ($attempt['id'] ?? null) === $challenge['id'] ? $attempt : null, 'solved' => $visitor->hasMission('defi:' . $challenge['id']), 'bonus' => true]) ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="exhibit-foot">
      <div><p class="label">06 · Archives liées</p><ul><?php foreach ($archive['related'] as $relatedId): $related = Museum::archive($relatedId); if ($related): ?><li><a href="/exposition/<?= e($relatedId) ?>"><span><?= (int) $related['year'] ?></span><?= e($related['title']) ?></a></li><?php endif; endforeach; ?></ul></div>
      <div><p class="label">07 · Agir aujourd’hui</p><ul><?php foreach (array_merge($archive['actions'], [$room['actions'][0]]) as $action): ?><li>• <?= e($action) ?></li><?php endforeach; ?></ul></div>
      <div><p class="label">08 · Sources</p>
        <?php if (!empty($archive['sources'])): ?><ul><?php foreach ($archive['sources'] as $source): ?><li><a href="<?= e($source['url']) ?>" rel="noopener noreferrer" target="_blank"><?= e($source['label']) ?> ↗<span class="sr-only"> (nouvel onglet)</span></a></li><?php endforeach; ?></ul>
        <?php else: ?><p class="muted">Scénario fictif : cet événement n’a pas eu lieu. Il s’inspire de tendances et recherches réelles.</p><?php endif; ?>
      </div>
    </section>
  </div>
</article>
