<?php $title = 'Connexion'; ?>
<section class="login">
  <div class="login__hero">
    <p class="eyebrow eyebrow--light">ThalesEvents</p>
    <h1>Créez, diffusez et pilotez vos séminaires et webinars.</h1>
    <p>Invitations, inscriptions, validations et communications : tout au même endroit.</p>
  </div>
  <div class="card login__card">
    <h2>Connexion</h2>
    <?php foreach (take_flashes() as $f): ?>
      <div class="alert alert--<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('login')) ?>" class="form">
      <?= Csrf::field() ?>
      <label class="field"><span>Adresse e-mail</span>
        <input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username"></label>
      <label class="field"><span>Mot de passe</span>
        <input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn--primary btn--block" type="submit">Se connecter</button>
    </form>
    <p class="muted small">Pas de compte ? Contactez un Administrateur ThalesEvents.</p>
  </div>
</section>
