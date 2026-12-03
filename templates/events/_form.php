<?php
/** @var array $e @var array $dates @var string $allowed @var array $errors */
$err = static fn(string $k) => isset($errors[$k]) ? '<span class="field__error">' . e($errors[$k]) . '</span>' : '';
$cls = static fn(string $k) => isset($errors[$k]) ? ' has-error' : '';
$deadline = $e['registration_deadline'] ? str_replace(' ', 'T', substr((string) $e['registration_deadline'], 0, 16)) : '';
$dateRow = static function (array $d = ['event_date' => '', 'start_time' => '09:00', 'end_time' => '12:00']): string {
    return '<div class="dates__row" data-date-row>'
        . '<label class="field"><span>' . e(__('Date')) . '</span><input type="date" name="date_day[]" value="' . e($d['event_date']) . '" required></label>'
        . '<label class="field"><span>' . e(__('Début')) . '</span><input type="time" name="date_start[]" value="' . e($d['start_time']) . '" required></label>'
        . '<label class="field"><span>' . e(__('Fin')) . '</span><input type="time" name="date_end[]" value="' . e($d['end_time']) . '" required></label>'
        . '<button type="button" class="btn btn--icon" data-remove-date aria-label="' . e(__('Retirer cette date')) . '">✕</button>'
        . '</div>';
};
?>
<form method="post" action="<?= e($action) ?>" class="form eventform" data-event-form>
  <?= Csrf::field() ?>

  <section class="formsection">
    <h2 class="formsection__title"><span>1</span> <?= e(__("Nature de l'évènement")) ?></h2>
    <div class="grid2">
      <fieldset class="field">
        <legend><?= e(__('Type')) ?></legend>
        <div class="choices">
          <label class="choice"><input type="radio" name="type" value="seminar" <?= $e['type'] === 'seminar' ? 'checked' : '' ?>>
            <span><strong><?= e(__('Séminaire')) ?></strong><small><?= e(__('En présentiel, éventuellement retransmis à distance. Capacité limitée par la salle.')) ?></small></span></label>
          <label class="choice"><input type="radio" name="type" value="webinar" <?= $e['type'] === 'webinar' ? 'checked' : '' ?>>
            <span><strong><?= e(__('Webinar')) ?></strong><small><?= e(__('Toujours à distance. Capacité optionnelle.')) ?></small></span></label>
        </div>
      </fieldset>
      <div>
        <?php $isWebinar = $e['type'] === 'webinar'; $dis = $isWebinar ? ' disabled' : ''; ?>
        <fieldset class="field" data-format-choices>
          <legend><?= e(__('Format')) ?></legend>
          <div class="choices">
            <label class="choice choice--compact"><input type="radio" name="format" value="onsite" <?= !$isWebinar && $e['format'] !== 'hybrid' ? 'checked' : '' ?><?= $dis ?>><span><strong><?= e(__('Présentiel')) ?></strong></span></label>
            <label class="choice choice--compact"><input type="radio" name="format" value="hybrid" <?= !$isWebinar && $e['format'] === 'hybrid' ? 'checked' : '' ?><?= $dis ?>><span><strong><?= e(__('Présentiel et distanciel')) ?></strong></span></label>
          </div>
          <p class="hint hint--after" data-webinar-note<?= $isWebinar ? '' : ' hidden' ?>><?= e(__('Un Webinar est toujours en distanciel.')) ?></p>
        </fieldset>
        <label class="field<?= $cls('capacity') ?>"><span data-label-seminar="<?= e(__('Capacité maximale (places assises) *')) ?>" data-label-webinar="<?= e(__("Capacité maximale d'auditeurs (optionnelle)")) ?>"><?= e(__('Capacité maximale')) ?></span>
          <input type="number" name="capacity" min="1" value="<?= e($e['capacity']) ?>" inputmode="numeric"><?= $err('capacity') ?></label>
      </div>
    </div>
  </section>

  <section class="formsection">
    <h2 class="formsection__title"><span>2</span> <?= e(__('Contenu (français, et anglais optionnel)')) ?></h2>
    <?php $banner = (string) ($e['banner_image'] ?? ''); ?>
    <div class="field banner<?= $cls('banner_image') ?>" data-banner>
      <span class="field__label"><?= e(__('Image de bandeau (optionnelle)')) ?></span>
      <div class="banner__preview" data-banner-preview<?= $banner !== '' ? ' data-bg="' . e(url($banner)) . '"' : '' ?>>
        <span class="banner__empty"<?= $banner !== '' ? ' hidden' : '' ?>><?= e(__("Aucune image : le bandeau de titre de la page d'inscription garde son fond bleu.")) ?></span>
      </div>
      <input type="hidden" name="banner_image" value="<?= e($banner) ?>" data-banner-value>
      <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" hidden data-banner-file>
      <div class="banner__actions">
        <button type="button" class="btn btn--secondary btn--sm" data-banner-choose><?= e(__('Choisir une image…')) ?></button>
        <button type="button" class="btn btn--ghost btn--sm" data-banner-remove<?= $banner === '' ? ' hidden' : '' ?>><?= e(__("Retirer l'image")) ?></button>
      </div>
      <p class="hint hint--after"><?= e(__("Utilisée en fond du bandeau de titre de la page d'inscription. Format paysage conseillé (au moins 1600 × 400 pixels) ; PNG, JPEG, GIF ou WebP, 5 Mo maximum.")) ?></p>
      <?= $err('banner_image') ?>
      <label class="check banner__title"><input type="checkbox" name="banner_title" value="1"<?= !empty($e['banner_title']) ? ' checked' : '' ?>> <?= e(__("Inclure le titre de l'évènement dans la bannière")) ?></label>
      <p class="hint"><?= e(__("Case décochée : le titre, ses étiquettes et l'autorité invitante s'affichent sous la bannière, en tête du cadre des dates.")) ?></p>
    </div>
    <div class="langtabs" data-langtabs>
      <div class="langtabs__bar" role="tablist">
        <button type="button" class="langtabs__tab is-active" data-lang-tab="fr" role="tab">Français</button>
        <button type="button" class="langtabs__tab" data-lang-tab="en" role="tab">English</button>
      </div>
      <?php foreach (['fr' => __('français'), 'en' => __('anglais')] as $l => $lname): ?>
      <div class="langtabs__panel<?= $l === 'fr' ? ' is-active' : '' ?>" data-lang-panel="<?= $l ?>">
        <?php if ($l === 'en'): ?><p class="hint hint--block"><?= e(__("La version anglaise est optionnelle : tout champ laissé vide est remplacé par sa version française sur la page d'inscription et dans les mails.")) ?></p><?php endif; ?>
        <label class="field<?= $cls("title_$l") ?>"><span><?= e($l === 'fr' ? __('Titre (%s) *', $lname) : __('Titre (%s, optionnel)', $lname)) ?></span>
          <input name="title_<?= $l ?>" value="<?= e($e["title_$l"]) ?>" maxlength="255" <?= $l === 'fr' ? 'required' : '' ?>><?= $err("title_$l") ?></label>
        <div class="field<?= $cls("description_$l") ?>"><span class="field__label"><?= e(__('Description (%s, optionnelle)', $lname)) ?></span>
          <?= View::partial('partials/editor', ['name' => "description_$l", 'value' => $e["description_$l"]]) ?><?= $err("description_$l") ?></div>
        <div class="grid2">
          <label class="field<?= $cls("location_$l") ?>"><span><?= e(__('Lieu (%s, optionnel)', $lname)) ?></span>
            <input name="location_<?= $l ?>" value="<?= e($e["location_$l"]) ?>" maxlength="255" placeholder="<?= $l === 'fr' ? 'Ex. Campus Thales, Meudon – Auditorium' : 'e.g. Thales Campus, Meudon – Auditorium' ?>"></label>
          <label class="field<?= $cls("authority_$l") ?>"><span><?= e(__('Autorité invitante (%s, optionnelle)', $lname)) ?></span>
            <input name="authority_<?= $l ?>" value="<?= e($e["authority_$l"]) ?>" maxlength="255" placeholder="<?= $l === 'fr' ? 'Ex. Direction Technique' : 'e.g. Technical Directorate' ?>"></label>
        </div>
        <div class="sections<?= $cls('sections') ?>" data-sections data-lang="<?= $l ?>">
          <h3 class="sections__heading"><?= e(__("Onglets d'informations")) ?> <span class="count" data-sections-count><?= count($sections) ?> / <?= EventRepo::MAX_SECTIONS ?></span></h3>
          <p class="hint hint--block"><?= e(__("Chaque onglet apparaît sur la page d'inscription, à côté de la description. Cliquez sur un onglet pour le modifier (un seul est ouvert à la fois) ; maintenez le clic (ou le doigt) puis glissez pour changer l'ordre.")) ?></p>
          <?= $err('sections') ?>
          <ol class="sections__list" data-sections-list>
            <?php foreach ($sections as $sec): ?><?= View::partial('events/_section', ['sec' => $sec, 'l' => $l, 'lname' => $lname]) ?><?php endforeach; ?>
          </ol>
          <button type="button" class="btn btn--secondary btn--sm" data-section-add<?= count($sections) >= EventRepo::MAX_SECTIONS ? ' disabled' : '' ?>>+ <?= e(__("Ajouter un onglet d'informations")) ?></button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <label class="field field--inline"><span><?= e(__("Langue de l'évènement")) ?></span>
      <select name="language"><option value="fr" <?= $e['language'] === 'fr' ? 'selected' : '' ?>><?= e(__('Français')) ?></option><option value="en" <?= $e['language'] === 'en' ? 'selected' : '' ?>><?= e(__('Anglais')) ?></option></select></label>
  </section>

  <section class="formsection">
    <h2 class="formsection__title"><span>3</span> <?= e(__('Dates et horaires')) ?></h2>
    <div class="dates<?= $cls('dates') ?>" data-dates>
      <?php foreach ($dates as $d): ?><?= $dateRow($d) ?><?php endforeach; ?>
      <?= $err('dates') ?>
    </div>
    <button type="button" class="btn btn--secondary btn--sm" data-add-date>+ <?= e(__('Ajouter une date')) ?></button>
  </section>

  <section class="formsection">
    <h2 class="formsection__title"><span>4</span> <?= e(__('Inscriptions')) ?></h2>
    <div class="grid2">
      <label class="field<?= $cls('registration_deadline') ?>"><span><?= e(__("Date limite d'inscription *")) ?></span>
        <input type="datetime-local" name="registration_deadline" value="<?= e($deadline) ?>" required><?= $err('registration_deadline') ?></label>
      <fieldset class="field">
        <legend><?= e(__('Validation des inscriptions')) ?></legend>
        <div class="choices">
          <label class="choice choice--compact"><input type="radio" name="validation_mode" value="none" <?= $e['validation_mode'] !== 'creator' ? 'checked' : '' ?>><span><strong><?= e(__('Sans validation')) ?></strong><small><?= e(__("L'inscription est immédiatement confirmée.")) ?></small></span></label>
          <label class="choice choice--compact"><input type="radio" name="validation_mode" value="creator" <?= $e['validation_mode'] === 'creator' ? 'checked' : '' ?>><span><strong><?= e(__('Validation par un Créateur')) ?></strong><small><?= e(__('Chaque demande doit être confirmée.')) ?></small></span></label>
        </div>
      </fieldset>
    </div>
    <fieldset class="field">
      <legend><?= e(__("Type d'invitation")) ?></legend>
      <div class="choices">
        <label class="choice choice--compact"><input type="radio" name="invitation_type" value="open" <?= $e['invitation_type'] !== 'restricted' ? 'checked' : '' ?>><span><strong><?= e(__('Ouverte')) ?></strong><small><?= e(__("Toute personne disposant du lien peut s'inscrire.")) ?></small></span></label>
        <label class="choice choice--compact"><input type="radio" name="invitation_type" value="restricted" <?= $e['invitation_type'] === 'restricted' ? 'checked' : '' ?>><span><strong><?= e(__('Restreinte')) ?></strong><small><?= e(__("Seules les adresses de la liste peuvent s'inscrire.")) ?></small></span></label>
      </div>
    </fieldset>
    <label class="field<?= $cls('allowed_emails') ?>" data-show-if-restricted><span><?= e(__('Adresses autorisées (une par ligne) — les personnes invitées y sont ajoutées automatiquement')) ?></span>
      <textarea name="allowed_emails" rows="5" placeholder="<?= e(__('prenom.nom@thalesgroup.com')) ?>"><?= e($allowed) ?></textarea><?= $err('allowed_emails') ?></label>
  </section>

  <div class="formactions formactions--sticky">
    <?php if (!empty($cancel)): ?><a class="btn btn--secondary" href="<?= e($cancel) ?>"><?= e(__('Annuler')) ?></a><?php endif; ?>
    <button class="btn btn--primary" type="submit"><?= e($submit) ?></button>
  </div>
</form>

<template id="date-row-template"><?= $dateRow() ?></template>
<?php foreach (['fr' => __('français'), 'en' => __('anglais')] as $l => $lname): ?>
<template id="section-template-<?= $l ?>"><?= View::partial('events/_section', ['sec' => ['key' => '__KEY__', 'title_fr' => '', 'title_en' => '', 'body_fr' => '', 'body_en' => ''], 'l' => $l, 'lname' => $lname]) ?></template>
<?php endforeach; ?>
