<?php
/** @var array $e @var array $dates @var string $allowed @var array $errors */
$err = static fn(string $k) => isset($errors[$k]) ? '<span class="field__error">' . e($errors[$k]) . '</span>' : '';
$cls = static fn(string $k) => isset($errors[$k]) ? ' has-error' : '';
$deadline = $e['registration_deadline'] ? str_replace(' ', 'T', substr((string) $e['registration_deadline'], 0, 16)) : '';
?>
<form method="post" action="<?= e($action) ?>" class="form eventform" data-event-form>
  <?= Csrf::field() ?>

  <section class="formsection">
    <h2 class="formsection__title"><span>1</span> Nature de l'évènement</h2>
    <div class="grid2">
      <fieldset class="field">
        <legend>Type</legend>
        <div class="choices">
          <label class="choice"><input type="radio" name="type" value="seminar" <?= $e['type'] === 'seminar' ? 'checked' : '' ?>>
            <span><strong>Séminaire</strong><small>En présentiel, éventuellement retransmis à distance. Capacité limitée par la salle.</small></span></label>
          <label class="choice"><input type="radio" name="type" value="webinar" <?= $e['type'] === 'webinar' ? 'checked' : '' ?>>
            <span><strong>Webinar</strong><small>Toujours à distance. Capacité optionnelle.</small></span></label>
        </div>
      </fieldset>
      <div>
        <?php $isWebinar = $e['type'] === 'webinar'; $dis = $isWebinar ? ' disabled' : ''; ?>
        <fieldset class="field" data-format-choices>
          <legend>Format</legend>
          <div class="choices">
            <label class="choice choice--compact"><input type="radio" name="format" value="onsite" <?= !$isWebinar && $e['format'] !== 'hybrid' ? 'checked' : '' ?><?= $dis ?>><span><strong>Présentiel</strong></span></label>
            <label class="choice choice--compact"><input type="radio" name="format" value="hybrid" <?= !$isWebinar && $e['format'] === 'hybrid' ? 'checked' : '' ?><?= $dis ?>><span><strong>Présentiel et distanciel</strong></span></label>
          </div>
          <p class="hint hint--after" data-webinar-note<?= $isWebinar ? '' : ' hidden' ?>>Un Webinar est toujours en distanciel.</p>
        </fieldset>
        <label class="field<?= $cls('capacity') ?>"><span data-label-seminar="Capacité maximale (places assises) *" data-label-webinar="Capacité maximale d'auditeurs (optionnelle)">Capacité maximale</span>
          <input type="number" name="capacity" min="1" value="<?= e($e['capacity']) ?>" inputmode="numeric"><?= $err('capacity') ?></label>
      </div>
    </div>
  </section>

  <section class="formsection">
    <h2 class="formsection__title"><span>2</span> Contenu (français, et anglais optionnel)</h2>
    <div class="langtabs" data-langtabs>
      <div class="langtabs__bar" role="tablist">
        <button type="button" class="langtabs__tab is-active" data-lang-tab="fr" role="tab">Français</button>
        <button type="button" class="langtabs__tab" data-lang-tab="en" role="tab">English</button>
      </div>
      <?php foreach (['fr' => 'Français', 'en' => 'English'] as $l => $lname): ?>
      <div class="langtabs__panel<?= $l === 'fr' ? ' is-active' : '' ?>" data-lang-panel="<?= $l ?>">
        <?php if ($l === 'en'): ?><p class="hint hint--block">La version anglaise est optionnelle : tout champ laissé vide est remplacé par sa version française sur la page d'inscription et dans les mails.</p><?php endif; ?>
        <label class="field<?= $cls("title_$l") ?>"><span>Titre (<?= $lname ?><?= $l === 'fr' ? ') *' : ', optionnel)' ?></span>
          <input name="title_<?= $l ?>" value="<?= e($e["title_$l"]) ?>" maxlength="255" <?= $l === 'fr' ? 'required' : '' ?>><?= $err("title_$l") ?></label>
        <div class="field<?= $cls("description_$l") ?>"><span class="field__label">Description (<?= $lname ?>, optionnelle)</span>
          <?= View::partial('partials/editor', ['name' => "description_$l", 'value' => $e["description_$l"]]) ?><?= $err("description_$l") ?></div>
        <div class="grid2">
          <label class="field<?= $cls("location_$l") ?>"><span>Lieu (<?= $lname ?>, optionnel)</span>
            <input name="location_<?= $l ?>" value="<?= e($e["location_$l"]) ?>" maxlength="255" placeholder="<?= $l === 'fr' ? 'Ex. Campus Thales, Meudon – Auditorium' : 'e.g. Thales Campus, Meudon – Auditorium' ?>"></label>
          <label class="field<?= $cls("authority_$l") ?>"><span>Autorité invitante (<?= $lname ?>, optionnelle)</span>
            <input name="authority_<?= $l ?>" value="<?= e($e["authority_$l"]) ?>" maxlength="255" placeholder="<?= $l === 'fr' ? 'Ex. Direction Technique' : 'e.g. Technical Directorate' ?>"></label>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <label class="field field--inline"><span>Langue de l'évènement</span>
      <select name="language"><option value="fr" <?= $e['language'] === 'fr' ? 'selected' : '' ?>>Français</option><option value="en" <?= $e['language'] === 'en' ? 'selected' : '' ?>>Anglais</option></select></label>
  </section>

  <section class="formsection">
    <h2 class="formsection__title"><span>3</span> Dates et horaires</h2>
    <div class="dates<?= $cls('dates') ?>" data-dates>
      <?php foreach ($dates as $d): ?>
      <div class="dates__row" data-date-row>
        <label class="field"><span>Date</span><input type="date" name="date_day[]" value="<?= e($d['event_date']) ?>" required></label>
        <label class="field"><span>Début</span><input type="time" name="date_start[]" value="<?= e($d['start_time']) ?>" required></label>
        <label class="field"><span>Fin</span><input type="time" name="date_end[]" value="<?= e($d['end_time']) ?>" required></label>
        <button type="button" class="btn btn--icon" data-remove-date aria-label="Retirer cette date">✕</button>
      </div>
      <?php endforeach; ?>
      <?= $err('dates') ?>
    </div>
    <button type="button" class="btn btn--secondary btn--sm" data-add-date>+ Ajouter une date</button>
  </section>

  <section class="formsection">
    <h2 class="formsection__title"><span>4</span> Inscriptions</h2>
    <div class="grid2">
      <label class="field<?= $cls('registration_deadline') ?>"><span>Date limite d'inscription *</span>
        <input type="datetime-local" name="registration_deadline" value="<?= e($deadline) ?>" required><?= $err('registration_deadline') ?></label>
      <fieldset class="field">
        <legend>Validation des inscriptions</legend>
        <div class="choices">
          <label class="choice choice--compact"><input type="radio" name="validation_mode" value="none" <?= $e['validation_mode'] !== 'creator' ? 'checked' : '' ?>><span><strong>Sans validation</strong><small>L'inscription est immédiatement confirmée.</small></span></label>
          <label class="choice choice--compact"><input type="radio" name="validation_mode" value="creator" <?= $e['validation_mode'] === 'creator' ? 'checked' : '' ?>><span><strong>Validation par un Créateur</strong><small>Chaque demande doit être confirmée.</small></span></label>
        </div>
      </fieldset>
    </div>
    <fieldset class="field">
      <legend>Type d'invitation</legend>
      <div class="choices">
        <label class="choice choice--compact"><input type="radio" name="invitation_type" value="open" <?= $e['invitation_type'] !== 'restricted' ? 'checked' : '' ?>><span><strong>Ouverte</strong><small>Toute personne disposant du lien peut s'inscrire.</small></span></label>
        <label class="choice choice--compact"><input type="radio" name="invitation_type" value="restricted" <?= $e['invitation_type'] === 'restricted' ? 'checked' : '' ?>><span><strong>Restreinte</strong><small>Seules les adresses de la liste peuvent s'inscrire.</small></span></label>
      </div>
    </fieldset>
    <label class="field<?= $cls('allowed_emails') ?>" data-show-if-restricted><span>Adresses autorisées (une par ligne) — les personnes invitées y sont ajoutées automatiquement</span>
      <textarea name="allowed_emails" rows="5" placeholder="prenom.nom@thalesgroup.com"><?= e($allowed) ?></textarea><?= $err('allowed_emails') ?></label>
  </section>

  <div class="formactions formactions--sticky">
    <?php if (!empty($cancel)): ?><a class="btn btn--secondary" href="<?= e($cancel) ?>">Annuler</a><?php endif; ?>
    <button class="btn btn--primary" type="submit"><?= e($submit) ?></button>
  </div>
</form>

<template id="date-row-template">
  <div class="dates__row" data-date-row>
    <label class="field"><span>Date</span><input type="date" name="date_day[]" required></label>
    <label class="field"><span>Début</span><input type="time" name="date_start[]" value="09:00" required></label>
    <label class="field"><span>Fin</span><input type="time" name="date_end[]" value="12:00" required></label>
    <button type="button" class="btn btn--icon" data-remove-date aria-label="Retirer cette date">✕</button>
  </div>
</template>
