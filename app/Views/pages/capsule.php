<?php
/** @var ?array $capsule @var array $old @var array $errors */
$field = static fn (string $name): string => e($old[$name] ?? '');
$error = static fn (string $name): string => isset($errors[$name]) ? '<p class="field-error" id="err-' . $name . '">' . e($errors[$name]) . '</p>' : '';
$aria = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="err-' . $name . '"' : '';
?>
<div class="capsule page-width page-pad">
  <header class="page-intro split-intro">
    <div>
      <?= eyebrow('Salle 10 · Capsule temporelle') ?>
      <h1>Écrivez à <span>2046.</span></h1>
      <p>Confiez au futur un problème, une idée et l’action que vous choisissez aujourd’hui. Votre capsule reste privée et associée à cet appareil pendant 180 jours.</p>
    </div>
    <?= portal($capsule ? 100 : 30, 'capsule-portal' . ($capsule ? ' sealed-portal' : '')) ?>
  </header>
  <?php if ($capsule): ?>
    <section class="sealed">
      <p class="label">Capsule scellée</p>
      <h2>Message reçu par le futur</h2>
      <dl>
        <dt>Le problème que je refuse d’oublier</dt><dd><?= e($capsule['problem']) ?></dd>
        <dt>L’innovation que j’espère voir naître</dt><dd><?= e($capsule['innovation']) ?></dd>
        <dt>Mon engagement dès aujourd’hui</dt><dd><?= e($capsule['action']) ?></dd>
        <dt>Signature</dt><dd><?= e($capsule['signature']) ?></dd>
      </dl>
      <p class="mono">Scellée le <?= e(date('d.m.Y', strtotime((string) $capsule['sealedAt']) ?: time())) ?> · stockage privé persistant</p>
      <details class="danger-confirm">
        <summary class="button secondary">Écrire une nouvelle capsule</summary>
        <form method="post" action="/capsule/effacer"><?= csrf_field() ?><input type="hidden" name="_return" value="/capsule">
          <p>La capsule actuelle sera effacée, sans modifier le reste de votre progression.</p>
          <button class="button primary">Confirmer l’effacement</button>
        </form>
      </details>
    </section>
  <?php else: ?>
    <form method="post" action="/capsule" class="capsule-form" id="capsule-form" novalidate>
      <?= csrf_field() ?><input type="hidden" name="_return" value="/capsule">
      <div><label for="problem">01 · Le problème que je refuse d’oublier</label><textarea id="problem" name="problem" maxlength="500" required placeholder="En 2046, je veux que nous ayons résolu…"<?= $aria('problem') ?>><?= $field('problem') ?></textarea><?= $error('problem') ?></div>
      <div><label for="innovation">02 · L’innovation que j’espère voir naître</label><textarea id="innovation" name="innovation" maxlength="500" required placeholder="J’imagine un monde où…"<?= $aria('innovation') ?>><?= $field('innovation') ?></textarea><?= $error('innovation') ?></div>
      <div><label for="commitment">03 · Mon engagement dès aujourd’hui</label><textarea id="commitment" name="commitment" maxlength="300" required placeholder="Dès maintenant, je choisis de…"<?= $aria('commitment') ?>><?= $field('commitment') ?></textarea><?= $error('commitment') ?></div>
      <div><label for="signature">04 · Signature <small>(facultative)</small></label><input id="signature" name="signature" maxlength="40" placeholder="Votre prénom ou pseudonyme" value="<?= $field('signature') ?>"<?= $aria('signature') ?>><?= $error('signature') ?></div>
      <p class="privacy">◉ Aucun compte. Cette capsule privée reste associée à cet appareil et n’est jamais publiée automatiquement.</p>
      <button class="button primary">Sceller ma capsule</button>
    </form>
  <?php endif; ?>
</div>
