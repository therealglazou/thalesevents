<?php $title = 'Nouvel évènement'; ?>
<div class="pagehead">
  <div><p class="eyebrow"><a href="<?= e(url('events')) ?>">Évènements</a></p><h1>Nouvel évènement</h1></div>
</div>
<?php if ($errors): ?><div class="alert alert--error">Le formulaire contient des erreurs : vérifiez les champs signalés (y compris dans l'onglet English).</div><?php endif; ?>
<section class="card">
  <?= View::partial('events/_form', ['e' => $e, 'dates' => $dates, 'allowed' => $allowed, 'errors' => $errors,
      'action' => url('events/new'), 'submit' => "Créer l'évènement", 'cancel' => url('events')]) ?>
</section>
