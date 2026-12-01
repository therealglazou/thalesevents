<?php
$title = __('Évènements');
$L = Lang::current();
?>
<div class="pagehead">
  <div>
    <p class="eyebrow"><?= e($scopeAll ? __('Tous les Créateurs') : __('Mes évènements')) ?></p>
    <h1><?= e(__('Évènements')) ?></h1>
  </div>
  <div class="pagehead__actions">
    <?php if (Auth::isAdmin()): ?>
      <div class="segmented" role="group" aria-label="<?= e(__('Périmètre')) ?>">
        <a class="segmented__item<?= $scopeAll ? ' is-active' : '' ?>" href="<?= e(url('events', ['scope' => 'all'])) ?>"><?= e(__('Tous')) ?></a>
        <a class="segmented__item<?= !$scopeAll ? ' is-active' : '' ?>" href="<?= e(url('events', ['scope' => 'mine'])) ?>"><?= e(__('Les miens')) ?></a>
      </div>
    <?php endif; ?>
    <a class="btn btn--primary" href="<?= e(url('events/new')) ?>">+ <?= e(__('Nouvel évènement')) ?></a>
  </div>
</div>

<?php if (!$events): ?>
  <section class="card empty">
    <h2><?= e(__('Aucun évènement pour le moment')) ?></h2>
    <p class="muted"><?= e(__('Créez votre premier séminaire ou webinar : il apparaîtra ici avec ses inscriptions et sa capacité restante.')) ?></p>
    <a class="btn btn--primary" href="<?= e(url('events/new')) ?>"><?= e(__('Créer un évènement')) ?></a>
  </section>
<?php else: ?>
<section class="card card--flush">
  <div class="tablewrap">
  <table class="table table--events" data-sortable>
    <thead><tr>
      <th data-sort="text"><?= e(__('Titre')) ?></th>
      <th data-sort="text"><?= e(__('Première date')) ?></th>
      <th data-sort="num" class="num"><?= e(__('Inscrits')) ?></th>
      <th data-sort="num" class="num"><?= e(__('Demandes non confirmées')) ?></th>
      <th data-sort="num" class="num"><?= e(__('Capacité restante')) ?></th>
      <th data-sort="text"><?= e(__('Créé le')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($events as $ev): ?>
      <tr data-href="<?= e(url('events/' . $ev['id'])) ?>">
        <td data-value="<?= e(mb_strtolower(EventRepo::title($ev, $L))) ?>">
          <a class="rowlink" href="<?= e(url('events/' . $ev['id'])) ?>"><?= e(EventRepo::title($ev, $L)) ?></a>
          <div class="tags">
            <span class="badge badge--light"><?= e(I18n::t($ev['type'], $L)) ?></span>
            <?php if ($ev['is_published']): ?><span class="badge badge--online"><?= e(__('En ligne')) ?></span><?php else: ?><span class="badge badge--draft"><?= e(__('Hors ligne')) ?></span><?php endif; ?>
            <?php if ($ev['deadline_passed']): ?><span class="badge badge--muted"><?= e(__('Inscriptions closes')) ?></span><?php endif; ?>
          </div>
        </td>
        <td data-value="<?= e($ev['first_date'] ?? '') ?>"><?= $ev['first_date'] ? e(fmt_datetime($ev['first_date'])) : '—' ?></td>
        <td class="num" data-value="<?= $ev['confirmed_count'] ?>"><?= $ev['confirmed_count'] ?></td>
        <td class="num" data-value="<?= $ev['pending_count'] ?>"><?php if ($ev['pending_count']): ?><span class="pill pill--warn"><?= $ev['pending_count'] ?></span><?php else: ?>0<?php endif; ?></td>
        <td class="num" data-value="<?= $ev['remaining'] ?? 999999999 ?>"><?= $ev['capacity'] ? $ev['remaining'] . ' / ' . $ev['capacity'] : '<span class="muted">' . e(__('Illimitée')) . '</span>' ?></td>
        <td data-value="<?= e($ev['created_at']) ?>"><?= e(fmt_datetime($ev['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php endif; ?>
