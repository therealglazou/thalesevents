<?php $lang = $lang ?? 'fr'; ?><!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($title ?? null) ? $title . ' – ' : '') ?>ThalesEvents</title>
  <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="public">
<header class="topbar">
  <div class="topbar__inner">
    <span class="brand"><span class="brand__name">THALES</span><span class="brand__product">Events</span></span>
    <?php if (!empty($langSwitch)): ?>
      <nav class="langswitch" aria-label="Langue / Language">
        <?php foreach (['fr' => 'FR', 'en' => 'EN'] as $code => $label): ?>
          <a href="<?= e($langSwitch . '?lang=' . $code) ?>" class="langswitch__link<?= $code === $lang ? ' is-active' : '' ?>" lang="<?= $code ?>" hreflang="<?= $code ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
  </div>
</header>
<main class="page page--public">
  <?php foreach (take_flashes() as $f): ?>
    <div class="alert alert--<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="footer"><div class="footer__inner">ThalesEvents</div></footer>
</body>
</html>
