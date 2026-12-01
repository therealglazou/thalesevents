<?php $title = __('Demander un compte'); ?>
<section class="card card--narrow">
  <p class="eyebrow"><a href="<?= e(url('login')) ?>"><?= e(__('Connexion')) ?></a></p>
  <h1><?= e(__('Demander un compte Créateur')) ?></h1>
  <p class="muted"><?= e(__('Un compte Créateur permet de créer et de gérer des séminaires et des webinars. Votre demande sera examinée par un Administrateur ; vous recevrez un e-mail dès que votre compte sera créé.')) ?></p>
  <?php if (isset($errors['_'])): ?><div class="alert alert--error" role="alert"><?= e($errors['_']) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('register')) ?>" class="form">
    <?= Csrf::field() ?>
    <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <?= View::partial('users/_fields', ['u' => $old, 'errors' => $errors, 'withRole' => false, 'passwordRequired' => true]) ?>
    <button class="btn btn--primary btn--block" type="submit"><?= e(__('Envoyer la demande')) ?></button>
  </form>
  <p class="muted small center"><?= e(__('Vous avez déjà un compte ?')) ?> <a href="<?= e(url('login')) ?>"><?= e(__('Se connecter')) ?></a></p>
</section>
