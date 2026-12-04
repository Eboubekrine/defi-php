<?php use Chronos\Repositories\MuseumRepository as Museum; ?>
<div class="humans page-width page-pad">
  <header class="page-intro">
    <?= eyebrow('Salle 09 · Archives humaines') ?>
    <h1>Les visages derrière <span>le progrès</span></h1>
    <p>Une innovation n’existe jamais seule. Elle est portée par des personnes, des gestes, de la persévérance — et parfois par des récits que nous imaginons pour demain.</p>
  </header>
  <section class="human-grid">
    <?php foreach (Museum::humanStories() as $story): ?>
      <article class="scroll-reveal">
        <div class="human-image"><img src="/assets<?= e($story['image']) ?>" alt="<?= e($story['imageAlt']) ?>" loading="lazy" decoding="async"><span><?= e($story['imageNote']) ?></span></div>
        <?= status_badge($story['status']) ?>
        <p class="mono"><?= e($story['year']) ?> · <?= e($story['place']) ?></p>
        <h2><?= e($story['name']) ?></h2><h3><?= e($story['role']) ?></h3>
        <?php if (!empty($story['quote'])): ?><blockquote>« <?= e($story['quote']) ?> »</blockquote><?php endif; ?>
        <p><?= e($story['body']) ?></p>
      </article>
    <?php endforeach; ?>
  </section>
  <section class="text-stories">
    <?php foreach (Museum::textStories() as $story): ?>
      <article class="scroll-reveal"><?= status_badge($story['status']) ?><h2><?= e($story['name']) ?></h2><p class="muted"><?= e($story['role']) ?></p><p><?= e($story['text']) ?></p></article>
    <?php endforeach; ?>
  </section>
</div>
