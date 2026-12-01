<?php $title = $u['id'] ? __('Modifier un compte') : __('Nouveau compte'); ?>
<div class="pagehead">
  <div><p class="eyebrow"><a href="<?= e(url('admin/users')) ?>"><?= e(__('Comptes')) ?></a></p><h1><?= e($title) ?></h1></div>
</div>
<section class="card card--form">
  <form method="post" action="<?= e(url($u['id'] ? 'admin/users/' . $u['id'] : 'admin/users/new')) ?>" class="form">
    <?= Csrf::field() ?>
    <?= View::partial('users/_fields', ['u' => $u, 'errors' => $errors, 'withRole' => true, 'passwordRequired' => !$u['id']]) ?>
    <div class="formactions">
      <a class="btn btn--secondary" href="<?= e(url('admin/users')) ?>"><?= e(__('Annuler')) ?></a>
      <button class="btn btn--primary" type="submit"><?= e($u['id'] ? __('Enregistrer') : __('Créer le compte')) ?></button>
    </div>
  </form>
</section>
