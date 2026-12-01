<?php
$title = EventRepo::title($e, 'fr');
$base = url('events/' . $e['id']);
$tabUrl = static fn(string $t) => url('events/' . $e['id'], ['tab' => $t]);
$publicUrl = EventRepo::publicUrl($e);
$pendingCount = $e['pending_count'];
$tabsDef = [
    'details'       => 'Détails',
    'invitations'   => 'Invitations',
    'communication' => 'Communication',
    'registrations' => 'Inscriptions <span class="count">' . ($e['confirmed_count'] + $pendingCount) . '</span>',
    'noresponse'    => 'Sans réponse <span class="count">' . count($nonResponders) . '</span>',
    'sharing'       => 'Créateurs <span class="count">' . count($creators) . '</span>',
];
$mailOld = $mailOld ?? ['subject' => '', 'body' => '', 'emails' => '', 'groups' => []];
?>
<div class="eventhead">
  <div class="eventhead__main">
    <p class="eyebrow"><a href="<?= e(url('events')) ?>">Évènements</a></p>
    <h1><?= e($title) ?></h1>
    <div class="tags">
      <span class="badge badge--navy"><?= e(I18n::t($e['type'], 'fr')) ?></span>
      <span class="badge badge--light"><?= e(I18n::t($e['format'], 'fr')) ?></span>
      <span class="badge badge--light"><?= $e['validation_mode'] === 'creator' ? 'Validation par un Créateur' : 'Sans validation' ?></span>
      <span class="badge badge--light">Invitation <?= $e['invitation_type'] === 'restricted' ? 'restreinte' : 'ouverte' ?></span>
      <?php if ($e['is_published']): ?><span class="badge badge--online">En ligne</span><?php else: ?><span class="badge badge--draft">Hors ligne</span><?php endif; ?>
    </div>
  </div>
  <div class="eventhead__publish">
    <?php if ($e['is_published']): ?>
      <div class="copyfield">
        <input type="text" readonly value="<?= e($publicUrl) ?>" aria-label="Adresse de la page d'inscription" data-copy-source>
        <button type="button" class="btn btn--secondary btn--sm" data-copy>Copier</button>
        <a class="btn btn--secondary btn--sm" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener">Ouvrir</a>
      </div>
      <form method="post" action="<?= e($base . '/unpublish') ?>" data-confirm="Annuler la mise en ligne ? La page d'inscription ne sera plus accessible."><?= Csrf::field() ?>
        <button class="btn btn--ghost btn--sm" type="submit">Annuler la mise en ligne</button></form>
    <?php else: ?>
      <p class="muted small">La page d'inscription n'est pas accessible au public.</p>
      <form method="post" action="<?= e($base . '/publish') ?>"><?= Csrf::field() ?>
        <button class="btn btn--accent" type="submit">Mettre en ligne</button></form>
    <?php endif; ?>
  </div>
</div>

<div class="stats">
  <?php if ($e['capacity']): ?>
  <div class="stat stat--primary">
    <span class="stat__label">Capacité restante</span>
    <span class="stat__value"><?= $e['remaining'] ?><small> / <?= $e['capacity'] ?></small></span>
    <span class="meter"><span class="meter__bar" data-width="<?= round(100 * ($e['capacity'] - $e['remaining']) / max(1, $e['capacity'])) ?>"></span></span>
  </div>
  <?php endif; ?>
  <div class="stat"><span class="stat__label">Inscrits confirmés</span><span class="stat__value"><?= $e['confirmed_count'] ?></span></div>
  <div class="stat<?= $pendingCount ? ' stat--warn' : '' ?>"><span class="stat__label">Demandes à traiter</span><span class="stat__value"><?= $pendingCount ?></span></div>
  <div class="stat"><span class="stat__label">Invitations envoyées</span><span class="stat__value"><?= $invitedCount ?></span></div>
  <div class="stat"><span class="stat__label">Clôture des inscriptions</span><span class="stat__value stat__value--sm"><?= e(fmt_datetime($e['registration_deadline'])) ?></span>
    <?php if ($e['deadline_passed']): ?><span class="badge badge--muted">Close</span><?php endif; ?></div>
</div>

<nav class="tabs" aria-label="Sections de l'évènement">
  <?php foreach ($tabsDef as $k => $label): ?>
    <a class="tabs__tab<?= $tab === $k ? ' is-active' : '' ?>" href="<?= e($tabUrl($k)) ?>"><?= $label ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'details'): ?>
<section class="card">
  <?= View::partial('events/_form', [
      'e' => $formE ?? $e, 'dates' => $formDates ?? $dates, 'allowed' => $formAllowed ?? $allowed, 'errors' => $errors,
      'action' => $base, 'submit' => 'Enregistrer les modifications', 'cancel' => null]) ?>
