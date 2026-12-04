<?php
/** @var bool $enabled @var bool $authenticated @var array $stats @var array $top @var array $pending @var array $approved */
$labels = ['visitors' => 'Visiteurs actifs', 'restorations' => 'Archives restaurées', 'challenges_tried' => 'Défis tentés', 'attempts' => 'Essais', 'simulations' => 'Simulations', 'capsules' => 'Capsules privées', 'pending' => 'En attente', 'approved' => 'Publiées'];
?>
<div class="admin page-width page-pad">
  <header class="page-intro"><?= eyebrow('Conservation · accès restreint') ?><h1>Administration</h1></header>
  <?php if (!$enabled): ?>
    <p>L’administration est désactivée : aucune empreinte de mot de passe n’est configurée (<code>ADMIN_PASSWORD_HASH</code>).</p>
  <?php elseif (!$authenticated): ?>
    <form method="post" action="/administration/connexion" class="capsule-form admin-login">
      <?= csrf_field() ?>
      <div><label for="password">Mot de passe</label><input id="password" type="password" name="password" required autocomplete="current-password" maxlength="200"></div>
      <button class="button primary">Se connecter</button>
      <p class="muted small">Tentatives limitées ; session expirée après 30 minutes d’inactivité.</p>
    </form>
  <?php else: ?>
    <form method="post" action="/administration/deconnexion" class="admin-logout"><?= csrf_field() ?><button class="button secondary">Se déconnecter</button></form>
    <section class="admin-stats" aria-label="Statistiques anonymes">
      <?php foreach ($labels as $key => $label): ?><div><strong><?= (int) ($stats[$key] ?? 0) ?></strong><span><?= e($label) ?></span></div><?php endforeach; ?>
    </section>
    <?php if ($top): ?><section><h2>Archives les plus restaurées</h2><ol><?php foreach ($top as $row): ?><li><?= e($row['title']) ?> — <?= (int) $row['restorations'] ?></li><?php endforeach; ?></ol></section><?php endif; ?>
    <section id="moderation">
      <h2>À modérer (<?= count($pending) ?>)</h2>
      <?php if (!$pending): ?><p class="muted">Aucune contribution en attente.</p><?php endif; ?>
      <?php foreach ($pending as $item): ?>
        <article class="moderation-item">
          <h3><?= e($item['pseudonym']) ?> · <?= e($item['location']) ?> <small><?= e(date('d/m/Y H:i', strtotime((string) $item['created_at']) ?: time())) ?> UTC</small></h3>
          <blockquote>« <?= e($item['dream']) ?> »</blockquote><p><b>Action :</b> <?= e($item['action']) ?></p>
          <form method="post" action="/administration/contributions/<?= (int) $item['id'] ?>" class="actions">
            <?= csrf_field() ?>
            <button class="button primary" name="decision" value="approuver">Publier</button>
            <button class="button secondary" name="decision" value="refuser">Refuser</button>
          </form>
        </article>
      <?php endforeach; ?>
    </section>
    <?php if ($approved): ?>
      <section><h2>Dernières publiées</h2>
        <?php foreach ($approved as $item): ?>
          <article class="moderation-item"><h3><?= e($item['pseudonym']) ?> · <?= e($item['location']) ?></h3><p><?= e($item['dream']) ?></p>
            <form method="post" action="/administration/contributions/<?= (int) $item['id'] ?>"><?= csrf_field() ?><button class="button secondary" name="decision" value="refuser">Retirer</button></form></article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  <?php endif; ?>
</div>
