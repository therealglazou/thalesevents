<?php $title = 'Évènements'; ?>
<div class="pagehead">
  <div>
    <p class="eyebrow"><?= $scopeAll ? 'Tous les Créateurs' : 'Mes évènements' ?></p>
    <h1>Évènements</h1>
  </div>
  <div class="pagehead__actions">
    <?php if (Auth::isAdmin()): ?>
      <div class="segmented" role="group" aria-label="Périmètre">
        <a class="segmented__item<?= $scopeAll ? ' is-active' : '' ?>" href="<?= e(url('events', ['scope' => 'all'])) ?>">Tous</a>
        <a class="segmented__item<?= !$scopeAll ? ' is-active' : '' ?>" href="<?= e(url('events', ['scope' => 'mine'])) ?>">Les miens</a>
      </div>
    <?php endif; ?>
    <a class="btn btn--primary" href="<?= e(url('events/new')) ?>">+ Nouvel évènement</a>
  </div>
</div>

<?php if (!$events): ?>
  <section class="card empty">
    <h2>Aucun évènement pour le moment</h2>
    <p class="muted">Créez votre premier séminaire ou webinar : il apparaîtra ici avec ses inscriptions et sa capacité restante.</p>
    <a class="btn btn--primary" href="<?= e(url('events/new')) ?>">Créer un évènement</a>
  </section>
<?php else: ?>
<section class="card card--flush">
  <div class="tablewrap">
  <table class="table table--events" data-sortable>
    <thead><tr>
      <th data-sort="text">Titre</th>
      <th data-sort="text">Première date</th>
      <th data-sort="num" class="num">Inscrits</th>
      <th data-sort="num" class="num">Demandes non confirmées</th>
      <th data-sort="num" class="num">Capacité restante</th>
      <th data-sort="text">Créé le</th>
    </tr></thead>
    <tbody>
    <?php foreach ($events as $ev): ?>
      <tr data-href="<?= e(url('events/' . $ev['id'])) ?>">
        <td data-value="<?= e(mb_strtolower(EventRepo::title($ev, 'fr'))) ?>">
          <a class="rowlink" href="<?= e(url('events/' . $ev['id'])) ?>"><?= e(EventRepo::title($ev, 'fr')) ?></a>
          <div class="tags">
            <span class="badge badge--light"><?= e(I18n::t($ev['type'], 'fr')) ?></span>
            <?php if ($ev['is_published']): ?><span class="badge badge--online">En ligne</span><?php else: ?><span class="badge badge--draft">Hors ligne</span><?php endif; ?>
            <?php if ($ev['deadline_passed']): ?><span class="badge badge--muted">Inscriptions closes</span><?php endif; ?>
          </div>
        </td>
        <td data-value="<?= e($ev['first_date'] ?? '') ?>"><?= $ev['first_date'] ? e(fmt_datetime($ev['first_date'])) : '—' ?></td>
        <td class="num" data-value="<?= $ev['confirmed_count'] ?>"><?= $ev['confirmed_count'] ?></td>
        <td class="num" data-value="<?= $ev['pending_count'] ?>"><?php if ($ev['pending_count']): ?><span class="pill pill--warn"><?= $ev['pending_count'] ?></span><?php else: ?>0<?php endif; ?></td>
        <td class="num" data-value="<?= $ev['remaining'] ?? 999999999 ?>"><?= $ev['capacity'] ? $ev['remaining'] . ' / ' . $ev['capacity'] : '<span class="muted">Illimitée</span>' ?></td>
        <td data-value="<?= e($ev['created_at']) ?>"><?= e(fmt_datetime($ev['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php endif; ?>
