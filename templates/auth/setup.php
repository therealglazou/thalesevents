<?php $title = __('Premier lancement'); ?>
<section class="card card--narrow">
  <p class="eyebrow"><?= e(__('Premier lancement')) ?></p>
  <h1><?= e(__('Créer le compte Administrateur')) ?></h1>
  <p class="muted"><?= e(__("Bienvenue dans ThalesEvents. Ce premier compte dispose de tous les droits : il pourra ensuite créer d'autres Administrateurs et des Créateurs.")) ?></p>
  <form method="post" action="<?= e(url('setup')) ?>" class="form">
    <?= Csrf::field() ?>
    <?= View::partial('users/_fields', ['u' => $old, 'errors' => $errors, 'withRole' => false, 'passwordRequired' => true]) ?>
    <button class="btn btn--primary btn--block" type="submit"><?= e(__('Créer le compte et commencer')) ?></button>
  </form>
</section>
