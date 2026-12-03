<?php
$me = Auth::user();
$current = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$active = static fn(string $p) => str_contains($current, $p) ? ' is-active' : '';
?><!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($title ?? null) ? $title . ' – ' : '') ?>ThalesEvents</title>
  <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body data-upload-url="<?= e(url('upload')) ?>"<?php if (Auth::user()): ?> data-snippets-url="<?= e(url('snippets')) ?>" data-maps-url="<?= e(url('maps/static')) ?>"<?php endif; ?>>
<header class="topbar">
  <div class="topbar__inner">
    <a class="brand" href="<?= e(url('events')) ?>" aria-label="<?= e(__('ThalesEvents – accueil')) ?>">
      <img class="brand__logo" src="<?= e(asset('img/thales-logo-white.svg')) ?>" alt="Thales" width="169" height="20"><span class="brand__product">Events</span>
    </a>
    <?php if ($me): ?>
    <nav class="mainnav" aria-label="<?= e(__('Navigation principale')) ?>">
      <a class="mainnav__link<?= $active('/events') ?>" href="<?= e(url('events')) ?>"><?= e(__('Évènements')) ?></a>
      <?php if ($me['role'] === 'admin'): ?>
        <a class="mainnav__link<?= $active('/admin/users') ?>" href="<?= e(url('admin/users')) ?>"><?= e(__('Comptes')) ?></a>
        <a class="mainnav__link<?= $active('/admin/mail') ?>" href="<?= e(url('admin/mail')) ?>"><?= e(__('Connecteur Exchange')) ?></a>
        <a class="mainnav__link<?= $active('/admin/maps') ?>" href="<?= e(url('admin/maps')) ?>"><?= e(__('Google Maps')) ?></a>
      <?php endif; ?>
    </nav>
    <?php endif; ?>
    <div class="topbar__right">
      <?= View::partial('partials/langswitch') ?>
      <?php if ($me): ?>
      <div class="usermenu">
        <a class="usermenu__name" href="<?= e(url('profile')) ?>" title="<?= e(__('Mon profil')) ?>">
          <span class="avatar"><?= e(mb_strtoupper(mb_substr($me['first_name'], 0, 1) . mb_substr($me['last_name'], 0, 1))) ?></span>
          <span><?= e($me['first_name'] . ' ' . $me['last_name']) ?><small><?= e($me['role'] === 'admin' ? __('Administrateur') : __('Créateur')) ?></small></span>
        </a>
        <form method="post" action="<?= e(url('logout')) ?>"><?= Csrf::field() ?><button class="btn btn--ghost-light btn--sm" type="submit"><?= e(__('Déconnexion')) ?></button></form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="page">
  <?php foreach (take_flashes() as $f): ?>
    <div class="alert alert--<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="footer"><div class="footer__inner">
  <span>ThalesEvents v<?= e(APP_VERSION) ?> · <?= e(__('Gestion de séminaires et webinars')) ?></span>
  <button type="button" class="footer__about" data-about-open aria-haspopup="dialog"><?= e(__('À propos')) ?></button>
</div></footer>
<dialog class="about" data-about aria-label="<?= e(__('À propos de ThalesEvents')) ?>">
  <button type="button" class="about__close" data-about-close aria-label="<?= e(__('Fermer')) ?>" title="<?= e(__('Fermer')) ?>">✕</button>
  <img class="about__logo" src="<?= e(asset('img/logo.svg')) ?>" alt="ThalesEvents" width="64" height="64">
  <p class="about__copyright"><?= e(__('© Thales 2026 - Tous droits réservés')) ?></p>
  <p class="about__author"><?= e(__('Auteur : Daniel Glazman')) ?></p>
</dialog>
</body>
</html>
