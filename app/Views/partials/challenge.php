<?php
/**
 * Défi de restauration, rendu en HTML pur : radios, listes déroulantes et ordre numéroté.
 * La solution n'est jamais présente dans la page ; la vérification a lieu côté serveur.
 *
 * @var array $challenge @var array $archive @var array $room @var ?array $attempt @var bool $solved @var bool $bonus
 */
use Chronos\Services\ChallengeEngine;

$type = $challenge['type'];
$meta = ChallengeEngine::TYPES[$type];
$values = $attempt['values'] ?? [];
$result = $attempt['result'] ?? null;
$items = $result['items'] ?? [];
$uid = 'c-' . substr(md5($challenge['id']), 0, 8);
$mark = static function (string $id) use ($items): string {
    if (!isset($items[$id])) {
        return '';
    }
    return $items[$id]['ok']
        ? '<span class="item-mark ok">✓ <span class="sr-only">juste</span></span>'
        : '<span class="item-mark ko">✗ <span class="sr-only">à revoir</span></span>';
};
$sel = static fn (bool $on): string => $on ? ' selected' : '';
$chk = static fn (bool $on): string => $on ? ' checked' : '';
?>
<div class="challenge challenge-<?= e($type) ?><?= $result ? ($result['correct'] ? ' is-correct' : ' is-wrong') : '' ?>" id="defi-<?= e($challenge['id']) ?>">
  <header><span><?= e($room['name']) ?> · <?= $bonus ? 'Défi bonus' : 'Défi de mémoire' ?></span><span><?= e($meta['label']) ?></span></header>
  <h3><?= e($meta['label']) ?><?= $solved ? ' <span class="solved-tag">✓ Réussi</span>' : '' ?></h3>
  <p><?= e($challenge['prompt']) ?></p>
  <p class="instruction"><?= e($meta['instruction']) ?></p>

  <?php if ($result): ?>
    <div class="challenge-feedback <?= $result['correct'] ? 'success' : ($result['valid'] ? 'failure' : 'incomplete') ?>" role="status">
      <?php if ($result['valid'] && !$result['correct']): ?><p class="score"><?= (int) $result['score']['right'] ?> sur <?= (int) $result['score']['total'] ?></p><?php endif; ?>
      <p><?= e($result['explanation']) ?></p>
      <?php if (!empty($result['hint'])): ?><p class="hint"><b>Indice :</b> <?= e($result['hint']) ?></p><?php endif; ?>
      <?php if (!empty($result['tradeoffs'])): ?>
        <ul class="tradeoffs"><?php foreach ($result['tradeoffs'] as $t): $opt = array_column($challenge['options'], 'text', 'id')[$t['optionId']] ?? ''; ?>
          <li class="<?= $t['defensible'] ? 'ok' : 'ko' ?>"><b><?= $t['defensible'] ? '◆ Se défend' : '✗ Pose problème' ?> — <?= e($opt) ?></b> <?= e($t['text']) ?></li>
        <?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  <?php elseif ($solved): ?>
    <div class="challenge-feedback success"><p><?= e($challenge['explanation']) ?></p></div>
  <?php endif; ?>

  <?php if (!($solved && !$result) && !($result['correct'] ?? false)): ?>
  <form method="post" action="/exposition/<?= e($archive['id']) ?>/defi" class="challenge-form">
    <?= csrf_field() ?>
    <input type="hidden" name="challenge" value="<?= e($challenge['id']) ?>">
    <input type="hidden" name="_return" value="/exposition/<?= e($archive['id']) ?>">

    <?php if ($type === 'fact-or-fiction'): ?>
      <ol class="statements">
        <?php foreach ($challenge['statements'] as $i => $s): $v = $values[$s['id']] ?? ''; ?>
          <li>
            <fieldset>
              <legend><span class="n"><?= pad2($i + 1) ?></span> <?= e($s['text']) ?> <?= $mark($s['id']) ?></legend>
              <div class="toggle-pair">
                <label><input type="radio" name="verdict[<?= e($s['id']) ?>]" value="fait" required<?= $chk($v === 'fait') ?>> <span>◆ Fait sourcé</span></label>
                <label><input type="radio" name="verdict[<?= e($s['id']) ?>]" value="fiction"<?= $chk($v === 'fiction') ?>> <span>◇ Fiction du musée</span></label>
              </div>
              <?php if (isset($items[$s['id']]) && !$items[$s['id']]['ok']): ?><p class="item-note"><?= e($items[$s['id']]['message'] ?? '') ?></p><?php endif; ?>
            </fieldset>
          </li>
        <?php endforeach; ?>
      </ol>

    <?php elseif ($type === 'fragments'): ?>
      <p class="fragment-text">
        <?php foreach ($challenge['segments'] as $seg): ?>
          <?php if ($seg['kind'] === 'text'): ?><?= e($seg['text']) ?><?php else: $v = $values[$seg['id']] ?? ''; ?>
            <label class="blank"><span class="sr-only">Trou « <?= e($seg['id']) ?> »</span>
              <select name="blank[<?= e($seg['id']) ?>]" required>
                <option value="">— choisir un fragment —</option>
                <?php foreach ($challenge['fragments'] as $f): ?><option value="<?= e($f['id']) ?>"<?= $sel($v === $f['id']) ?>><?= e($f['text']) ?></option><?php endforeach; ?>
              </select><?= $mark($seg['id']) ?></label>
          <?php endif; ?>
        <?php endforeach; ?>
      </p>
      <p class="muted small">Chaque fragment ne s’utilise qu’une fois ; certains sont des leurres.</p>

    <?php elseif ($type === 'timeline'): $n = count($challenge['events']); ?>
      <ol class="timeline-order">
        <?php foreach ($challenge['events'] as $ev): $v = $values[$ev['id']] ?? ''; ?>
          <li>
            <label>
              <select name="position[<?= e($ev['id']) ?>]" required aria-label="Position de : <?= e($ev['text']) ?>">
                <option value="">Rang…</option>
                <?php for ($k = 1; $k <= $n; $k++): ?><option value="<?= $k ?>"<?= $sel($v === (string) $k) ?>><?= $k ?><?= $k === 1 ? ' — le plus ancien' : ($k === $n ? ' — le plus lointain' : '') ?></option><?php endfor; ?>
              </select>
              <span><?= $ev['status'] === 'fiction' ? '◇' : '◆' ?> <?= e($ev['text']) ?></span><?= $mark($ev['id']) ?>
            </label>
          </li>
        <?php endforeach; ?>
      </ol>

    <?php elseif ($type === 'innovation'): ?>
      <ul class="match-list">
        <?php foreach ($challenge['components'] as $comp): $v = $values[$comp['id']] ?? ''; ?>
          <li><label><b><?= e($comp['text']) ?></b>
            <select name="role[<?= e($comp['id']) ?>]" required>
              <option value="">— relier à un rôle —</option>
              <?php foreach ($challenge['roles'] as $role): ?><option value="<?= e($role['id']) ?>"<?= $sel($v === $role['id']) ?>><?= e($role['text']) ?></option><?php endforeach; ?>
            </select><?= $mark($comp['id']) ?></label></li>
        <?php endforeach; ?>
      </ul>

    <?php elseif ($type === 'decision'): $vo = $values['optionId'] ?? ''; $vc = $values['criterionId'] ?? ''; ?>
      <fieldset class="decision-options"><legend>1 · Votre position</legend>
        <?php foreach ($challenge['options'] as $o): ?><label><input type="radio" name="option" value="<?= e($o['id']) ?>" required<?= $chk($vo === $o['id']) ?>> <span><?= e($o['text']) ?></span><?= $mark($o['id']) ?></label><?php endforeach; ?>
      </fieldset>
      <fieldset class="decision-criteria"><legend>2 · La valeur qui la justifie</legend>
        <?php foreach ($challenge['criteria'] as $k): ?><label><input type="radio" name="criterion" value="<?= e($k['id']) ?>" required<?= $chk($vc === $k['id']) ?>> <span><?= e($k['text']) ?></span></label><?php endforeach; ?>
      </fieldset>
    <?php endif; ?>

    <button class="button primary"><?= $bonus ? 'Valider ma réponse' : 'Valider et restaurer' ?></button>
    <details class="hint-box"><summary>Besoin d’un indice ?</summary><p><?= e($challenge['hint']) ?></p></details>
  </form>
  <small>Essais illimités, sans pénalité ni chronomètre.</small>
  <?php endif; ?>
</div>
