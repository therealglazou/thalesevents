<?php
$L = Lang::current();
$title = EventRepo::title($e, $L);
$base = url('events/' . $e['id']);
$tabUrl = static fn(string $t) => url('events/' . $e['id'], ['tab' => $t]);
$publicUrl = EventRepo::publicUrl($e);
$pendingCount = $e['pending_count'];
$count = static fn(int $n) => ' <span class="count">' . $n . '</span>';
$tabsDef = [
    'details'       => e(__('Détails')),
    'invitations'   => e(__('Invitations')),
    'communication' => e(__('Communication')),
    'registrations' => e(__('Inscriptions')) . $count($e['confirmed_count'] + $pendingCount),
    'noresponse'    => e(__('Sans réponse')) . $count(count($nonResponders)),
    'sharing'       => e(__('Créateurs')) . $count(count($creators)),
];
$mailOld = ($mailOld ?? []) + ['subject' => '', 'body' => '', 'emails' => '', 'groups' => [], 'answer_filter' => ''];
?>
<div class="eventhead">
  <div class="eventhead__main">
    <p class="eyebrow"><a href="<?= e(url('events')) ?>"><?= e(__('Évènements')) ?></a></p>
    <h1><?= e($title) ?></h1>
    <div class="tags">
      <span class="badge badge--navy"><?= e(I18n::t($e['type'], $L)) ?></span>
      <span class="badge badge--light"><?= e(I18n::t($e['format'], $L)) ?></span>
      <span class="badge badge--light"><?= e($e['validation_mode'] === 'creator' ? __('Validation par un Créateur') : __('Sans validation')) ?></span>
      <span class="badge badge--light"><?= e($e['invitation_type'] === 'restricted' ? __('Invitation restreinte') : __('Invitation ouverte')) ?></span>
      <?php if ($e['is_published']): ?><span class="badge badge--online"><?= e(__('En ligne')) ?></span><?php else: ?><span class="badge badge--draft"><?= e(__('Hors ligne')) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="eventhead__publish">
    <?php if ($e['is_published']): ?>
      <div class="copyfield">
        <input type="text" readonly value="<?= e($publicUrl) ?>" aria-label="<?= e(__("Adresse de la page d'inscription")) ?>" data-copy-source>
        <button type="button" class="btn btn--secondary btn--sm" data-copy><?= e(__('Copier')) ?></button>
        <a class="btn btn--secondary btn--sm" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener"><?= e(__('Ouvrir')) ?></a>
      </div>
      <form method="post" action="<?= e($base . '/unpublish') ?>" data-confirm="<?= e(__("Annuler la mise en ligne ? La page d'inscription ne sera plus accessible.")) ?>"><?= Csrf::field() ?>
        <button class="btn btn--ghost btn--sm" type="submit"><?= e(__('Annuler la mise en ligne')) ?></button></form>
    <?php else: ?>
      <p class="muted small"><?= e(__("La page d'inscription n'est pas accessible au public.")) ?></p>
      <form method="post" action="<?= e($base . '/publish') ?>"><?= Csrf::field() ?>
        <button class="btn btn--accent" type="submit"><?= e(__('Mettre en ligne')) ?></button></form>
    <?php endif; ?>
  </div>
</div>

<div class="stats">
  <?php if ($e['capacity']): ?>
  <div class="stat stat--primary">
    <span class="stat__label"><?= e(__('Capacité restante')) ?></span>
    <span class="stat__value"><?= $e['remaining'] ?><small> / <?= $e['capacity'] ?></small></span>
    <span class="meter"><span class="meter__bar" data-width="<?= round(100 * ($e['capacity'] - $e['remaining']) / max(1, $e['capacity'])) ?>"></span></span>
  </div>
  <?php endif; ?>
  <div class="stat"><span class="stat__label"><?= e(__('Inscrits confirmés')) ?></span><span class="stat__value"><?= $e['confirmed_count'] ?></span></div>
  <div class="stat<?= $pendingCount ? ' stat--warn' : '' ?>"><span class="stat__label"><?= e(__('Demandes à traiter')) ?></span><span class="stat__value"><?= $pendingCount ?></span></div>
  <div class="stat"><span class="stat__label"><?= e(__('Invitations envoyées')) ?></span><span class="stat__value"><?= $invitedCount ?></span></div>
  <div class="stat"><span class="stat__label"><?= e(__('Clôture des inscriptions')) ?></span><span class="stat__value stat__value--sm"><?= e(fmt_datetime($e['registration_deadline'])) ?></span>
    <?php if ($e['deadline_passed']): ?><span class="badge badge--muted"><?= e(__('Close')) ?></span><?php endif; ?></div>
