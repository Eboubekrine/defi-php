<?php
/** @var array $data */
$sourceList = static function (array $sources): string {
    $out = '';
    foreach ($sources as $s) {
        $out .= '<li><a href="' . e($s['url']) . '" rel="noopener noreferrer" target="_blank">' . e($s['label']) . ' ↗</a> <small>consulté le ' . e(date('d/m/Y', strtotime($s['consultedOn']))) . '</small></li>';
    }
    return '<ul class="sources">' . $out . '</ul>';
};
?>
<div class="nouakchott page-width page-pad">
  <header class="page-intro">
    <p class="eyebrow">Exposition territoriale · Mauritanie</p>
    <h1>Nouakchott<br><span>2046</span></h1>
    <p>Une capitale côtière, deux futurs possibles. Chaque salle relie des constats actuels <b>sourcés</b> à deux scénarios <b>fictifs</b> : choisissez celui que vous voulez voir.</p>
  </header>
  <section class="coast">
    <div class="coast-line" aria-hidden="true"><span class="wave"></span><span class="wave"></span><span class="wave"></span></div>
    <div><span class="badge badge-history">◆ Constats 2026</span><h2>Entre océan et désert</h2><p>La croissance urbaine, l’exposition du littoral, la rareté de l’eau et les mobilités dessinent des défis liés. Aucun indicateur isolé ne résume la ville.</p></div>
  </section>

  <nav class="nk-index" aria-label="Salles de l’exposition">
    <?php foreach ($data['themes'] as $theme): ?><a href="#theme-<?= e($theme['id']) ?>"><span><?= e($theme['number']) ?></span><?= e($theme['title']) ?></a><?php endforeach; ?>
  </nav>

  <?php foreach ($data['themes'] as $theme): $tid = e($theme['id']); ?>
    <section class="nk-theme scroll-reveal" id="theme-<?= $tid ?>" aria-labelledby="theme-title-<?= $tid ?>">
      <header><span class="nk-num"><?= e($theme['number']) ?></span><div><h2 id="theme-title-<?= $tid ?>"><?= e($theme['title']) ?></h2><p class="nk-question"><?= e($theme['question']) ?></p></div></header>
      <div class="nk-facts">
        <?php foreach ($theme['facts'] as $fact): ?>
          <article><span class="badge badge-history">◆ Fait sourcé</span><p><?= e($fact['text']) ?></p><?= $sourceList($fact['sources']) ?></article>
        <?php endforeach; ?>
      </div>
      <!-- Choix du futur : onglets en CSS pur (boutons radio + :checked), lisibles au clavier. -->
      <div class="future-switch">
        <fieldset>
          <legend class="label">Quel futur afficher ? (fiction)</legend>
          <input type="radio" name="nk-<?= $tid ?>" id="nk-<?= $tid ?>-p" checked>
          <label for="nk-<?= $tid ?>-p"><?= e($data['futureSubtitle']['preoccupant']) ?></label>
          <input type="radio" name="nk-<?= $tid ?>" id="nk-<?= $tid ?>-r">
          <label for="nk-<?= $tid ?>-r"><?= e($data['futureSubtitle']['resilient']) ?></label>
          <?php foreach (['preoccupant' => 'p', 'resilient' => 'r'] as $kind => $suffix): $f = $theme['futures'][$kind]; ?>
            <article class="future-panel future-<?= $kind ?>">
              <p class="badge badge-fiction">◇ <?= e($data['futureLabel'][$kind]) ?></p>
              <h3><?= e($f['title']) ?></h3>
              <p><?= e($f['text']) ?></p>
              <?php if ($kind === 'resilient'): ?>
                <p class="label">Les décisions qui y mènent</p>
                <ul><?php foreach ($theme['levers'] as $lever): ?><li><?= e($lever) ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </fieldset>
      </div>
    </section>
  <?php endforeach; ?>

  <section class="choice">
    <h2>Construisez votre Nouakchott 2046</h2>
    <p>Répartissez 100 points dans le laboratoire et observez les compromis entre durabilité, économie, qualité de vie, inclusion et résilience.</p>
    <a class="button primary" href="/labo#nouakchott">Ouvrir la mission</a>
  </section>
</div>
