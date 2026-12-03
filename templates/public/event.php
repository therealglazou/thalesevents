<?php
$t = static fn(string $k) => I18n::t($k, $lang);
$title = EventRepo::title($e, $lang);
$location = EventRepo::field($e, 'location', $lang);
$authority = EventRepo::field($e, 'authority', $lang);
$description = EventRepo::field($e, 'description', $lang);
$full = $e['capacity'] && $e['remaining'] <= 0;
$closed = $e['deadline_passed'];
$action = EventRepo::publicUrl($e);
$banner = EventRepo::bannerUrl($e);
$bannerSize = $banner ? EventRepo::bannerSize($e) : null;
// Onglets : la description (« Présentation ») puis les onglets d'informations, dans l'ordre choisi.
// Un champ anglais vide est remplacé par sa version française.
$tabs = [];
if ($description !== '') {
    $tabs[] = ['title' => $t('overview'), 'html' => $description];
}
foreach ($sections as $sec) {
    $secTitle = $lang === 'en' && $sec['title_en'] !== '' ? $sec['title_en'] : $sec['title_fr'];
    $secBody = $lang === 'en' && (string) $sec['body_en'] !== '' ? (string) $sec['body_en'] : (string) $sec['body_fr'];
    $tabs[] = ['title' => $secTitle, 'html' => $secBody];
}
?>
<article class="pubevent">
<?php
$inBanner = !empty($e['banner_title']);
$heading = static function (bool $dark) use ($authority, $t, $title, $e): void { ?>
      <?php if ($authority !== ''): ?><p class="pubhero__kicker"><?= e($t('invited_by')) ?> · <?= e($authority) ?></p><?php endif; ?>
      <h1><?= e($title) ?></h1>
      <div class="tags">
        <span class="badge <?= $dark ? 'badge--outline' : 'badge--light' ?>"><?= e($t($e['type'])) ?></span>
        <span class="badge <?= $dark ? 'badge--outline' : 'badge--light' ?>"><?= e($t($e['format'])) ?></span>
        <span class="badge <?= $dark ? 'badge--outline' : 'badge--light' ?>"><?= e($t('lang_' . $e['language'])) ?></span>
      </div>
<?php };
?>
  <header class="pubhero<?= $banner ? ' pubhero--image' : '' ?><?= $inBanner ? '' : ' pubhero--bare' ?>"<?= $banner ? ' data-bg="' . e($banner) . '" data-bg-fit' . ($bannerSize ? ' data-bg-size="' . $bannerSize[0] . ' ' . $bannerSize[1] . '"' : '') : '' ?><?= $inBanner ? '' : ' aria-hidden="true"' ?>>
    <?php if ($inBanner): ?><div class="pubhero__inner"><?php $heading(true); ?></div><?php endif; ?>
  </header>

  <div class="publayout">
    <div class="publayout__main">
      <section class="card">
        <?php if (!$inBanner): ?><div class="pubintro"><?php $heading(false); ?></div><?php endif; ?>
        <dl class="facts">
          <div class="facts__item facts__item--dates"><dt><?= e($t('dates')) ?></dt><dd>
            <div class="facts__dates">
            <?php foreach ($dates as $d): ?>
              <div class="facts__date"><strong><?= e(ucfirst(fmt_date_long($d['event_date'], $lang))) ?></strong> <span><?= e(fmt_time($d['start_time'], $lang)) ?> – <?= e(fmt_time($d['end_time'], $lang)) ?></span></div>
            <?php endforeach; ?>
            </div>
            <a class="btn btn--secondary btn--sm calbtn" href="<?= e(url('e/' . $e['public_token'] . '/calendar') . '?lang=' . $lang) ?>" download><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><rect x="1.5" y="2.5" width="13" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M1.5 6.5h13M5 1v3M11 1v3M8 8.5v4M6 10.5h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg><?= e($t('add_to_calendar')) ?></a>
          </dd></div>
          <?php if ($location !== ''): ?><div class="facts__item"><dt><?= e($t('location')) ?></dt><dd><?= e($location) ?></dd></div><?php endif; ?>
          <div class="facts__item"><dt><?= e($t('language')) ?></dt><dd><?= e($t('lang_' . $e['language'])) ?></dd></div>
          <div class="facts__item"><dt><?= e($t('deadline')) ?></dt><dd><?= e(fmt_datetime($e['registration_deadline'], $lang)) ?></dd></div>
        </dl>
      </section>
      <?php if (count($tabs) === 1): ?>
      <section class="card richtext"><?= $tabs[0]['html'] /* HTML filtré à l'enregistrement */ ?></section>
      <?php elseif ($tabs): ?>
      <section class="card card--flush pubtabs" data-pubtabs>
        <div class="pubtabs__bar" role="tablist" aria-label="<?= e($t('more_info')) ?>">
          <?php foreach ($tabs as $i => $tab): ?>
            <button type="button" class="pubtabs__tab<?= $i === 0 ? ' is-active' : '' ?>" role="tab" id="pubtab-<?= $i ?>"
                    aria-controls="pubpanel-<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>><?= e($tab['title']) ?></button>
          <?php endforeach; ?>
        </div>
        <?php foreach ($tabs as $i => $tab): ?>
          <div class="pubtabs__panel richtext<?= $i === 0 ? ' is-active' : '' ?>" role="tabpanel" id="pubpanel-<?= $i ?>" aria-labelledby="pubtab-<?= $i ?>">
            <h2 class="pubtabs__print-title"><?= e($tab['title']) ?></h2>
            <?= $tab['html'] /* HTML filtré à l'enregistrement */ ?>
          </div>
        <?php endforeach; ?>
      </section>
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
