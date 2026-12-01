<?php $title = 'Premier lancement'; ?>
<section class="card card--narrow">
  <p class="eyebrow">Premier lancement</p>
  <h1>Créer le compte Administrateur</h1>
  <p class="muted">Bienvenue dans ThalesEvents. Ce premier compte dispose de tous les droits : il pourra ensuite créer d'autres Administrateurs et des Créateurs.</p>
  <form method="post" action="<?= e(url('setup')) ?>" class="form">
    <?= Csrf::field() ?>
    <?= View::partial('users/_fields', ['u' => $old, 'errors' => $errors, 'withRole' => false, 'passwordRequired' => true]) ?>
    <button class="btn btn--primary btn--block" type="submit">Créer le compte et commencer</button>
  </form>
</section>
