<?php
/** @var string $lang @var array $e @var array $dates */
$navy = '#242A75';
$cyan = '#00BBDD';
$title = EventRepo::title($e, $lang);
$location = EventRepo::field($e, 'location', $lang);
$authority = EventRepo::field($e, 'authority', $lang);
$description = EventRepo::field($e, 'description', $lang);
?><!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($title) ?></title></head>
<body style="margin:0;padding:0;background:#eef0f5;font-family:Arial,Helvetica,sans-serif;color:#1c1f3a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef0f5;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#ffffff;">
  <tr><td style="background:<?= $navy ?>;padding:22px 32px;">
    <span style="color:#ffffff;font-size:20px;font-weight:bold;letter-spacing:3px;">THALES</span>
    <span style="color:<?= $cyan ?>;font-size:13px;letter-spacing:1px;padding-left:10px;">EVENTS</span>
  </td></tr>
  <tr><td style="background:<?= $navy ?>;padding:8px 32px 34px 32px;">
    <?php if ($kicker !== ''): ?><div style="color:<?= $cyan ?>;font-size:13px;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:10px;"><?= e($kicker) ?></div><?php endif; ?>
    <div style="color:#ffffff;font-size:28px;line-height:1.25;font-weight:bold;"><?= e($title) ?></div>
    <div style="margin-top:14px;">
      <span style="display:inline-block;border:1px solid <?= $cyan ?>;color:#ffffff;font-size:12px;padding:4px 10px;margin-right:6px;"><?= e(I18n::t($e['type'], $lang)) ?></span>
      <span style="display:inline-block;border:1px solid #6d74b5;color:#cfd3f2;font-size:12px;padding:4px 10px;"><?= e(I18n::t($e['format'], $lang)) ?></span>
    </div>
  </td></tr>
  <tr><td style="height:4px;background:<?= $cyan ?>;font-size:0;line-height:0;">&nbsp;</td></tr>
  <tr><td style="padding:30px 32px 10px 32px;font-size:15px;line-height:1.6;">
    <?php if ($intro !== ''): ?><p style="margin:0 0 20px 0;"><?= $intro /* déjà échappé */ ?></p><?php endif; ?>
    <?php if (!empty($recap)): ?>
      <div style="margin:0 0 22px 0;padding:14px 16px;background:#f3f4f9;border-radius:6px;">
        <div style="font-size:13px;font-weight:bold;color:<?= $navy ?>;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;"><?= e(I18n::t('your_answers', $lang)) ?></div>
        <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;font-size:14px;">
          <?php foreach ($recap as [$q, $a]): ?>
            <tr><td style="padding:4px 12px 4px 0;color:#4a4f73;vertical-align:top;width:45%;"><?= e($q) ?></td><td style="padding:4px 0;vertical-align:top;white-space:pre-line;"><?= e($a) ?></td></tr>
          <?php endforeach; ?>
        </table>
      </div>
    <?php endif; ?>
    <?php if ($body !== ''): ?><div style="margin:0 0 20px 0;"><?= $body /* HTML filtré */ ?></div><?php endif; ?>
    <?php if ($details): ?>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f6fa;border-left:4px solid <?= $navy ?>;margin-bottom:22px;">
      <tr><td style="padding:18px 20px;font-size:14px;line-height:1.7;">
        <div style="font-weight:bold;color:<?= $navy ?>;text-transform:uppercase;font-size:12px;letter-spacing:1px;"><?= e(I18n::t('dates', $lang)) ?></div>
        <?php foreach ($dates as $d): ?>
          <div><?= e(ucfirst(fmt_date_long($d['event_date'], $lang))) ?> · <?= e(fmt_time($d['start_time'], $lang)) ?> – <?= e(fmt_time($d['end_time'], $lang)) ?></div>
        <?php endforeach; ?>
        <?php if ($location !== ''): ?>
          <div style="font-weight:bold;color:<?= $navy ?>;text-transform:uppercase;font-size:12px;letter-spacing:1px;margin-top:12px;"><?= e(I18n::t('location', $lang)) ?></div>
          <div><?= e($location) ?></div>
        <?php endif; ?>
        <div style="font-weight:bold;color:<?= $navy ?>;text-transform:uppercase;font-size:12px;letter-spacing:1px;margin-top:12px;"><?= e(I18n::t('language', $lang)) ?></div>
        <div><?= e(I18n::t('lang_' . $e['language'], $lang)) ?></div>
        <div style="font-weight:bold;color:<?= $navy ?>;text-transform:uppercase;font-size:12px;letter-spacing:1px;margin-top:12px;"><?= e(I18n::t('deadline', $lang)) ?></div>
        <div><?= e(fmt_datetime($e['registration_deadline'], $lang)) ?></div>
        <?php if ($e['capacity'] && $e['remaining'] !== null && !empty($show_seats)): ?>
          <div style="margin-top:12px;color:<?= $navy ?>;font-weight:bold;"><?= (int) $e['remaining'] ?> <?= e(I18n::t($e['remaining'] > 1 ? 'seats_left' : 'seat_left', $lang)) ?></div>
        <?php endif; ?>
      </td></tr>
    </table>
    <?php if ($description !== '' && $intro === ''): ?><div style="margin-bottom:22px;"><?= $description /* HTML filtré */ ?></div><?php endif; ?>
    <?php endif; ?>
    <?php if ($cta_label !== ''): ?>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 26px 0;"><tr>
      <td style="background:<?= $navy ?>;"><a href="<?= e($cta_url) ?>" style="display:inline-block;padding:14px 30px;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;"><?= e($cta_label) ?> &rarr;</a></td>
    </tr></table>
    <?php endif; ?>
    <?php if ($authority !== ''): ?><p style="margin:0 0 18px 0;color:#4a4f73;font-size:14px;"><?= e(I18n::t('invited_by', $lang)) ?> : <strong><?= e($authority) ?></strong></p><?php endif; ?>
    <?php if (!empty($other_url)): ?><p style="margin:0 0 18px 0;font-size:13px;"><a href="<?= e($other_url) ?>" style="color:<?= $navy ?>;"><?= e($other_label) ?></a></p><?php endif; ?>
  </td></tr>
  <tr><td style="padding:16px 32px;border-top:1px solid #e3e5ee;color:#8a8fae;font-size:12px;"><?= e(I18n::t('mail_footer', $lang)) ?></td></tr>
</table>
</td></tr></table>
</body></html>
