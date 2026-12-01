<?php $title = __('Comptes'); ?>
<div class="pagehead">
  <div><p class="eyebrow"><?= e(__('Administration')) ?></p><h1><?= e(__('Comptes')) ?></h1></div>
  <a class="btn btn--primary" href="<?= e(url('admin/users/new')) ?>">+ <?= e(__('Nouveau compte')) ?></a>
</div>
<section class="card card--flush">
  <div class="tablewrap">
  <table class="table" data-sortable>
    <thead><tr>
      <th data-sort="text"><?= e(__('Nom')) ?></th><th data-sort="text"><?= e(__('Prénom')) ?></th><th data-sort="text"><?= e(__('Adresse e-mail')) ?></th>
      <th data-sort="text"><?= e(__('Profil')) ?></th><th data-sort="num"><?= e(__('Évènements')) ?></th><th data-sort="text"><?= e(__('Créé le')) ?></th><th class="nosort"><span class="sr-only"><?= e(__('Actions')) ?></span></th>
    </tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><strong><?= e($u['last_name']) ?></strong></td>
        <td><?= e($u['first_name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><span class="badge <?= $u['role'] === 'admin' ? 'badge--navy' : 'badge--light' ?>"><?= e($u['role'] === 'admin' ? __('Administrateur') : __('Créateur')) ?></span></td>
        <td class="num"><?= (int) $u['event_count'] ?></td>
        <td data-value="<?= e($u['created_at']) ?>"><?= e(fmt_datetime($u['created_at'])) ?></td>
        <td class="actions">
          <a class="btn btn--sm btn--secondary" href="<?= e(url('admin/users/' . $u['id'])) ?>"><?= e(__('Modifier')) ?></a>
          <?php if ((int) $u['id'] !== Auth::id()): ?>
          <form method="post" action="<?= e(url('admin/users/' . $u['id'] . '/delete')) ?>" data-confirm="<?= e(__('Supprimer définitivement le compte %s ?', $u['email'])) ?>">
            <?= Csrf::field() ?><button class="btn btn--sm btn--danger" type="submit"><?= e(__('Supprimer')) ?></button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
