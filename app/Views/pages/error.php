<?php /** @var int $status @var string $message @var string $title */ ?>
<div class="not-found page-width status-<?= (int) $status ?>">
  <div><?= portal(0, 'broken-portal') ?></div>
  <div>
    <?= eyebrow('Anomalie temporelle · ' . $status) ?>
    <?php if ($status === 404): ?><h1>Cette archive<br><span>n’existe pas.</span></h1><?php else: ?><h1 class="glitch" data-text="<?= e($title) ?>"><?= e($title) ?></h1><?php endif; ?>
    <p><?= e($message) ?></p>
    <div class="actions"><a class="button primary" href="/musee">Retourner au hall</a><a class="button secondary" href="/catalogue">Ouvrir le catalogue</a></div>
  </div>
</div>
