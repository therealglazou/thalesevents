<?php
/** Tableau d'évènements (actifs ou passés), triable sur chaque colonne. @var array $events @var bool $past */
$L = Lang::current();
?>
<section class="card card--flush">
  <div class="tablewrap">
  <table class="table table--events<?= $past ? ' table--past' : '' ?>" data-sortable>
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
            <?php if ($past): ?><span class="badge badge--muted"><?= e(__('Terminé')) ?></span>
            <?php elseif ($ev['deadline_passed']): ?><span class="badge badge--muted"><?= e(__('Inscriptions closes')) ?></span><?php endif; ?>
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
