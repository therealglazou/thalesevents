<?php $title = __('Demande envoyée'); ?>
<section class="card card--narrow center thanks">
  <div class="thanks__icon thanks__icon--pending" aria-hidden="true">…</div>
  <h1><?= e(__('Votre demande a bien été envoyée')) ?></h1>
  <p><?= e(__('Un Administrateur va l\'examiner. Vous recevrez un e-mail dès que votre compte Créateur sera créé ; vous pourrez alors vous connecter avec le mot de passe choisi.')) ?></p>
  <p><a class="btn btn--secondary" href="<?= e(url('login')) ?>"><?= e(__('Retour à la connexion')) ?></a></p>
</section>
