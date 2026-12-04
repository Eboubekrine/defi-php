<?php /** @var string $retry */ ?>
<div class="not-found page-width">
  <div><?= portal(0, 'broken-portal waking-portal') ?></div>
  <div>
    <?= eyebrow('Signal 503 · mémoire persistante') ?>
    <h1>Le musée<br><span>reprend son souffle.</span></h1>
    <p>La mémoire persistante ne répond pas pour l’instant. Votre action n’a pas été enregistrée. Cette page se recharge automatiquement dans quelques secondes.</p>
    <div class="actions"><a class="button primary" href="<?= e($retry) ?>">Réessayer maintenant</a><a class="button secondary" href="/musee">Retourner au hall</a></div>
  </div>
</div>
