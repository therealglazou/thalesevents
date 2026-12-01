<!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>">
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
    <span class="brand"><img class="brand__logo" src="<?= e(asset('img/thales-logo-white.svg')) ?>" alt="Thales" width="169" height="20"><span class="brand__product">Events</span></span>
    <div class="topbar__right"><?= View::partial('partials/langswitch') ?></div>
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
