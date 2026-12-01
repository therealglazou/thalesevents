<section class="card card--narrow center">
  <p class="eyebrow">Erreur <?= (int) $code ?></p>
  <h1><?= e($title) ?></h1>
  <?php if (!empty($message)): ?><p><?= e($message) ?></p><?php endif; ?>
  <p><a class="btn btn--primary" href="<?= e(url('/')) ?>">Retour à l'accueil</a></p>
</section>
