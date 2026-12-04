<?php
/** @var \Chronos\Services\Visitor $visitor */
$percent = $visitor->progressPercent();
$complete = $percent === 100;
?>
<div class="final page-width page-pad<?= $complete ? ' final-complete' : '' ?>">
  <section class="final-hero">
    <?= portal($percent, 'final-portal') ?>
    <div>
      <?= eyebrow('Épilogue · Signal stabilisé') ?>
      <h1>Le futur ne se<br>prévoit pas.<br><span>Il se construit.</span></h1>
      <p>Chaque archive restaurée rappelle une vérité simple : derrière les grandes transformations, il y a des décisions humaines.</p>
    </div>
  </section>
  <section class="final-message">
    <p class="label"><?= $complete ? 'Musée entièrement restauré' : 'Épilogue accessible à tous · ' . $percent . ' % restauré' ?></p>
    <h2><?= $complete ? 'La mémoire est complète. Le portail vers 2046 est ouvert.' : 'Vous n’avez pas besoin d’avoir tout terminé pour commencer à agir.' ?></h2>
    <p>Ce musée n’est ni une prophétie ni une promesse. Les futurs présentés sont des scénarios. Les faits historiques sont sourcés. Votre prochain geste, lui, appartient au présent.</p>
    <div class="actions"><a class="button primary" href="/capsule">Écrire à 2046</a><a class="button secondary" href="/batisseurs">Rejoindre les bâtisseurs</a><a class="button secondary" href="/musee">Retourner au hall</a></div>
  </section>
</div>
