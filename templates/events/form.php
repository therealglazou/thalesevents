<?php $title = __('Nouvel évènement'); ?>
<div class="pagehead">
  <div><p class="eyebrow"><a href="<?= e(url('events')) ?>"><?= e(__('Évènements')) ?></a></p><h1><?= e(__('Nouvel évènement')) ?></h1></div>
</div>
<?php if ($errors): ?><div class="alert alert--error"><?= e(__("Le formulaire contient des erreurs : vérifiez les champs signalés (y compris dans l'onglet English).")) ?></div><?php endif; ?>
<section class="card">
  <?= View::partial('events/_form', ['e' => $e, 'dates' => $dates, 'allowed' => $allowed, 'sections' => $sections, 'fields' => $fields, 'copySources' => [], 'errors' => $errors,
      'action' => url('events/new'), 'submit' => __("Créer l'évènement"), 'cancel' => url('events')]) ?>
</section>
