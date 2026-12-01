<?php $title = 'Comptes'; ?>
<div class="pagehead">
  <div><p class="eyebrow">Administration</p><h1>Comptes</h1></div>
  <a class="btn btn--primary" href="<?= e(url('admin/users/new')) ?>">+ Nouveau compte</a>
</div>
<section class="card card--flush">
  <div class="tablewrap">
  <table class="table" data-sortable>
    <thead><tr>
      <th data-sort="text">Nom</th><th data-sort="text">Prénom</th><th data-sort="text">Adresse e-mail</th>
      <th data-sort="text">Profil</th><th data-sort="num">Évènements</th><th data-sort="text">Créé le</th><th class="nosort"><span class="sr-only">Actions</span></th>
    </tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><strong><?= e($u['last_name']) ?></strong></td>
        <td><?= e($u['first_name']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><span class="badge <?= $u['role'] === 'admin' ? 'badge--navy' : 'badge--light' ?>"><?= $u['role'] === 'admin' ? 'Administrateur' : 'Créateur' ?></span></td>
        <td class="num"><?= (int) $u['event_count'] ?></td>
        <td data-value="<?= e($u['created_at']) ?>"><?= e(fmt_datetime($u['created_at'])) ?></td>
        <td class="actions">
          <a class="btn btn--sm btn--secondary" href="<?= e(url('admin/users/' . $u['id'])) ?>">Modifier</a>
          <?php if ((int) $u['id'] !== Auth::id()): ?>
          <form method="post" action="<?= e(url('admin/users/' . $u['id'] . '/delete')) ?>" data-confirm="Supprimer définitivement le compte <?= e($u['email']) ?> ?">
            <?= Csrf::field() ?><button class="btn btn--sm btn--danger" type="submit">Supprimer</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
