<section class="card card--narrow center">
  <p class="eyebrow"><?= e(__('Erreur %d', (int) $code)) ?></p>
  <h1><?= e($title) ?></h1>
  <?php if (!empty($message)): ?><p><?= e($message) ?></p><?php endif; ?>
  <p><a class="btn btn--primary" href="<?= e(url('/')) ?>"><?= e(__("Retour à l'accueil")) ?></a></p>
</section>