</section>
<section class="card card--danger">
  <h2>Supprimer l'évènement</h2>
  <p class="muted">Supprime définitivement l'évènement, ses inscriptions et son historique d'invitations.</p>
  <form method="post" action="<?= e($base . '/delete') ?>" data-confirm="Supprimer définitivement cet évènement et toutes ses inscriptions ?"><?= Csrf::field() ?>
    <button class="btn btn--danger" type="submit">Supprimer l'évènement</button></form>
</section>

<?php elseif ($tab === 'invitations'): ?>
<div class="layout2">
<section class="card">
  <h2>Envoyer des invitations</h2>
  <?php if (!$e['is_published']): ?>
    <div class="alert alert--warning">L'évènement est hors ligne : mettez-le en ligne pour que le lien d'inscription contenu dans l'invitation soit actif.</div>
  <?php endif; ?>
  <p class="muted">Chaque destinataire reçoit un e-mail personnel <?= $e['language'] === 'fr' ? 'en français' : 'en anglais' ?> (langue de l'évènement) avec toutes les informations essentielles et le lien d'inscription.
    <?php if ($e['invitation_type'] === 'restricted'): ?>Les adresses invitées sont ajoutées à la liste des adresses autorisées.<?php endif; ?></p>
  <form method="post" action="<?= e($base . '/invite') ?>" enctype="multipart/form-data" class="form" data-busy="Envoi des invitations en cours…">
    <?= Csrf::field() ?>
    <label class="field"><span>Adresses e-mail (une par ligne, ou séparées par des virgules)</span>
      <textarea name="emails" rows="8" placeholder="prenom.nom@thalesgroup.com"></textarea></label>
    <label class="field"><span>… et/ou fichier texte (une adresse par ligne)</span>
      <input type="file" name="emails_file" accept=".txt,.csv,text/plain"></label>
    <button class="btn btn--primary" type="submit" <?= $e['is_published'] ? '' : 'disabled' ?>>Envoyer les invitations</button>
  </form>
</section>
<aside class="card">
  <h2>Aperçu</h2>
  <p class="muted">Visualisez l'invitation telle qu'elle sera reçue.</p>
  <a class="btn btn--secondary btn--block" href="<?= e($base . '/preview') ?>" target="_blank" rel="noopener">Ouvrir l'aperçu de l'invitation</a>
  <h3>Bilan</h3>
  <ul class="kv">
    <li><span>Personnes invitées</span><strong><?= $invitedCount ?></strong></li>
    <li><span>Sans réponse</span><strong><?= count($nonResponders) ?></strong></li>
    <li><span>Inscriptions et demandes</span><strong><?= $e['confirmed_count'] + $pendingCount ?></strong></li>
  </ul>
</aside>
</div>

<?php elseif ($tab === 'communication'): ?>
<section class="card">
  <h2>Envoyer un message</h2>
  <p class="muted">Message libre, indépendant des invitations (informations pratiques, rappel, changement de salle…).</p>
  <form method="post" action="<?= e($base . '/mail') ?>" enctype="multipart/form-data" class="form" data-busy="Envoi du message en cours…">
    <?= Csrf::field() ?>
    <label class="field"><span>Objet *</span><input name="subject" value="<?= e($mailOld['subject']) ?>" maxlength="200" required></label>
    <div class="field"><span class="field__label">Message *</span>
      <?= View::partial('partials/editor', ['name' => 'body', 'value' => $mailOld['body']]) ?></div>
    <fieldset class="field">
      <legend>Destinataires</legend>
      <div class="checks">
        <label class="check"><input type="checkbox" name="groups[]" value="confirmed" <?= in_array('confirmed', $mailOld['groups'], true) ? 'checked' : '' ?>> Inscrits confirmés (<?= $e['confirmed_count'] ?>)</label>
        <label class="check"><input type="checkbox" name="groups[]" value="pending" <?= in_array('pending', $mailOld['groups'], true) ? 'checked' : '' ?>> Demandes en attente (<?= $pendingCount ?>)</label>
        <label class="check"><input type="checkbox" name="groups[]" value="noresponse" <?= in_array('noresponse', $mailOld['groups'], true) ? 'checked' : '' ?>> Invités sans réponse (<?= count($nonResponders) ?>)</label>
      </div>
    </fieldset>
    <div class="grid2">
      <label class="field"><span>Autres adresses (une par ligne)</span><textarea name="emails" rows="4"><?= e($mailOld['emails']) ?></textarea></label>
      <label class="field"><span>… et/ou fichier texte (une adresse par ligne)</span><input type="file" name="emails_file" accept=".txt,.csv,text/plain"></label>
    </div>
    <button class="btn btn--primary" type="submit">Envoyer le message</button>
  </form>
</section>

<?php elseif ($tab === 'registrations'): ?>
<section class="card card--flush">
  <div class="cardhead">
    <h2>Inscriptions et demandes</h2>
    <a class="btn btn--secondary btn--sm" href="<?= e($base . '/export') ?>">Exporter en CSV</a>
  </div>
  <?php if (!$registrations): ?>
    <p class="muted pad">Aucune inscription pour le moment.</p>
  <?php else: ?>
  <div class="tablewrap">
  <table class="table" data-sortable>
    <thead><tr>
      <th data-sort="text">Nom</th><th data-sort="text">Prénom</th><th data-sort="text">Unité</th><th data-sort="text">Adresse e-mail</th>
      <th data-sort="text">Statut</th><th data-sort="text">Date de la demande</th><th class="nosort"><span class="sr-only">Actions</span></th>
    </tr></thead>
    <tbody>
    <?php foreach ($registrations as $r): $ra = $base . '/registrations/' . $r['id']; ?>
      <tr>
        <td><strong><?= e($r['last_name']) ?></strong></td>
        <td><?= e($r['first_name']) ?></td>
        <td><?= e($r['unit']) ?></td>
        <td><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
        <td data-value="<?= e($r['status']) ?>"><?= $r['status'] === 'confirmed' ? '<span class="badge badge--online">Confirmée</span>' : '<span class="badge badge--warn">En attente</span>' ?></td>
        <td data-value="<?= e($r['created_at']) ?>"><?= e(fmt_datetime($r['created_at'])) ?></td>
        <td class="actions">
          <?php if ($r['status'] === 'pending'): ?>
            <form method="post" action="<?= e($ra . '/confirm') ?>"><?= Csrf::field() ?><button class="btn btn--sm btn--primary" type="submit">Confirmer</button></form>
          <?php elseif ($e['validation_mode'] === 'creator'): ?>
            <form method="post" action="<?= e($ra . '/unconfirm') ?>"><?= Csrf::field() ?><button class="btn btn--sm btn--secondary" type="submit">Dé-confirmer</button></form>
          <?php endif; ?>
          <form method="post" action="<?= e($ra . '/delete') ?>" data-confirm="Supprimer l'inscription de <?= e($r['first_name'] . ' ' . $r['last_name']) ?> ?"><?= Csrf::field() ?><button class="btn btn--sm btn--danger" type="submit">Supprimer</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>

<?php elseif ($tab === 'noresponse'): ?>
<section class="card card--flush">
  <div class="cardhead">
    <h2>Invités sans réponse</h2>
    <?php if ($nonResponders && $e['is_published']): ?>
    <form method="post" action="<?= e($base . '/invite') ?>" data-confirm="Renvoyer l'invitation aux <?= count($nonResponders) ?> invité(s) sans réponse ?" data-busy="Relance en cours…">
      <?= Csrf::field() ?><input type="hidden" name="emails" value="<?= e(implode("\n", array_column($nonResponders, 'email'))) ?>">
      <button class="btn btn--secondary btn--sm" type="submit">Relancer tous</button></form>
    <?php endif; ?>
  </div>
  <p class="muted pad">Personnes ayant reçu une invitation, sans inscription ni demande d'inscription.</p>
  <?php if ($nonResponders): ?>
  <div class="tablewrap">
  <table class="table" data-sortable>
    <thead><tr><th data-sort="text">Adresse e-mail</th><th data-sort="text">Première invitation</th><th data-sort="text">Dernier envoi</th><th data-sort="num" class="num">Envois</th></tr></thead>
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
  <div class="cardhead"><h2>Créateurs de l'évènement</h2></div>
  <ul class="people">
    <?php foreach ($creators as $c): ?>
      <li class="people__item">
        <span class="avatar avatar--dark"><?= e(mb_strtoupper(mb_substr($c['first_name'], 0, 1) . mb_substr($c['last_name'], 0, 1))) ?></span>
        <span class="people__name"><?= e($c['first_name'] . ' ' . $c['last_name']) ?><small><?= e($c['email']) ?></small></span>
        <?php if (count($creators) > 1): ?>
        <form method="post" action="<?= e($base . '/creators/' . $c['id'] . '/remove') ?>" data-confirm="Retirer <?= e($c['first_name'] . ' ' . $c['last_name']) ?> des Créateurs de l'évènement ?">
          <?= Csrf::field() ?><button class="btn btn--sm btn--ghost" type="submit">Retirer</button></form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<aside class="card">
  <h2>Partager l'évènement</h2>
  <p class="muted">Le compte ajouté obtient les mêmes droits que vous sur cet évènement. Vous conservez les vôtres.</p>
  <?php if ($candidates): ?>
  <form method="post" action="<?= e($base . '/creators') ?>" class="form">
    <?= Csrf::field() ?>
    <label class="field"><span>Compte</span><select name="user_id" required>
      <?php foreach ($candidates as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['last_name'] . ' ' . $c['first_name'] . ' — ' . $c['email']) ?></option><?php endforeach; ?>
    </select></label>
    <button class="btn btn--primary btn--block" type="submit">Ajouter comme Créateur</button>
  </form>
  <?php else: ?><p class="muted">Tous les comptes sont déjà Créateurs de cet évènement.</p><?php endif; ?>
</aside>
</div>
<?php endif; ?>
