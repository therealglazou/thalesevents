<?php
$t = static fn(string $k) => I18n::t($k, $lang);
$title = EventRepo::title($e, $lang);
$langSwitch = EventRepo::publicUrl($e);
$location = EventRepo::field($e, 'location', $lang);
$authority = EventRepo::field($e, 'authority', $lang);
$description = EventRepo::field($e, 'description', $lang);
$full = $e['capacity'] && $e['remaining'] <= 0;
$closed = $e['deadline_passed'];
$action = EventRepo::publicUrl($e, $lang);
?>
<article class="pubevent">
  <header class="pubhero">
    <div class="pubhero__inner">
      <?php if ($authority !== ''): ?><p class="pubhero__kicker"><?= e($t('invited_by')) ?> · <?= e($authority) ?></p><?php endif; ?>
      <h1><?= e($title) ?></h1>
      <div class="tags">
        <span class="badge badge--outline"><?= e($t($e['type'])) ?></span>
        <span class="badge badge--outline"><?= e($t($e['format'])) ?></span>
        <span class="badge badge--outline"><?= e($t('lang_' . $e['language'])) ?></span>
      </div>
    </div>
  </header>

  <div class="publayout">
    <div class="publayout__main">
      <section class="card">
        <dl class="facts">
          <div class="facts__item"><dt><?= e($t('dates')) ?></dt><dd>
            <?php foreach ($dates as $d): ?>
              <div class="facts__date"><strong><?= e(ucfirst(fmt_date_long($d['event_date'], $lang))) ?></strong> <span><?= e(fmt_time($d['start_time'], $lang)) ?> – <?= e(fmt_time($d['end_time'], $lang)) ?></span></div>
            <?php endforeach; ?>
          </dd></div>
          <?php if ($location !== ''): ?><div class="facts__item"><dt><?= e($t('location')) ?></dt><dd><?= e($location) ?></dd></div><?php endif; ?>
          <div class="facts__item"><dt><?= e($t('language')) ?></dt><dd><?= e($t('lang_' . $e['language'])) ?></dd></div>
          <div class="facts__item"><dt><?= e($t('deadline')) ?></dt><dd><?= e(fmt_datetime($e['registration_deadline'], $lang)) ?></dd></div>
        </dl>
      </section>
      <?php if ($description !== ''): ?>
      <section class="card richtext"><?= $description /* HTML filtré à l'enregistrement */ ?></section>
      <?php endif; ?>
    </div>

    <aside class="publayout__side">
      <section class="card regcard" id="register">
        <h2><?= e($t('register_title')) ?></h2>
        <?php if ($e['capacity']): ?>
          <div class="seats<?= $full ? ' seats--full' : '' ?>">
            <?php if ($full): ?><strong><?= e($t('full')) ?></strong>
            <?php else: ?><strong><?= (int) $e['remaining'] ?></strong> <?= e($t($e['remaining'] > 1 ? 'seats_left' : 'seat_left')) ?><?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($error): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>

        <?php if ($closed): ?>
          <p class="notice"><?= e($t('closed_msg')) ?></p>
        <?php elseif ($full): ?>
          <p class="notice"><?= e($t('full_msg')) ?></p>
        <?php else: ?>
          <?php if ($e['validation_mode'] === 'creator'): ?><p class="hint"><?= e($t('validation_note')) ?></p><?php endif; ?>
          <?php if ($e['invitation_type'] === 'restricted'): ?><p class="hint"><?= e($t('restricted_note')) ?></p><?php endif; ?>
          <form method="post" action="<?= e($action) ?>" class="form">
            <?= Csrf::field() ?>
            <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="grid2">
              <label class="field"><span><?= e($t('first_name')) ?></span><input name="first_name" value="<?= e($old['first_name'] ?? '') ?>" required maxlength="100" autocomplete="given-name"></label>
              <label class="field"><span><?= e($t('last_name')) ?></span><input name="last_name" value="<?= e($old['last_name'] ?? '') ?>" required maxlength="100" autocomplete="family-name"></label>
            </div>
            <label class="field"><span><?= e($t('unit')) ?></span><input name="unit" value="<?= e($old['unit'] ?? '') ?>" required maxlength="190" autocomplete="organization"></label>
            <label class="field"><span><?= e($t('email')) ?></span><input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required maxlength="190" autocomplete="email"></label>
            <p class="hint small"><?= e($t('required')) ?></p>
            <button class="btn btn--primary btn--block btn--lg" type="submit"><?= e($t($e['validation_mode'] === 'creator' ? 'request' : 'register')) ?></button>
          </form>
        <?php endif; ?>
      </section>
    </aside>
  </div>
</article>
