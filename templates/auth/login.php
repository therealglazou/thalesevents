<?php $title = __('Connexion'); ?>
<section class="login">
  <div class="login__hero">
    <p class="eyebrow eyebrow--light">ThalesEvents</p>
    <h1><?= e(__('Créez, diffusez et pilotez vos séminaires et webinars.')) ?></h1>
    <p><?= e(__('Invitations, inscriptions, validations et communications : tout au même endroit.')) ?></p>
  </div>
  <div class="card login__card">
    <h2><?= e(__('Connexion')) ?></h2>
    <?php foreach (take_flashes() as $f): ?>
      <div class="alert alert--<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('login')) ?>" class="form">
      <?= Csrf::field() ?>
      <label class="field"><span><?= e(__('Adresse e-mail')) ?></span>
        <input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username"></label>
      <label class="field"><span><?= e(__('Mot de passe')) ?></span>
        <input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn--primary btn--block" type="submit"><?= e(__('Se connecter')) ?></button>
    </form>
    <div class="login__register">
      <p class="muted small"><?= e(__('Pas encore de compte ?')) ?></p>
      <a class="btn btn--secondary btn--block" href="<?= e(url('register')) ?>"><?= e(__('Demander un compte Créateur')) ?></a>
    </div>
  </div>
</section>
