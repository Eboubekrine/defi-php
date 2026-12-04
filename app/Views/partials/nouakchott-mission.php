<?php
/** @var array $plan @var int $planTotal @var ?array $outcome @var array $nk @var array $nkErrors */
use Chronos\Services\NouakchottEngine;

$left = NouakchottEngine::BUDGET - $planTotal;
$sea = $outcome ? ($outcome['floodRisk'] ? 'flood' : ($plan['cotiere'] >= 25 ? 'safe' : 'partial')) : 'idle';
?>
<section class="nouakchott-mission" id="nouakchott">
  <header>
    <div>
      <?= eyebrow('Mission · Laboratoire des futurs') ?>
      <h2>Mission : Construire<br><span>Nouakchott 2046</span></h2>
      <p>Répartissez 100 points entre six investissements. Aucun plan ne gagne partout.</p>
    </div>
    <aside>⚠ Simulation pédagogique — pas une prévision. Coefficients simplifiés et fictifs.</aside>
  </header>
  <form method="post" action="/labo/nouakchott">
    <?= csrf_field() ?>
    <input type="hidden" name="_return" value="/labo">
    <div class="nk-fields">
      <p class="label">Répartir 100 points entre six investissements</p>
      <?php foreach (NouakchottEngine::INVESTMENTS as $key => $label): ?>
        <div class="lever">
          <label for="nk-<?= $key ?>"><span><b><?= e($label) ?></b><small><?= e($nk['hints'][$key] ?? '') ?></small></span><output for="nk-<?= $key ?>"><?= $plan[$key] ?> pt<?= $plan[$key] > 1 ? 's' : '' ?></output></label>
          <div class="lever-row">
            <button class="step" name="op" value="adjust:<?= $key ?>:-5" aria-label="Retirer 5 points à <?= e($label) ?>"<?= $plan[$key] === 0 ? ' disabled' : '' ?>>−5</button>
            <input id="nk-<?= $key ?>" type="range" min="0" max="100" step="1" list="ticks" name="<?= $key ?>" value="<?= $plan[$key] ?>" style="--v:<?= $plan[$key] ?>%">
            <button class="step" name="op" value="adjust:<?= $key ?>:5" aria-label="Ajouter 5 points à <?= e($label) ?>"<?= $left === 0 ? ' disabled' : '' ?>>+5</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <aside class="nk-budget">
      <p class="label">Budget</p>
      <strong><?= $planTotal ?><small>/100 points répartis</small></strong>
      <progress value="<?= $planTotal ?>" max="100"><?= $planTotal ?> sur 100</progress>
      <p><?= $left > 0 ? 'Reste ' . $left . ' point' . ($left > 1 ? 's' : '') . ' à répartir.' : 'Budget entièrement réparti.' ?></p>
      <?php if ($nkErrors): ?><ul class="form-errors" role="alert"><?php foreach ($nkErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <button class="button primary" name="op" value="save">Valider mon plan</button>
      <p class="label">Plans d’exemple</p>
      <?php foreach ($nk['presets'] as $preset): ?><button class="button secondary" name="op" value="preset:<?= e($preset['id']) ?>" title="<?= e($preset['description']) ?>"><?= e($preset['name']) ?></button><?php endforeach; ?>
      <button class="button secondary" name="op" value="reset">Remettre à zéro</button>
    </aside>
  </form>

  <div class="coast-sim sea-<?= $sea ?>" aria-hidden="true"><span class="sea"></span><span class="dune"></span><span class="city-line"></span></div>

  <?php if ($outcome): ?>
    <section class="nk-results" aria-labelledby="nk-results-title">
      <h3 id="nk-results-title">Conséquences pour Nouakchott en 2046 <small>(fiction pédagogique)</small></h3>
      <?php if ($outcome['floodRisk']): ?><p class="flood-alert" role="alert">⚠ Risque de submersion : la protection côtière est insuffisante.</p><?php endif; ?>
      <div class="nk-dimensions">
        <?php foreach ($outcome['dimensions'] as $d): ?>
          <article class="nk-dim level-<?= e($d['level']) ?>" style="--v:<?= $d['value'] ?>">
            <h4><?= e($d['label']) ?> <span><?= $d['value'] ?>/100 · <?= e($d['levelText']) ?><?= $d['capped'] ? ' · plafonnée' : '' ?></span></h4>
            <div class="gauge" aria-hidden="true"><i></i></div>
            <details><summary>Explication</summary><p><?= e($d['explanation']) ?></p></details>
          </article>
        <?php endforeach; ?>
      </div>
      <ul class="lab-notes"><?php foreach ($outcome['notes'] as $note): ?><li><?= e($note) ?></li><?php endforeach; ?></ul>
    </section>
  <?php endif; ?>
  <details class="assumptions"><summary>Hypothèses du modèle Nouakchott</summary><ul><?php foreach ($nk['assumptions'] as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul></details>
</section>
