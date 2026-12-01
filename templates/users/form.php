<?php $title = $u['id'] ? 'Modifier un compte' : 'Nouveau compte'; ?>
<div class="pagehead">
  <div><p class="eyebrow"><a href="<?= e(url('admin/users')) ?>">Comptes</a></p><h1><?= e($title) ?></h1></div>
</div>
<section class="card card--form">
  <form method="post" action="<?= e(url($u['id'] ? 'admin/users/' . $u['id'] : 'admin/users/new')) ?>" class="form">
    <?= Csrf::field() ?>
    <?= View::partial('users/_fields', ['u' => $u, 'errors' => $errors, 'withRole' => true, 'passwordRequired' => !$u['id']]) ?>
    <div class="formactions">
      <a class="btn btn--secondary" href="<?= e(url('admin/users')) ?>">Annuler</a>
      <button class="btn btn--primary" type="submit"><?= $u['id'] ? 'Enregistrer' : 'Créer le compte' ?></button>
    </div>
  </form>
</section>
