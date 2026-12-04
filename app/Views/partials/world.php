<?php
/**
 * Diorama du Future Lab : SVG généré par PHP à partir des couches calculées par FutureEngine::worldLayers().
 * Chaque élément (panneaux, arbres, robinets, drones…) dépend directement de la répartition.
 * @var array $layers
 */
$t = $layers['tone'];
$mix = static function (string $from, string $to, float $k): string {
    $k = max(0.0, min(1.0, $k));
    $a = sscanf($from, '#%02x%02x%02x');
    $b = sscanf($to, '#%02x%02x%02x');
    return sprintf('#%02x%02x%02x', ...array_map(static fn (int $x, int $y): int => (int) round($x + ($y - $x) * $k), $a, $b));
};
$skyTop = $mix('#5d5652', '#1d5b85', $t['climate']);
$skyLow = $mix('#8c7868', '#7fc6d6', $t['climate']);
$ground = $mix('#6b5d45', '#3f6b3a', $t['bio']);
$river = 6 + (int) round($t['water'] * 34);
?>
<svg class="world-svg" viewBox="0 0 640 400" role="img" aria-labelledby="world-title">
  <title id="world-title">Diorama fictif de 2046 généré à partir de votre répartition</title>
  <defs>
    <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="<?= $skyTop ?>"/><stop offset="1" stop-color="<?= $skyLow ?>"/></linearGradient>
    <linearGradient id="riv" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#54e6e7" stop-opacity=".9"/><stop offset="1" stop-color="#1f7fa8"/></linearGradient>
  </defs>
  <rect width="640" height="250" fill="url(#sky)"/>
  <circle class="w-sun" cx="560" cy="70" r="34" fill="<?= $t['climate'] >= 0.35 ? '#f3d27a' : '#a9956d' ?>"/>
  <?php if ($t['climate'] < 0.35): ?><rect class="w-haze" y="40" width="640" height="120" fill="#8c7868" opacity=".45"/><?php endif; ?>
  <path d="M0 230 Q120 170 240 215 T480 205 T640 210 V260 H0Z" fill="<?= $mix('#4b4a3a', '#2f5a3a', $t['bio']) ?>"/>
  <rect y="250" width="640" height="150" fill="<?= $ground ?>"/>
  <path class="w-river" d="M0 <?= 330 - $river / 2 ?> C160 <?= 300 - $river / 2 ?>, 320 <?= 370 - $river / 2 ?>, 640 <?= 320 - $river / 2 ?> V<?= 320 + $river / 2 ?> C320 <?= 370 + $river / 2 ?>, 160 <?= 300 + $river / 2 ?>, 0 <?= 330 + $river / 2 ?>Z" fill="url(#riv)"/>

  <?php for ($i = 0; $i < $layers['trees']; $i++): $x = 20 + $i * 50 + ($i % 2) * 12; $y = 262 + ($i % 3) * 8; ?>
    <g class="w-tree" style="--i:<?= $i ?>"><rect x="<?= $x - 2 ?>" y="<?= $y ?>" width="4" height="14" fill="#5a3f2a"/><circle cx="<?= $x ?>" cy="<?= $y - 4 ?>" r="<?= 9 + ($i % 3) * 2 ?>" fill="<?= $mix('#7b8a4a', '#2f9a5a', $t['bio']) ?>"/></g>
  <?php endfor; ?>

  <?php for ($i = 0; $i < $layers['panels']; $i++): ?>
    <g class="w-panel" style="--i:<?= $i ?>"><rect x="<?= 30 + $i * 26 ?>" y="226" width="22" height="12" fill="#1d3b6b" stroke="#54e6e7" stroke-width="1" transform="skewX(-12)"/></g>
  <?php endfor; ?>
  <?php for ($i = 0; $i < 5; $i++): $on = $i < $layers['lamps']; ?>
    <g class="w-lamp<?= $on ? ' on' : '' ?>"><rect x="<?= 300 + $i * 30 ?>" y="268" width="2" height="26" fill="#9aa"/><circle cx="<?= 301 + $i * 30 ?>" cy="266" r="4" fill="<?= $on ? '#f3d27a' : '#444' ?>"/></g>
  <?php endfor; ?>

  <?php /* Centre de soins */ if ($layers['clinicWings'] > 0): ?>
    <g class="w-clinic"><rect x="420" y="250" width="<?= $layers['clinicWings'] > 1 ? 70 : 42 ?>" height="34" fill="#e8eef2"/><rect x="434" y="258" width="14" height="4" fill="#f87171"/><rect x="439" y="253" width="4" height="14" fill="#f87171"/></g>
  <?php endif; ?>
  <?php /* École */ ?>
  <g class="w-school"><polygon points="510,248 550,232 590,248" fill="#b06a3a"/><rect x="514" y="248" width="72" height="36" fill="#d8c3a0"/>
    <?php for ($i = 0; $i < 4; $i++): ?><rect class="<?= $i < $layers['schoolWindows'] ? 'lit' : '' ?>" x="<?= 520 + $i * 16 ?>" y="256" width="10" height="10" fill="<?= $i < $layers['schoolWindows'] ? '#f3d27a' : '#3a3a3a' ?>"/><?php endfor; ?>
    <?php for ($i = 0; $i < $layers['books']; $i++): ?><rect x="560" y="<?= 280 - $i * 4 ?>" width="16" height="3" fill="<?= ['#e9c77b', '#54e6e7', '#50c99a', '#f87171', '#94a3b8'][$i] ?>"/><?php endfor; ?>
  </g>
  <?php if ($layers['wells']): ?><g class="w-well"><rect x="230" y="276" width="22" height="14" fill="#7c6a55"/><rect x="228" y="262" width="26" height="3" fill="#5a3f2a"/></g><?php endif; ?>
  <?php for ($i = 0; $i < $layers['taps']; $i++): ?><g class="w-tap" style="--i:<?= $i ?>"><rect x="<?= 262 + $i * 12 ?>" y="282" width="3" height="10" fill="#c0c8d0"/><circle class="drop" cx="<?= 263.5 + $i * 12 ?>" cy="296" r="1.8" fill="#54e6e7"/></g><?php endfor; ?>
  <?php for ($i = 0; $i < $layers['antennas']; $i++): ?><g class="w-antenna"><rect x="<?= 120 + $i * 40 ?>" y="180" width="2" height="48" fill="#c0c8d0"/><circle class="blink" cx="<?= 121 + $i * 40 ?>" cy="178" r="3" fill="#f87171" style="--i:<?= $i ?>"/></g><?php endfor; ?>
  <?php for ($i = 0; $i < $layers['drones']; $i++): ?><g class="w-drone" style="--i:<?= $i ?>"><rect x="<?= 180 + $i * 90 ?>" y="<?= 110 + ($i % 2) * 24 ?>" width="16" height="4" rx="2" fill="#e9eef2"/><rect x="<?= 176 + $i * 90 ?>" y="<?= 107 + ($i % 2) * 24 ?>" width="24" height="1.5" fill="#54e6e7"/></g><?php endfor; ?>
  <?php for ($i = 0; $i < $layers['sensors']; $i++): ?><circle class="w-sensor" style="--i:<?= $i ?>" cx="<?= 60 + $i * 95 ?>" cy="350" r="3" fill="#54e6e7"/><?php endfor; ?>
  <?php for ($i = 0; $i < $layers['people']; $i++): $x = 330 + $i * 22; ?><g class="w-person" style="--i:<?= $i ?>"><circle cx="<?= $x ?>" cy="306" r="3.5" fill="#f4f5f7"/><rect x="<?= $x - 3 ?>" y="310" width="6" height="11" rx="2" fill="<?= ['#e9c77b', '#54e6e7', '#50c99a', '#94a3b8'][$i % 4] ?>"/></g><?php endfor; ?>
</svg>
