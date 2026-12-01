<?php
$title = 'Connecteur Exchange';
$sel = static fn($a, $b) => $a === $b ? 'selected' : '';
?>
<div class="pagehead">
  <div><p class="eyebrow">Administration</p><h1>Connecteur Exchange</h1>
  <p class="muted">Paramètres d'envoi des invitations, confirmations et communications.</p></div>
</div>

<div class="layout2">
<section class="card">
  <form method="post" action="<?= e(url('admin/mail')) ?>" class="form" data-transport-form>
    <?= Csrf::field() ?>
    <fieldset class="field">
      <legend>Mode de connexion</legend>
      <div class="choices choices--4">
        <?php foreach ([
            'ews'   => ['Exchange Web Services', 'Exchange Server (on-premise) ou Exchange Online — EWS'],
            'graph' => ['Microsoft Graph', 'Exchange Online (Microsoft 365), application Entra ID'],
            'smtp'  => ['SMTP Exchange', 'SMTP authentifié (ex. smtp.office365.com:587)'],
            'log'   => ['Journal local', 'Aucun envoi réel : messages écrits dans storage/mail (recette)'],
        ] as $k => [$label, $help]): ?>
        <label class="choice"><input type="radio" name="transport" value="<?= $k ?>" <?= $c['transport'] === $k ? 'checked' : '' ?>>
          <span><strong><?= e($label) ?></strong><small><?= e($help) ?></small></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <div class="grid2">
      <label class="field"><span>Adresse d'expédition</span><input type="email" name="from_email" value="<?= e($c['from_email']) ?>" placeholder="evenements@thalesgroup.com"></label>
      <label class="field"><span>Nom d'expéditeur</span><input name="from_name" value="<?= e($c['from_name']) ?>" maxlength="100"></label>
    </div>

    <div class="transport" data-transport="ews">
      <h3>Exchange Web Services</h3>
      <label class="field"><span>URL EWS</span><input name="ews_url" value="<?= e($c['ews_url']) ?>" placeholder="https://mail.exemple.com/EWS/Exchange.asmx"></label>
      <div class="grid3">
        <label class="field"><span>Authentification</span><select name="ews_auth"><option value="ntlm" <?= $sel($c['ews_auth'], 'ntlm') ?>>NTLM</option><option value="basic" <?= $sel($c['ews_auth'], 'basic') ?>>Basic</option></select></label>
        <label class="field"><span>Version</span><select name="ews_version">
          <?php foreach (['Exchange2010_SP2', 'Exchange2013', 'Exchange2013_SP1', 'Exchange2016'] as $v): ?><option <?= $sel($c['ews_version'], $v) ?>><?= $v ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>Identifiant</span><input name="ews_username" value="<?= e($c['ews_username']) ?>" placeholder="DOMAINE\compte ou compte@domaine" autocomplete="off"></label>
      </div>
      <?= View::partial('settings/_secret', ['name' => 'ews_password', 'label' => 'Mot de passe', 'isSet' => $c['ews_password_set']]) ?>
    </div>

    <div class="transport" data-transport="graph">
      <h3>Microsoft Graph</h3>
      <p class="hint">Application Entra ID avec la permission d'application <code>Mail.Send</code> (consentement administrateur). L'adresse d'expédition doit être une boîte aux lettres existante.</p>
      <div class="grid2">
        <label class="field"><span>ID de locataire (tenant)</span><input name="graph_tenant_id" value="<?= e($c['graph_tenant_id']) ?>" autocomplete="off"></label>
        <label class="field"><span>ID d'application (client)</span><input name="graph_client_id" value="<?= e($c['graph_client_id']) ?>" autocomplete="off"></label>
      </div>
      <?= View::partial('settings/_secret', ['name' => 'graph_client_secret', 'label' => 'Secret client', 'isSet' => $c['graph_client_secret_set']]) ?>
    </div>

    <div class="transport" data-transport="smtp">
      <h3>SMTP</h3>
      <div class="grid3">
        <label class="field"><span>Serveur</span><input name="smtp_host" value="<?= e($c['smtp_host']) ?>" placeholder="smtp.office365.com"></label>
        <label class="field"><span>Port</span><input type="number" name="smtp_port" value="<?= (int) $c['smtp_port'] ?>" min="1" max="65535"></label>
        <label class="field"><span>Chiffrement</span><select name="smtp_encryption">
          <option value="starttls" <?= $sel($c['smtp_encryption'], 'starttls') ?>>STARTTLS</option>
          <option value="ssl" <?= $sel($c['smtp_encryption'], 'ssl') ?>>SSL/TLS implicite</option>
          <option value="none" <?= $sel($c['smtp_encryption'], 'none') ?>>Aucun (réseau interne)</option></select></label>
      </div>
      <label class="field"><span>Identifiant (vide = sans authentification)</span><input name="smtp_username" value="<?= e($c['smtp_username']) ?>" autocomplete="off"></label>
      <?= View::partial('settings/_secret', ['name' => 'smtp_password', 'label' => 'Mot de passe', 'isSet' => $c['smtp_password_set']]) ?>
    </div>

    <label class="check"><input type="checkbox" name="verify_tls" value="1" <?= $c['verify_tls'] ? 'checked' : '' ?>> Vérifier les certificats TLS (recommandé ; décocher uniquement pour un serveur interne à certificat auto-signé)</label>
    <p class="hint">Les secrets sont chiffrés en base de données.</p>
    <button class="btn btn--primary" type="submit">Enregistrer la configuration</button>
  </form>
</section>

<aside>
  <section class="card">
    <h2>Tester l'envoi</h2>
    <form method="post" action="<?= e(url('admin/mail/test')) ?>" class="form">
      <?= Csrf::field() ?>
      <label class="field"><span>Destinataire</span><input type="email" name="test_to" value="<?= e(Auth::user()['email']) ?>"></label>
      <button class="btn btn--secondary btn--block" type="submit">Envoyer un message de test</button>
    </form>
  </section>
  <section class="card">
    <h2>Derniers envois</h2>
    <?php if (!$log): ?><p class="muted">Aucun envoi pour le moment.</p><?php endif; ?>
    <ul class="maillog">
      <?php foreach ($log as $l): ?>
        <li class="maillog__item maillog__item--<?= e($l['status']) ?>">
          <span class="maillog__to"><?= e($l['recipient']) ?></span>
          <span class="maillog__meta"><?= e(fmt_datetime($l['created_at'])) ?> · <?= e($l['kind']) ?></span>
          <?php if ($l['error']): ?><span class="maillog__err"><?= e($l['error']) ?></span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</aside>
</div>
