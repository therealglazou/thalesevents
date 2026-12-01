<?php
$title = __('Évènements');
$L = Lang::current();
?>
<?php if ($accountRequests !== null): ?>
<section class="card card--flush requests" aria-labelledby="requests-title">
  <div class="cardhead">
    <h2 id="requests-title"><?= e(__('Demandes de compte Créateur')) ?><?php if ($accountRequests): ?> <span class="pill pill--warn"><?= count($accountRequests) ?></span><?php endif; ?></h2>
  </div>
  <?php if (!$accountRequests): ?>
    <p class="muted requests__empty"><?= e(__('Aucune demande de compte en attente.')) ?></p>
  <?php else: ?>
  <div class="tablewrap">
  <table class="table" data-sortable>
    <thead><tr>
      <th data-sort="text"><?= e(__('Nom')) ?></th><th data-sort="text"><?= e(__('Prénom')) ?></th><th data-sort="text"><?= e(__('Adresse e-mail')) ?></th>
      <th data-sort="text"><?= e(__('Date de la demande')) ?></th><th class="nosort"><span class="sr-only"><?= e(__('Actions')) ?></span></th>
    </tr></thead>
    <tbody>
    <?php foreach ($accountRequests as $ar): $who = $ar['first_name'] . ' ' . $ar['last_name']; ?>
      <tr>
        <td><strong><?= e($ar['last_name']) ?></strong></td>
        <td><?= e($ar['first_name']) ?></td>
        <td><?= e($ar['email']) ?></td>
        <td data-value="<?= e($ar['created_at']) ?>"><?= e(fmt_datetime($ar['created_at'])) ?></td>
        <td class="actions">
          <form method="post" action="<?= e(url('admin/account-requests/' . $ar['id'] . '/accept')) ?>" data-confirm="<?= e(__('Créer le compte Créateur de %s (%s) ?', $who, $ar['email'])) ?>"><?= Csrf::field() ?>
            <button class="btn btn--sm btn--primary" type="submit"><?= e(__('Accepter')) ?></button></form>
          <form method="post" action="<?= e(url('admin/account-requests/' . $ar['id'] . '/refuse')) ?>" data-confirm="<?= e(__('Refuser définitivement la demande de %s ?', $who)) ?>"><?= Csrf::field() ?>
            <button class="btn btn--sm btn--danger" type="submit"><?= e(__('Refuser')) ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php
// Les deux sélecteurs se combinent : chaque lien conserve la valeur de l'autre
$scopeParam = Auth::isAdmin() ? ['scope' => $scopeAll ? 'all' : 'mine'] : [];
$periodParam = $period === 'past' ? ['period' => 'past'] : [];
?>
<div class="pagehead">
  <div>
    <p class="eyebrow"><?= e($scopeAll ? __('Tous les Créateurs') : __('Mes évènements')) ?></p>
    <h1><?= e(__('Évènements')) ?></h1>
  </div>
  <div class="pagehead__actions">
    <div class="segmented" role="group" aria-label="<?= e(__('Période')) ?>">
      <a class="segmented__item<?= $period === 'active' ? ' is-active' : '' ?>" href="<?= e(url('events', $scopeParam)) ?>"<?= $period === 'active' ? ' aria-current="page"' : '' ?>><?= e(__('Actifs')) ?> <span class="segmented__count"><?= $activeCount ?></span></a>
      <a class="segmented__item<?= $period === 'past' ? ' is-active' : '' ?>" href="<?= e(url('events', $scopeParam + ['period' => 'past'])) ?>"<?= $period === 'past' ? ' aria-current="page"' : '' ?>><?= e(__('Passés')) ?> <span class="segmented__count"><?= $pastCount ?></span></a>
    </div>
    <?php if (Auth::isAdmin()): ?>
      <div class="segmented" role="group" aria-label="<?= e(__('Périmètre')) ?>">
        <a class="segmented__item<?= $scopeAll ? ' is-active' : '' ?>" href="<?= e(url('events', ['scope' => 'all'] + $periodParam)) ?>"><?= e(__('Tous')) ?></a>
        <a class="segmented__item<?= !$scopeAll ? ' is-active' : '' ?>" href="<?= e(url('events', ['scope' => 'mine'] + $periodParam)) ?>"><?= e(__('Les miens')) ?></a>
      </div>
    <?php endif; ?>
    <a class="btn btn--primary" href="<?= e(url('events/new')) ?>">+ <?= e(__('Nouvel évènement')) ?></a>
  </div>
</div>

<?php if (!$activeCount && !$pastCount): ?>
  <section class="card empty">
    <h2><?= e(__('Aucun évènement pour le moment')) ?></h2>
    <p class="muted"><?= e(__('Créez votre premier séminaire ou webinar : il apparaîtra ici avec ses inscriptions et sa capacité restante.')) ?></p>
    <a class="btn btn--primary" href="<?= e(url('events/new')) ?>"><?= e(__('Créer un évènement')) ?></a>
  </section>
<?php else: ?>
<section class="eventgroup" id="<?= $period === 'past' ? 'past-events' : 'active-events' ?>">
  <p class="eventgroup__hint muted small"><?= e($period === 'past'
      ? __('Évènements dont toutes les dates sont terminées — du plus récent au plus ancien.')
      : __('Évènements dont au moins une date est en cours ou à venir — du plus proche au plus lointain.')) ?></p>
  <?php if ($events): ?>
    <?= View::partial('events/_table', ['events' => $events, 'past' => $period === 'past']) ?>
  <?php else: ?>
    <div class="card"><p class="muted eventgroup__empty"><?= e($period === 'past' ? __('Aucun évènement passé.') : __('Aucun évènement actif.')) ?></p></div>
  <?php endif; ?>
</section>
<?php endif; ?>
