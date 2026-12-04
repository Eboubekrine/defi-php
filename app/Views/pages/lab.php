<?php
/**
 * @var array $sim @var array $layers @var array $world @var array $summary @var array $lab @var ?array $missionResult @var array $labErrors
 * @var array $plan @var int $planTotal @var ?array $outcome @var array $nk @var array $nkErrors @var \Chronos\Services\Visitor $visitor
 */
use Chronos\Core\View;
use Chronos\Services\FutureEngine;

$alloc = $sim['alloc'];
$sum = $sim['total'];
$left = FutureEngine::BUDGET - $sum;
?>
<div class="lab page-width page-pad">
  <header class="page-intro lab-intro">
    <?= eyebrow('Salle 06 · Laboratoire des futurs') ?>
    <h1>Future <span>Lab</span></h1>
    <p>Répartissez 100 unités entre six leviers pour façonner 2046. Chaque choix a un coût : chaque envoi recalcule le monde côté serveur.</p>
    <aside>⚠ Simulation fictive et pédagogique : un modèle simplifié pour illustrer des arbitrages, pas une prédiction.</aside>
  </header>

  <section class="lab-console" id="console" aria-label="Console de répartition">
    <form method="post" action="/labo" class="allocation">
      <?= csrf_field() ?>
      <input type="hidden" name="_return" value="/labo">
      <h2><span>Ressources</span><strong class="<?= $left === 0 ? 'balanced' : '' ?>"><?= $left ?><small>/100 restantes</small></strong></h2>
      <progress value="<?= $sum ?>" max="100"><?= $sum ?> sur 100</progress>
      <?php if ($labErrors): ?><ul class="form-errors" role="alert"><?php foreach ($labErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <datalist id="ticks"><?php for ($k = 0; $k <= 100; $k += 10): ?><option value="<?= $k ?>"></option><?php endfor; ?></datalist>
      <?php foreach (FutureEngine::LEVERS as $key => $label): ?>
        <div class="lever">
          <label for="lv-<?= $key ?>"><span><?= e($label) ?></span><output for="lv-<?= $key ?>"><?= $alloc[$key] ?></output></label>
          <div class="lever-row">
            <button class="step" name="op" value="adjust:<?= $key ?>:-5" aria-label="Retirer 5 unités à <?= e($label) ?>"<?= $alloc[$key] === 0 ? ' disabled' : '' ?>>−5</button>
            <input id="lv-<?= $key ?>" type="range" min="0" max="100" step="1" list="ticks" name="<?= $key ?>" value="<?= $alloc[$key] ?>" style="--v:<?= $alloc[$key] ?>%">
            <button class="step" name="op" value="adjust:<?= $key ?>:5" aria-label="Ajouter 5 unités à <?= e($label) ?>"<?= $left === 0 ? ' disabled' : '' ?>>+5</button>
          </div>
        </div>
      <?php endforeach; ?>
      <button class="button primary" name="op" value="save"><?= $left === 0 ? 'Enregistrer ce futur' : 'Mettre à jour l’aperçu' ?></button>
      <div class="preset-row" aria-label="Exemples de répartition">
        <?php foreach ($lab['presets'] as $i => $preset): ?><button class="button secondary" name="op" value="preset:<?= $i ?>"><?= e($preset['name']) ?></button><?php endforeach; ?>
        <button class="button secondary" name="op" value="reset">Tout remettre à zéro</button>
      </div>
      <small>Glissez les curseurs puis validez, ou utilisez −5 / +5 : le total doit être exactement 100 pour enregistrer un futur.</small>
    </form>

    <div class="world" aria-describedby="world-desc">
      <span class="world-badge">◇ <?= $sim['complete'] ? 'Futur fictif · budget réparti' : 'Aperçu intermédiaire · ' . $left . ' unités libres' ?></span>
      <?= View::render('partials/world', ['layers' => $layers]) ?>
      <footer>Diorama fictif · lecture pédagogique</footer>
    </div>
  </section>

  <section class="lab-reading">
    <div class="lab-summary" role="status">
      <p class="label">Lecture rapide</p>
      <?php foreach ($summary as $sentence): ?><p><?= e($sentence) ?></p><?php endforeach; ?>
    </div>
    <details class="world-text" id="world-desc"><summary>Décrire le diorama</summary>
      <dl><?php foreach ($world as $layer): ?><dt><?= e($layer['label']) ?></dt><dd><?= e($layer['text']) ?></dd><?php endforeach; ?></dl>
    </details>
  </section>

  <section class="indicators">
    <h2>Six indicateurs, six compromis</h2>
    <p class="muted">Aucun score global : améliorer un indicateur coûte souvent à un autre. Modèle fictif, version <?= FutureEngine::VERSION ?>.</p>
    <div>
      <?php foreach ($sim['indicators'] as $ind): $b = FutureEngine::breakdown($ind, $alloc); ?>
        <article class="indicator level-<?= e($ind['level']) ?>" style="--v:<?= $ind['value'] ?>">
          <h3><?= e($ind['label']) ?><span><?= $ind['value'] ?>/100 · <?= FutureEngine::LEVEL_MARK[$ind['level']] ?> <?= FutureEngine::LEVEL_TEXT[$ind['level']] ?></span></h3>
          <div class="gauge" aria-hidden="true"><i></i></div>
          <p class="sr-only"><?= e($ind['label']) ?> : <?= $ind['value'] ?> sur 100, niveau <?= e(FutureEngine::LEVEL_TEXT[$ind['level']]) ?>.</p>
          <?php if ($b['gains']): ?><p><b>▲ Gagné</b> <?= e(implode(' · ', $b['gains'])) ?></p><?php endif; ?>
          <?php if ($b['losses']): ?><p><em>▼ Perdu</em> <?= e(implode(' · ', $b['losses'])) ?></p><?php endif; ?>
          <details><summary>Pourquoi ce niveau ?</summary><p><?= e($ind['tradeoff']) ?></p></details>
        </article>
      <?php endforeach; ?>
    </div>
    <ul class="lab-notes"><?php foreach ($sim['notes'] as $note): ?><li><?= e($note) ?></li><?php endforeach; ?></ul>
  </section>

  <section class="missions" id="missions">
    <h2>Missions du laboratoire</h2>
    <p class="muted">Quatre défis facultatifs vérifient la dernière répartition enregistrée. Plusieurs solutions existent pour chacun.</p>
    <div>
      <?php foreach ($lab['missions'] as $mission): $done = $visitor->hasMission('lab_' . $mission['id']); $res = ($missionResult['id'] ?? null) === $mission['id'] ? $missionResult : null; ?>
        <article id="mission-<?= e($mission['id']) ?>" class="<?= $done ? 'done' : '' ?>">
          <h3><?= $done ? '◆' : '◇' ?> <?= e($mission['title']) ?></h3>
          <p><?= e($mission['statement']) ?></p>
          <ul class="criteria">
            <?php foreach ($mission['criteria'] as $c): $value = $sim['indicators'][$c['indicator']]['value']; $met = $value >= $c['min']; ?>
              <li class="<?= $met ? 'met' : '' ?>"><?= $met ? '✓' : '○' ?> <?= e(FutureEngine::INDICATORS[$c['indicator']]['label']) ?> ≥ <?= (int) $c['min'] ?> <span>(actuel : <?= $value ?>)</span></li>
            <?php endforeach; ?>
          </ul>
          <?php if ($res): ?><p class="mission-result <?= $res['met'] ? 'success' : 'failure' ?>" role="status"><?= e($res['feedback']) ?></p><?php endif; ?>
          <details><summary>Indice</summary><p><?= e($mission['hint']) ?></p></details>
          <form method="post" action="/labo/mission"><?= csrf_field() ?><input type="hidden" name="mission" value="<?= e($mission['id']) ?>"><input type="hidden" name="_return" value="/labo"><button class="button secondary"><?= $done ? 'Vérifier à nouveau' : 'Vérifier ma répartition' ?></button></form>
        </article>
      <?php endforeach; ?>
    </div>
    <details class="assumptions"><summary>Hypothèses du modèle</summary><ul><?php foreach ($lab['assumptions'] as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul></details>
  </section>

  <?= View::render('partials/nouakchott-mission', compact('plan', 'planTotal', 'outcome', 'nk', 'nkErrors')) ?>
</div>
