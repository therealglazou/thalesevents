<?php
/** Mail d'acceptation d'une demande de compte (rendu dans la langue du demandeur via Lang::with). @var array $r @var string $loginUrl */
$navy = '#242A75';
$cyan = '#00BBDD';
?><!DOCTYPE html>
<html lang="<?= e(Lang::current()) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e(__('Votre compte ThalesEvents est créé')) ?></title></head>
<body style="margin:0;padding:0;background:#eef0f5;font-family:Arial,Helvetica,sans-serif;color:#1c1f3a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef0f5;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#ffffff;">
  <tr><td style="background:<?= $navy ?>;padding:22px 32px;">
    <span style="color:#ffffff;font-size:20px;font-weight:bold;letter-spacing:3px;">THALES</span>
    <span style="color:<?= $cyan ?>;font-size:13px;letter-spacing:1px;padding-left:10px;">EVENTS</span>
  </td></tr>
  <tr><td style="background:<?= $navy ?>;padding:8px 32px 30px 32px;">
    <div style="color:#ffffff;font-size:26px;line-height:1.25;font-weight:bold;"><?= e(__('Votre compte ThalesEvents est créé')) ?></div>
  </td></tr>
  <tr><td style="height:4px;background:<?= $cyan ?>;font-size:0;line-height:0;">&nbsp;</td></tr>
  <tr><td style="padding:30px 32px 10px 32px;font-size:15px;line-height:1.6;">
    <p style="margin:0 0 16px 0;"><?= e(__('Bonjour %s,', $r['first_name'] . ' ' . $r['last_name'])) ?></p>
    <p style="margin:0 0 16px 0;"><?= e(__('Votre demande de compte Créateur a été acceptée par un Administrateur. Vous pouvez dès maintenant créer et gérer vos séminaires et webinars.')) ?></p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f6fa;border-left:4px solid <?= $navy ?>;margin-bottom:22px;">
      <tr><td style="padding:16px 20px;font-size:14px;line-height:1.7;">
        <div style="font-weight:bold;color:<?= $navy ?>;text-transform:uppercase;font-size:12px;letter-spacing:1px;"><?= e(__('Identifiant')) ?></div>
        <div><?= e($r['email']) ?></div>
        <div style="font-weight:bold;color:<?= $navy ?>;text-transform:uppercase;font-size:12px;letter-spacing:1px;margin-top:10px;"><?= e(__('Mot de passe')) ?></div>
        <div><?= e(__('celui que vous avez choisi lors de votre demande')) ?></div>
      </td></tr>
    </table>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 26px 0;"><tr>
      <td style="background:<?= $navy ?>;"><a href="<?= e($loginUrl) ?>" style="display:inline-block;padding:14px 30px;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;"><?= e(__('Se connecter')) ?> &rarr;</a></td>
    </tr></table>
  </td></tr>
  <tr><td style="padding:16px 32px;border-top:1px solid #e3e5ee;color:#8a8fae;font-size:12px;"><?= e(__('Message envoyé via ThalesEvents.')) ?></td></tr>
</table>
</td></tr></table>
</body></html>
