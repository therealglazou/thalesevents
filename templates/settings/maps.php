<?php $title = __('Google Maps'); ?>
<div class="pagehead">
  <div><p class="eyebrow"><?= e(__('Administration')) ?></p><h1><?= e(__('Google Maps')) ?></h1>
  <p class="muted"><?= e(__("Cartes insérées dans les textes riches par le bouton « Insérer une carte » des éditeurs.")) ?></p></div>
</div>
<div class="layout2">
<section class="card">
  <form method="post" action="<?= e(url('admin/maps')) ?>" class="form">
    <?= Csrf::field() ?>
    <?= View::partial('settings/_secret', ['name' => 'api_key', 'label' => __('Clé API Google Maps (Maps Static API)'), 'isSet' => $keySet]) ?>
    <button class="btn btn--primary" type="submit"><?= e(__("Enregistrer la configuration")) ?></button>
  </form>
</section>
<aside class="card">
  <h2><?= e(__('Fonctionnement')) ?></h2>
  <ul class="small">
    <li><?= e(__("La carte est demandée à Google par le serveur, puis enregistrée comme une image de l'application : la clé n'est jamais exposée, et les visiteurs comme les destinataires des mails ne contactent pas Google.")) ?></li>
    <li><?= e(__("Dans la console Google Cloud, activez l'API « Maps Static API » pour le projet de la clé, et restreignez la clé à cette API.")) ?></li>
    <li><?= e(__("Sans clé, le bouton insère seulement un lien « Ouvrir dans Google Maps », qui ne demande aucune clé.")) ?></li>
  </ul>
</aside>
</div>
