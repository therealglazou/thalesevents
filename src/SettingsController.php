<?php
declare(strict_types=1);

final class SettingsController
{
    private const FIELDS = ['transport', 'from_email', 'from_name', 'verify_tls',
        'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password',
        'ews_url', 'ews_auth', 'ews_username', 'ews_password', 'ews_version',
        'graph_tenant_id', 'graph_client_id', 'graph_client_secret'];
    private const SECRETS = ['smtp_password', 'ews_password', 'graph_client_secret'];

    public static function mailForm(): void
    {
        Auth::requireAdmin();
        $c = Mailer::config();
        foreach (self::SECRETS as $s) {
            $c[$s . '_set'] = $c[$s] !== '';
            $c[$s] = '';
        }
        $log = Db::all('SELECT * FROM mail_log ORDER BY id DESC LIMIT 15');
        render('settings/mail', ['c' => $c, 'log' => $log]);
    }

    public static function mailSave(): void
    {
        Auth::requireAdmin();
        $errors = [];
        $transport = post('transport');
        if (!in_array($transport, ['log', 'smtp', 'ews', 'graph'], true)) {
            $errors[] = __('Type de connecteur invalide.');
        }
        $from = normalize_email(post('from_email'));
        if ($from !== '' && !valid_email($from)) {
            $errors[] = __("Adresse d'expédition invalide.");
        }
        if ($transport !== 'log' && $from === '') {
            $errors[] = __("L'adresse d'expédition est obligatoire.");
        }
        $ews = post('ews_url');
        if ($transport === 'ews' && !preg_match('#^https?://#i', $ews)) {
            $errors[] = __("L'URL EWS doit commencer par https:// (ex. https://mail.exemple.com/EWS/Exchange.asmx).");
        }
        if ($errors) {
            foreach ($errors as $err) {
                flash('error', $err);
            }
            redirect('admin/mail');
        }
        foreach (self::FIELDS as $f) {
            if (in_array($f, self::SECRETS, true)) {
                if (!empty($_POST[$f . '_clear'])) {
                    Settings::set('mail.' . $f, '');
                } elseif (($_POST[$f] ?? '') !== '') {
                    Settings::set('mail.' . $f, (string) $_POST[$f]);
                }
                continue;
            }
            $v = $f === 'verify_tls' ? (isset($_POST['verify_tls']) ? '1' : '0') : post($f);
            if ($f === 'from_email') {
                $v = $from;
            }
            if ($f === 'smtp_port') {
                $v = (string) max(1, min(65535, (int) $v ?: 587));
            }
            Settings::set('mail.' . $f, str_replace(["\r", "\n"], '', $v));
        }
        flash('success', __('Configuration du connecteur enregistrée.'));
        redirect('admin/mail');
    }

    public static function mailTest(): void
    {
        $u = Auth::requireAdmin();
        $to = normalize_email(post('test_to')) ?: $u['email'];
        $html = '<p>' . e(__('Ceci est un message de test envoyé par ThalesEvents le %s.', fmt_datetime(now()))) . '</p><p>'
            . e(__('Le connecteur « %s » fonctionne.', Mailer::config()['transport'])) . '</p>';
        $err = Mailer::send($to, __('ThalesEvents – message de test'), $html, 'test');
        $err ? flash('error', __("Échec de l'envoi : %s", $err)) : flash('success', __('Message de test envoyé à %s.', $to));
        redirect('admin/mail');
    }
}