</div>

<nav class="tabs" aria-label="<?= e(__("Sections de l'évènement")) ?>">
  <?php foreach ($tabsDef as $k => $label): ?>
    <a class="tabs__tab<?= $tab === $k ? ' is-active' : '' ?>" href="<?= e($tabUrl($k)) ?>"><?= $label /* libellé échappé ci-dessus */ ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'details'): ?>
<section class="card">
  <?= View::partial('events/_form', [
      'e' => $formE ?? $e, 'dates' => $formDates ?? $dates, 'allowed' => $formAllowed ?? $allowed, 'sections' => $formSections ?? $sections, 'fields' => $formFields ?? $fields, 'copySources' => $copySources, 'errors' => $errors,
      'action' => $base, 'submit' => __('Enregistrer les modifications'), 'cancel' => null]) ?>
</section>
<section class="card card--danger">
  <h2><?= e(__("Supprimer l'évènement")) ?></h2>
  <p class="muted"><?= e(__("Supprime définitivement l'évènement, ses inscriptions et son historique d'invitations.")) ?></p>
  <form method="post" action="<?= e($base . '/delete') ?>" data-confirm="<?= e(__('Supprimer définitivement cet évènement et toutes ses inscriptions ?')) ?>"><?= Csrf::field() ?>
    <button class="btn btn--danger" type="submit"><?= e(__("Supprimer l'évènement")) ?></button></form>
</section>

<?php elseif ($tab === 'invitations'): ?>
<div class="layout2">
<section class="card">
  <h2><?= e(__('Envoyer des invitations')) ?></h2>
  <?php if (!$e['is_published']): ?>
    <div class="alert alert--warning"><?= e(__("L'évènement est hors ligne : mettez-le en ligne pour que le lien d'inscription contenu dans l'invitation soit actif.")) ?></div>
  <?php endif; ?>
  <p class="muted"><?= e($e['language'] === 'fr'
      ? __("Chaque destinataire reçoit un e-mail personnel en français (langue de l'évènement) avec toutes les informations essentielles et le lien d'inscription.")
      : __("Chaque destinataire reçoit un e-mail personnel en anglais (langue de l'évènement) avec toutes les informations essentielles et le lien d'inscription.")) ?>
    <?php if ($e['invitation_type'] === 'restricted'): ?><?= e(__('Les adresses invitées sont ajoutées à la liste des adresses autorisées.')) ?><?php endif; ?></p>
  <form method="post" action="<?= e($base . '/invite') ?>" enctype="multipart/form-data" class="form" data-busy="<?= e(__('Envoi des invitations en cours…')) ?>">
    <?= Csrf::field() ?>
    <label class="field"><span><?= e(__('Adresses e-mail (une par ligne, ou séparées par des virgules)')) ?></span>
      <textarea name="emails" rows="8" placeholder="<?= e(__('prenom.nom@thalesgroup.com')) ?>"></textarea></label>
    <label class="field"><span><?= e(__('… et/ou fichier texte (une adresse par ligne)')) ?></span>
      <input type="file" name="emails_file" accept=".txt,.csv,text/plain"></label>
    <button class="btn btn--primary" type="submit" <?= $e['is_published'] ? '' : 'disabled' ?>><?= e(__('Envoyer les invitations')) ?></button>
  </form>
</section>
<aside class="card">
  <h2><?= e(__('Aperçu')) ?></h2>
  <p class="muted"><?= e(__("Visualisez l'invitation telle qu'elle sera reçue.")) ?></p>
  <a class="btn btn--secondary btn--block" href="<?= e($base . '/preview') ?>" target="_blank" rel="noopener"><?= e(__("Ouvrir l'aperçu de l'invitation")) ?></a>
  <h3><?= e(__('Bilan')) ?></h3>
  <ul class="kv">
    <li><span><?= e(__('Personnes invitées')) ?></span><strong><?= $invitedCount ?></strong></li>
    <li><span><?= e(__('Sans réponse')) ?></span><strong><?= count($nonResponders) ?></strong></li>
    <li><span><?= e(__('Inscriptions et demandes')) ?></span><strong><?= $e['confirmed_count'] + $pendingCount ?></strong></li>
  </ul>
</aside>
</div>

