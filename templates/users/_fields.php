<?php
$err = static fn(string $k) => isset($errors[$k]) ? '<span class="field__error">' . e($errors[$k]) . '</span>' : '';
$v = static fn(string $k) => e($u[$k] ?? '');
?>
<label class="field<?= isset($errors['email']) ? ' has-error' : '' ?>"><span><?= e(__('Adresse e-mail')) ?></span>
  <input type="email" name="email" value="<?= $v('email') ?>" required maxlength="190" autocomplete="off"><?= $err('email') ?></label>
<div class="grid2">
  <label class="field<?= isset($errors['first_name']) ? ' has-error' : '' ?>"><span><?= e(__('Prénom')) ?></span>
    <input name="first_name" value="<?= $v('first_name') ?>" required maxlength="100"><?= $err('first_name') ?></label>
  <label class="field<?= isset($errors['last_name']) ? ' has-error' : '' ?>"><span><?= e(__('Nom')) ?></span>
    <input name="last_name" value="<?= $v('last_name') ?>" required maxlength="100"><?= $err('last_name') ?></label>
</div>
<?php if ($withRole): ?>
<fieldset class="field<?= isset($errors['role']) ? ' has-error' : '' ?>">
  <legend><?= e(__('Profil')) ?></legend>
  <div class="choices">
    <label class="choice"><input type="radio" name="role" value="creator" <?= ($u['role'] ?? 'creator') !== 'admin' ? 'checked' : '' ?>>
      <span><strong><?= e(__('Créateur')) ?></strong><small><?= e(__('Crée et gère ses propres évènements et ceux qui lui sont partagés.')) ?></small></span></label>
    <label class="choice"><input type="radio" name="role" value="admin" <?= ($u['role'] ?? '') === 'admin' ? 'checked' : '' ?>>
      <span><strong><?= e(__('Administrateur')) ?></strong><small><?= e(__('Gère les comptes, le connecteur Exchange et tous les évènements.')) ?></small></span></label>
  </div><?= $err('role') ?>
</fieldset>
<?php endif; ?>
<div class="grid2">
  <label class="field<?= isset($errors['password']) ? ' has-error' : '' ?>"><span><?= e($passwordRequired ? __('Mot de passe') : __('Mot de passe (laisser vide pour ne pas changer)')) ?></span>
    <input type="password" name="password" <?= $passwordRequired ? 'required' : '' ?> minlength="12" autocomplete="new-password"><?= $err('password') ?></label>
  <label class="field"><span><?= e(__('Confirmation du mot de passe')) ?></span>
    <input type="password" name="password_confirm" <?= $passwordRequired ? 'required' : '' ?> autocomplete="new-password"></label>
</div>
<p class="hint"><?= e(__('12 caractères minimum, avec au moins une lettre et un chiffre.')) ?></p>
