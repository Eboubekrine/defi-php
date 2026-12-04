<?php
/** @var array $contributions @var int $pending @var array $old @var array $errors */
$field = static fn (string $name): string => e($old[$name] ?? '');
$error = static fn (string $name): string => isset($errors[$name]) ? '<p class="field-error" id="berr-' . $name . '">' . e($errors[$name]) . '</p>' : '';
$aria = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="berr-' . $name . '"' : '';
?>
<div class="builders page-width page-pad">
  <header class="page-intro">
    <?= eyebrow('Agora · Contributions du présent') ?>
    <h1>Les bâtisseurs<br><span>de demain</span></h1>
    <p>Des engagements pour 2046. Les exemples éditoriaux sont fictifs et signalés ; chaque contribution de visiteur est lue par une modératrice ou un modérateur avant publication.</p>
  </header>
  <section class="builder-note">⚠ Exemples éditoriaux fictifs signalés · aucune contribution publiée sans modération.</section>
  <section class="builder-grid">
    <?php foreach ($contributions as $i => $item): ?>
      <article class="scroll-reveal" style="--i:<?= $i ?>">
        <?= $item['status'] === 'seeded' ? '<span class="badge badge-fiction">◇ Capsule fictive</span>' : '<span class="badge badge-history">◆ Contribution modérée</span>' ?>
        <h2><?= e($item['pseudonym']) ?> · <?= e($item['location']) ?></h2>
        <blockquote>« <?= e($item['dream']) ?> »</blockquote>
        <p><b>Dès aujourd’hui</b><br><?= e($item['action']) ?></p>
      </article>
    <?php endforeach; ?>
    <?php if (!$contributions): ?><p class="muted">Les contributions s’afficheront ici dès que la mémoire persistante sera disponible.</p><?php endif; ?>
  </section>

  <section class="builder-form" id="contribuer" aria-labelledby="contribuer-title">
    <h2 id="contribuer-title">Ajouter mon engagement</h2>
    <?php if ($pending > 0): ?><p class="notice-inline" role="status">◌ <?= $pending ?> engagement<?= $pending > 1 ? 's' : '' ?> en attente de modération.</p><?php endif; ?>
    <form method="post" action="/batisseurs" class="capsule-form" novalidate>
      <?= csrf_field() ?><input type="hidden" name="_return" value="/batisseurs">
      <div class="hp" aria-hidden="true"><label for="website">Ne pas remplir</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <div><label for="pseudonym">Prénom ou pseudonyme</label><input id="pseudonym" name="pseudonym" maxlength="40" required value="<?= $field('pseudonym') ?>"<?= $aria('pseudonym') ?>><?= $error('pseudonym') ?></div>
      <div><label for="location">Ville ou région</label><input id="location" name="location" maxlength="60" required value="<?= $field('location') ?>"<?= $aria('location') ?>><?= $error('location') ?></div>
      <div><label for="dream">Mon rêve pour 2046</label><textarea id="dream" name="dream" minlength="10" maxlength="400" required placeholder="Je veux…"<?= $aria('dream') ?>><?= $field('dream') ?></textarea><?= $error('dream') ?></div>
      <div><label for="action">Ce que je fais dès aujourd’hui</label><textarea id="action" name="action" minlength="5" maxlength="240" required<?= $aria('action') ?>><?= $field('action') ?></textarea><?= $error('action') ?></div>
      <div><label class="check"><input type="checkbox" name="consent" value="oui" required<?= $aria('consent') ?>> J’accepte que ce texte soit publié après modération, sans autre donnée personnelle.</label><?= $error('consent') ?></div>
      <p class="privacy">◉ N’indiquez ni nom complet, ni adresse, ni contact. Les textes sont vérifiés avant toute publication.</p>
      <button class="button primary">Envoyer à la modération</button>
    </form>
    <p><a class="button secondary" href="/capsule">Ou écrire une capsule privée</a></p>
  </section>
</div>