<?php elseif ($tab === 'communication'): ?>
<section class="card">
  <h2><?= e(__('Envoyer un message')) ?></h2>
  <p class="muted"><?= e(__('Message libre, indépendant des invitations (informations pratiques, rappel, changement de salle…).')) ?></p>
  <form method="post" action="<?= e($base . '/mail') ?>" enctype="multipart/form-data" class="form" data-busy="<?= e(__('Envoi du message en cours…')) ?>">
    <?= Csrf::field() ?>
    <label class="field"><span><?= e(__('Objet *')) ?></span><input name="subject" value="<?= e($mailOld['subject']) ?>" maxlength="200" required></label>
    <div class="field"><span class="field__label"><?= e(__('Message *')) ?></span>
      <?= View::partial('partials/editor', ['name' => 'body', 'value' => $mailOld['body']]) ?></div>
    <fieldset class="field">
      <legend><?= e(__('Destinataires')) ?></legend>
      <div class="checks">
        <label class="check"><input type="checkbox" name="groups[]" value="confirmed" <?= in_array('confirmed', $mailOld['groups'], true) ? 'checked' : '' ?>> <?= e(__('Inscrits confirmés (%d)', $e['confirmed_count'])) ?></label>
        <label class="check"><input type="checkbox" name="groups[]" value="pending" <?= in_array('pending', $mailOld['groups'], true) ? 'checked' : '' ?>> <?= e(__('Demandes en attente (%d)', $pendingCount)) ?></label>
        <label class="check"><input type="checkbox" name="groups[]" value="noresponse" <?= in_array('noresponse', $mailOld['groups'], true) ? 'checked' : '' ?>> <?= e(__('Invités sans réponse (%d)', count($nonResponders))) ?></label>
      </div>
      <?php if ($filterChoices): ?>
        <label class="field qfilter"><span><?= e(__('Parmi les inscrits et demandes cochés, seulement ceux ayant répondu (optionnel)')) ?></span>
          <select name="answer_filter">
            <option value=""><?= e(__('— Tous, sans condition de réponse —')) ?></option>
            <?php foreach ($filterChoices as $fk => $fl): ?><option value="<?= e($fk) ?>"<?= $mailOld['answer_filter'] === $fk ? ' selected' : '' ?>><?= e($fl) ?></option><?php endforeach; ?>
          </select></label>
      <?php endif; ?>
    </fieldset>
    <div class="grid2">
      <label class="field"><span><?= e(__('Autres adresses (une par ligne)')) ?></span><textarea name="emails" rows="4"><?= e($mailOld['emails']) ?></textarea></label>
      <label class="field"><span><?= e(__('… et/ou fichier texte (une adresse par ligne)')) ?></span><input type="file" name="emails_file" accept=".txt,.csv,text/plain"></label>
    </div>
    <p class="hint"><?= e($e['language'] === 'fr' ? __("Le gabarit du message (en-tête, bouton, pied de page) est rédigé en français, langue de l'évènement.") : __("Le gabarit du message (en-tête, bouton, pied de page) est rédigé en anglais, langue de l'évènement.")) ?></p>
    <button class="btn btn--primary" type="submit"><?= e(__('Envoyer le message')) ?></button>
  </form>
</section>

