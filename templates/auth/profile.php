<?php $title = 'Mon profil'; ?>
<div class="pagehead"><div><p class="eyebrow">Mon compte</p><h1>Mon profil</h1></div></div>
<section class="card card--form">
  <?php foreach ($errors as $err): ?><div class="alert alert--error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('profile')) ?>" class="form">
    <?= Csrf::field() ?>
    <label class="field"><span>Adresse e-mail</span><input type="email" value="<?= e($u['email']) ?>" disabled></label>
    <div class="grid2">
      <label class="field"><span>Prénom</span><input name="first_name" value="<?= e($u['first_name']) ?>" required maxlength="100"></label>
      <label class="field"><span>Nom</span><input name="last_name" value="<?= e($u['last_name']) ?>" required maxlength="100"></label>
    </div>
    <h3>Changer de mot de passe</h3>
    <label class="field"><span>Mot de passe actuel</span><input type="password" name="current_password" autocomplete="current-password"></label>
    <div class="grid2">
      <label class="field"><span>Nouveau mot de passe</span><input type="password" name="new_password" autocomplete="new-password" minlength="12"></label>
      <label class="field"><span>Confirmation</span><input type="password" name="new_password_confirm" autocomplete="new-password"></label>
    </div>
    <p class="hint">12 caractères minimum, avec au moins une lettre et un chiffre.</p>
    <button class="btn btn--primary" type="submit">Enregistrer</button>
  </form>
</section>
