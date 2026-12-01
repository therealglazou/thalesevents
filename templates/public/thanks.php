<?php
$t = static fn(string $k) => I18n::t($k, $lang);
$title = EventRepo::title($e, $lang);
$langSwitch = EventRepo::publicUrl($e) . '/merci';
$confirmed = $status === 'confirmed';
?>
<section class="card card--narrow center thanks">
  <div class="thanks__icon thanks__icon--<?= $confirmed ? 'ok' : 'pending' ?>" aria-hidden="true"><?= $confirmed ? '✓' : '…' ?></div>
  <h1><?= e($t($confirmed ? 'done_confirmed' : 'done_pending')) ?></h1>
  <p class="lead"><?= e($title) ?></p>
  <p><?= e($t($confirmed ? 'done_confirmed_txt' : 'done_pending_txt')) ?></p>
  <p><a class="btn btn--secondary" href="<?= e(EventRepo::publicUrl($e, $lang)) ?>"><?= e($t('back')) ?></a></p>
</section>