<?php elseif ($tab === 'registrations'): ?>
<?php
$colFields = array_values(array_filter($inputs, static fn($f) => in_array($f['id'], $answerCols, true)));
$hasAnswers = $inputs && $registrations;
?>
<?php if ($summary && $registrations): ?>
<section class="card answersum">
  <h2><?= e(__('Réponses')) ?></h2>
  <div class="answersum__grid">
  <?php foreach ($summary as $sm): ?>
    <div class="answersum__item">
      <h3><?= e($sm['field']['label_fr']) ?></h3>
      <table class="table table--compact">
        <thead><tr><th><?= e(__('Réponse')) ?></th><th class="num"><?= e(__('Confirmées')) ?></th><th class="num"><?= e(__('En attente')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($sm['rows'] as $row): ?>
          <tr><td><?= e($row['label']) ?></td><td class="num"><strong><?= $row['confirmed'] ?></strong></td><td class="num"><?= $row['pending'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<section class="card card--flush">
  <div class="cardhead">
    <h2><?= e(__('Inscriptions et demandes')) ?></h2>
    <a class="btn btn--secondary btn--sm" href="<?= e($base . '/export') ?>"><?= e(__('Exporter en CSV')) ?></a>
  </div>
  <?php if ($hasAnswers): ?>
  <form method="get" action="<?= e($base) ?>" class="answercols" data-autosubmit>
    <input type="hidden" name="tab" value="registrations">
    <span><?= e(__('Afficher en colonnes :')) ?></span>
    <?php for ($i = 0; $i < 2; $i++): ?>
      <label class="sr-only" for="cols-<?= $i ?>"><?= e(__('Question affichée en colonne n° %d', $i + 1)) ?></label>
      <select name="cols[]" id="cols-<?= $i ?>">
        <option value=""><?= e(__('— aucune question —')) ?></option>
        <?php foreach ($inputs as $f): ?><option value="<?= $f['id'] ?>"<?= ($answerCols[$i] ?? 0) === $f['id'] ? ' selected' : '' ?>><?= e($f['label_fr']) ?></option><?php endforeach; ?>
      </select>
    <?php endfor; ?>
    <noscript><button class="btn btn--secondary btn--sm" type="submit"><?= e(__('Afficher')) ?></button></noscript>
  </form>
  <?php endif; ?>
  <?php if (!$registrations): ?>
    <p class="muted pad"><?= e(__('Aucune inscription pour le moment.')) ?></p>
  <?php else: ?>
  <div class="tablewrap">
  <table class="table" data-sortable>
    <thead><tr>
      <th data-sort="text"><?= e(__('Nom')) ?></th><th data-sort="text"><?= e(__('Prénom')) ?></th><th data-sort="text"><?= e(__('Unité')) ?></th><th data-sort="text"><?= e(__('Adresse e-mail')) ?></th>
      <?php foreach ($colFields as $cf): ?><th data-sort="text"><?= e($cf['label_fr']) ?></th><?php endforeach; ?>
      <th data-sort="text"><?= e(__('Statut')) ?></th><th data-sort="text"><?= e(__('Date de la demande')) ?></th><th class="nosort"><span class="sr-only"><?= e(__('Actions')) ?></span></th>
    </tr></thead>
    <tbody>
    <?php foreach ($registrations as $r): $ra = $base . '/registrations/' . $r['id']; $who = $r['first_name'] . ' ' . $r['last_name']; ?>
      <tr>
        <td><strong><?= e($r['last_name']) ?></strong></td>
        <td><?= e($r['first_name']) ?></td>
        <td><?= e($r['unit']) ?></td>
        <td><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
        <?php foreach ($colFields as $cf): ?><td><?= e($answers[(int) $r['id']][$cf['id']]['display'] ?? '') ?></td><?php endforeach; ?>
        <td data-value="<?= e($r['status']) ?>"><?= $r['status'] === 'confirmed' ? '<span class="badge badge--online">' . e(__('Confirmée')) . '</span>' : '<span class="badge badge--warn">' . e(__('En attente')) . '</span>' ?></td>
        <td data-value="<?= e($r['created_at']) ?>"><?= e(fmt_datetime($r['created_at'])) ?></td>
        <td class="actions">
          <?php if ($hasAnswers): ?><button type="button" class="btn btn--sm btn--ghost" data-answers-toggle="ans-<?= (int) $r['id'] ?>" aria-expanded="false" aria-controls="ans-<?= (int) $r['id'] ?>"><?= e(__('Réponses')) ?></button><?php endif; ?>
          <?php if ($r['status'] === 'pending'): ?>
            <form method="post" action="<?= e($ra . '/confirm') ?>"><?= Csrf::field() ?><button class="btn btn--sm btn--primary" type="submit"><?= e(__('Confirmer')) ?></button></form>
          <?php elseif ($e['validation_mode'] === 'creator'): ?>
            <form method="post" action="<?= e($ra . '/unconfirm') ?>"><?= Csrf::field() ?><button class="btn btn--sm btn--secondary" type="submit"><?= e(__('Dé-confirmer')) ?></button></form>
          <?php endif; ?>
          <form method="post" action="<?= e($ra . '/delete') ?>" data-confirm="<?= e(__("Supprimer l'inscription de %s ?", $who)) ?>"><?= Csrf::field() ?><button class="btn btn--sm btn--danger" type="submit"><?= e(__('Supprimer')) ?></button></form>
        </td>
      </tr>
      <?php if ($hasAnswers): ?>
      <tr class="answersrow" id="ans-<?= (int) $r['id'] ?>" data-detail-row hidden>
        <td colspan="<?= 7 + count($colFields) ?>">
          <dl class="answerslist">
          <?php $any = false; foreach ($inputs as $f): $a = $answers[(int) $r['id']][$f['id']] ?? null; if (!$a) { continue; } $any = true; ?>
            <div><dt><?= e($f['label_fr']) ?></dt><dd><?= nl2br(e($a['display'])) ?></dd></div>
          <?php endforeach; ?>
          <?php if (!$any): ?><div><dd class="muted"><?= e(__('Aucune réponse aux questions du formulaire.')) ?></dd></div><?php endif; ?>
          </dl>
        </td>
      </tr>
      <?php endif; ?>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'noresponse'): ?>
<section class="card card--flush">
  <div class="cardhead">
    <h2><?= e(__('Invités sans réponse')) ?></h2>
    <?php if ($nonResponders && $e['is_published']): ?>
    <form method="post" action="<?= e($base . '/invite') ?>" data-confirm="<?= e(__("Renvoyer l'invitation aux %d invité(s) sans réponse ?", count($nonResponders))) ?>" data-busy="<?= e(__('Relance en cours…')) ?>">
      <?= Csrf::field() ?><input type="hidden" name="emails" value="<?= e(implode("\n", array_column($nonResponders, 'email'))) ?>">
      <button class="btn btn--secondary btn--sm" type="submit"><?= e(__('Relancer tous')) ?></button></form>
    <?php endif; ?>
  </div>
  <p class="muted pad"><?= e(__("Personnes ayant reçu une invitation, sans inscription ni demande d'inscription.")) ?></p>
  <?php if ($nonResponders): ?>
  <div class="tablewrap">
  <table class="table" data-sortable>
    <thead><tr><th data-sort="text"><?= e(__('Adresse e-mail')) ?></th><th data-sort="text"><?= e(__('Première invitation')) ?></th><th data-sort="text"><?= e(__('Dernier envoi')) ?></th><th data-sort="num" class="num"><?= e(__('Envois')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($nonResponders as $n): ?>
      <tr><td><?= e($n['email']) ?></td>
        <td data-value="<?= e($n['first_sent_at']) ?>"><?= e(fmt_datetime($n['first_sent_at'])) ?></td>
        <td data-value="<?= e($n['last_sent_at']) ?>"><?= e(fmt_datetime($n['last_sent_at'])) ?></td>
        <td class="num"><?= (int) $n['send_count'] ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'sharing'): ?>
<div class="layout2">
<section class="card card--flush">
  <div class="cardhead"><h2><?= e(__("Créateurs de l'évènement")) ?></h2></div>
  <ul class="people">
    <?php foreach ($creators as $c): ?>
      <li class="people__item">
        <span class="avatar avatar--dark"><?= e(mb_strtoupper(mb_substr($c['first_name'], 0, 1) . mb_substr($c['last_name'], 0, 1))) ?></span>
        <span class="people__name"><?= e($c['first_name'] . ' ' . $c['last_name']) ?><small><?= e($c['email']) ?></small></span>
        <?php if (count($creators) > 1): ?>
        <form method="post" action="<?= e($base . '/creators/' . $c['id'] . '/remove') ?>" data-confirm="<?= e(__("Retirer %s des Créateurs de l'évènement ?", $c['first_name'] . ' ' . $c['last_name'])) ?>">
          <?= Csrf::field() ?><button class="btn btn--sm btn--ghost" type="submit"><?= e(__('Retirer')) ?></button></form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<aside class="card">
  <h2><?= e(__("Partager l'évènement")) ?></h2>
  <p class="muted"><?= e(__('Le compte ajouté obtient les mêmes droits que vous sur cet évènement. Vous conservez les vôtres.')) ?></p>
  <?php if ($candidates): ?>
  <form method="post" action="<?= e($base . '/creators') ?>" class="form">
    <?= Csrf::field() ?>
    <label class="field"><span><?= e(__('Compte')) ?></span><select name="user_id" required>
      <?php foreach ($candidates as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['last_name'] . ' ' . $c['first_name'] . ' — ' . $c['email']) ?></option><?php endforeach; ?>
    </select></label>
    <button class="btn btn--primary btn--block" type="submit"><?= e(__('Ajouter comme Créateur')) ?></button>
  </form>
  <?php else: ?><p class="muted"><?= e(__('Tous les comptes sont déjà Créateurs de cet évènement.')) ?></p><?php endif; ?>
</aside>
</div>
<?php endif; ?>
