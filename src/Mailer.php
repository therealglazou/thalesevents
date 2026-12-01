<?php
declare(strict_types=1);

/**
 * Connecteur de messagerie Exchange intégré.
 *
 * Transports :
 *  - ews   : Exchange Web Services (Exchange Server on-premise ou Exchange Online), auth NTLM ou Basic
 *  - graph : Microsoft Graph /sendMail (Exchange Online), OAuth2 « client credentials »
 *  - smtp  : SMTP authentifié (ex. smtp.office365.com:587 STARTTLS, ou connecteur de réception Exchange)
 *  - log   : écrit les messages en .eml dans storage/mail (recette / développement)
 */
final class Mailer
{
    private static ?MailTransport $transport = null;

    public static function config(): array
    {
        return [
            'transport'          => Settings::get('mail.transport', 'log'),
            'from_email'         => Settings::get('mail.from_email'),
            'from_name'          => Settings::get('mail.from_name', 'ThalesEvents'),
            'verify_tls'         => Settings::get('mail.verify_tls', '1') === '1',
            'smtp_host'          => Settings::get('mail.smtp_host'),
            'smtp_port'          => (int) Settings::get('mail.smtp_port', '587'),
            'smtp_encryption'    => Settings::get('mail.smtp_encryption', 'starttls'),
            'smtp_username'      => Settings::get('mail.smtp_username'),
            'smtp_password'      => Settings::get('mail.smtp_password'),
            'ews_url'            => Settings::get('mail.ews_url'),
            'ews_auth'           => Settings::get('mail.ews_auth', 'ntlm'),
            'ews_username'       => Settings::get('mail.ews_username'),
            'ews_password'       => Settings::get('mail.ews_password'),
            'ews_version'        => Settings::get('mail.ews_version', 'Exchange2013'),
            'graph_tenant_id'    => Settings::get('mail.graph_tenant_id'),
            'graph_client_id'    => Settings::get('mail.graph_client_id'),
            'graph_client_secret'=> Settings::get('mail.graph_client_secret'),
        ];
    }

    private static function transport(): MailTransport
    {
        if (self::$transport === null) {
            $c = self::config();
            self::$transport = match ($c['transport']) {
                'smtp'  => new SmtpTransport($c),
                'ews'   => new EwsTransport($c),
                'graph' => new GraphTransport($c),
                default => new LogTransport($c),
            };
        }
        return self::$transport;
    }

    public static function reset(): void
    {
        self::$transport?->close();
        self::$transport = null;
    }

    /**
     * Envoie un message HTML à un destinataire. Retourne null si OK, sinon le message d'erreur.
     */
    public static function send(string $to, string $subject, string $html, string $kind = 'other', ?int $eventId = null): ?string
    {
        $subject = trim(str_replace(["\r", "\n"], ' ', $subject));
        $error = null;
        if (!valid_email($to)) {
            $error = __('Adresse invalide');
        } else {
            try {
                $c = self::config();
                if ($c['from_email'] === '' && $c['transport'] !== 'log') {
                    throw new RuntimeException(__("L'adresse d'expédition n'est pas configurée."));
                }
                $msg = new MailMessage($c['from_email'] ?: 'noreply@localhost', $c['from_name'], $to, $subject, HtmlSanitizer::absolutize($html));
                self::transport()->send($msg);
            } catch (Throwable $e) {
                $error = $e->getMessage();
                // Connexion potentiellement corrompue : on repart de zéro au prochain envoi.
                self::reset();
            }
        }
        Db::exec(
            'INSERT INTO mail_log (event_id, recipient, subject, kind, status, error, created_at) VALUES (?,?,?,?,?,?,?)',
            [$eventId, mb_substr($to, 0, 190), mb_substr($subject, 0, 255), $kind, $error ? 'failed' : 'sent', $error, now()]
        );
        if ($error) {
            error_log("[mail] échec vers $to : $error");
        }
        return $error;
    }
}

final class MailMessage
{
    public function __construct(
        public string $fromEmail,
        public string $fromName,
        public string $to,
        public string $subject,
        public string $html,
    ) {
    }

    public function text(): string
    {
        return HtmlSanitizer::toText($this->html);
    }

    /** Message MIME complet (multipart/alternative texte + HTML). */
    public function toMime(): string
    {
        $boundary = 'b' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($this->fromEmail, '@') ?: '@localhost', 1);
        $h = [];
        $h[] = 'Date: ' . date('r');
        $h[] = 'From: ' . self::encodeHeader($this->fromName) . ' <' . $this->fromEmail . '>';
        $h[] = 'To: <' . $this->to . '>';
        $h[] = 'Subject: ' . self::encodeHeader($this->subject);
        $h[] = 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>';
        $h[] = 'MIME-Version: 1.0';
        $h[] = 'X-Mailer: ThalesEvents ' . APP_VERSION;
        $h[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($this->text()))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($this->html))
            . "--$boundary--\r\n";
        return implode("\r\n", $h) . "\r\n\r\n" . $body;
    }

    public static function encodeHeader(string $v): string
    {
        $v = str_replace(["\r", "\n"], '', $v);
        return preg_match('/[^\x20-\x7E]/', $v) ? '=?UTF-8?B?' . base64_encode($v) . '?=' : $v;
    }
}

abstract class MailTransport
{
    public function __construct(protected array $c)
    {
    }

    abstract public function send(MailMessage $m): void;

    public function close(): void
    {
    }

    protected function curl(string $url, array $opts): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException(__("L'extension PHP curl est requise pour ce connecteur."));
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, $opts + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => $this->c['verify_tls'],
            CURLOPT_SSL_VERIFYHOST => $this->c['verify_tls'] ? 2 : 0,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new RuntimeException(__('Connexion impossible : %s', $err));
        }
        return [$code, (string) $body];
    }
}

final class LogTransport extends MailTransport
{
    public function send(MailMessage $m): void
    {
        $dir = APP_ROOT . '/storage/mail';
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException(__('Répertoire storage/mail non accessible en écriture.'));
        }
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
        if (file_put_contents($file, $m->toMime()) === false) {
            throw new RuntimeException(__('Écriture du message impossible.'));
        }
    }
}

final class SmtpTransport extends MailTransport
{
    /** @var resource|null */
    private $sock = null;

    private function open(): void
    {
        $host = $this->c['smtp_host'];
        if ($host === '') {
            throw new RuntimeException(__('Serveur SMTP non configuré.'));
        }
        $enc = $this->c['smtp_encryption'];
        $ctx = stream_context_create(['ssl' => [
            'verify_peer'       => $this->c['verify_tls'],
            'verify_peer_name'  => $this->c['verify_tls'],
            'allow_self_signed' => !$this->c['verify_tls'],
            'SNI_enabled'       => true,
            'peer_name'         => $host,
        ]]);
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $this->c['smtp_port'];
        $sock = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$sock) {
            throw new RuntimeException(__('Connexion SMTP impossible (%s) : %s', $remote, $errstr));
        }
        stream_set_timeout($sock, 30);
        $this->sock = $sock;
        $this->expect(220);
        $ehloHost = parse_url(Config::baseUrl(), PHP_URL_HOST) ?: 'localhost';
        $ehlo = $this->cmd('EHLO ' . $ehloHost, 250);
        if ($enc === 'starttls') {
            $this->cmd('STARTTLS', 220);
            $ok = stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0));
            if (!$ok) {
                throw new RuntimeException(__('Échec de la négociation TLS (STARTTLS).'));
            }
            $ehlo = $this->cmd('EHLO ' . $ehloHost, 250);
        }
        if ($this->c['smtp_username'] !== '') {
            if (stripos($ehlo, 'AUTH') === false) {
                throw new RuntimeException(__("Le serveur n'annonce pas d'authentification (AUTH). Vérifiez le chiffrement."));
            }
            $this->cmd('AUTH LOGIN', 334);
            $this->cmd(base64_encode($this->c['smtp_username']), 334, true);
            $this->cmd(base64_encode($this->c['smtp_password']), 235, true);
        }
    }

    public function send(MailMessage $m): void
    {
        if ($this->sock === null) {
            $this->open();
        } else {
            $this->cmd('RSET', 250);
        }
        $this->cmd('MAIL FROM:<' . $m->fromEmail . '>', 250);
        $this->cmd('RCPT TO:<' . $m->to . '>', [250, 251]);
        $this->cmd('DATA', 354);
        $data = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $m->toMime()));
        $data = str_replace("\n", "\r\n", (string) $data);
        fwrite($this->sock, $data . "\r\n.\r\n");
        $this->expect(250);
    }

    public function close(): void
    {
        if ($this->sock) {
            @fwrite($this->sock, "QUIT\r\n");
            @fclose($this->sock);
        }
        $this->sock = null;
    }

    public function __destruct()
    {
        $this->close();
    }

    private function cmd(string $line, int|array $expect, bool $secret = false): string
    {
        fwrite($this->sock, $line . "\r\n");
        return $this->expect($expect, $secret ? __('(masqué)') : $line);
    }

    private function expect(int|array $codes, string $context = ''): string
    {
        $codes = (array) $codes;
        $resp = '';
        while (($line = fgets($this->sock, 1024)) !== false) {
            $resp .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($resp, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException('SMTP ' . ($context ? "[$context] " : '') . ($resp !== '' ? trim($resp) : __('pas de réponse du serveur')));
        }
        return $resp;
    }
}

final class EwsTransport extends MailTransport
{
    public function send(MailMessage $m): void
    {
        if ($this->c['ews_url'] === '') {
            throw new RuntimeException(__('URL EWS non configurée.'));
        }
        $x = static fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $from = $m->fromEmail !== '' ? '<t:From><t:Mailbox><t:Name>' . $x($m->fromName) . '</t:Name><t:EmailAddress>' . $x($m->fromEmail) . '</t:EmailAddress></t:Mailbox></t:From>' : '';
        $soap = '<?xml version="1.0" encoding="utf-8"?>'
            . '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/" xmlns:t="http://schemas.microsoft.com/exchange/services/2006/types" xmlns:m="http://schemas.microsoft.com/exchange/services/2006/messages">'
            . '<soap:Header><t:RequestServerVersion Version="' . $x($this->c['ews_version']) . '"/></soap:Header>'
            . '<soap:Body><m:CreateItem MessageDisposition="SendAndSaveCopy">'
            . '<m:SavedItemFolderId><t:DistinguishedFolderId Id="sentitems"/></m:SavedItemFolderId>'
            . '<m:Items><t:Message>'
            . '<t:Subject>' . $x($m->subject) . '</t:Subject>'
            . '<t:Body BodyType="HTML">' . $x($m->html) . '</t:Body>'
            . '<t:ToRecipients><t:Mailbox><t:EmailAddress>' . $x($m->to) . '</t:EmailAddress></t:Mailbox></t:ToRecipients>'
            . $from
            . '</t:Message></m:Items></m:CreateItem></soap:Body></soap:Envelope>';

        [$code, $body] = $this->curl($this->c['ews_url'], [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => $soap,
            CURLOPT_HTTPHEADER => ['Content-Type: text/xml; charset=utf-8', 'Accept: text/xml'],
            CURLOPT_HTTPAUTH   => $this->c['ews_auth'] === 'basic' ? CURLAUTH_BASIC : CURLAUTH_NTLM,
            CURLOPT_USERPWD    => $this->c['ews_username'] . ':' . $this->c['ews_password'],
        ]);
        if ($code === 401) {
            throw new RuntimeException(__('EWS : authentification refusée (401).'));
        }
        if (!preg_match('/ResponseClass="Success"/', $body)) {
            $msg = preg_match('#<m:MessageText>(.*?)</m:MessageText>#s', $body, $mm) ? html_entity_decode($mm[1]) : __('réponse HTTP %d inattendue', $code);
            throw new RuntimeException('EWS : ' . $msg);
        }
    }
}

final class GraphTransport extends MailTransport
{
    private ?string $token = null;
    private int $tokenExpires = 0;

    private function token(): string
    {
        if ($this->token && time() < $this->tokenExpires - 60) {
            return $this->token;
        }
        foreach (['graph_tenant_id', 'graph_client_id', 'graph_client_secret'] as $k) {
            if ($this->c[$k] === '') {
                throw new RuntimeException(__('Microsoft Graph : paramètre manquant (%s).', $k));
            }
        }
        [$code, $body] = $this->curl('https://login.microsoftonline.com/' . rawurlencode($this->c['graph_tenant_id']) . '/oauth2/v2.0/token', [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type'    => 'client_credentials',
                'client_id'     => $this->c['graph_client_id'],
                'client_secret' => $this->c['graph_client_secret'],
                'scope'         => 'https://graph.microsoft.com/.default',
            ]),
        ]);
        $j = json_decode($body, true);
        if ($code !== 200 || empty($j['access_token'])) {
            throw new RuntimeException(__('Microsoft Graph : obtention du jeton impossible (%s).', $j['error_description'] ?? "HTTP $code"));
        }
        $this->token = $j['access_token'];
        $this->tokenExpires = time() + (int) ($j['expires_in'] ?? 3600);
        return $this->token;
    }

    public function send(MailMessage $m): void
    {
        $payload = json_encode([
            'message' => [
                'subject'      => $m->subject,
                'body'         => ['contentType' => 'HTML', 'content' => $m->html],
                'toRecipients' => [['emailAddress' => ['address' => $m->to]]],
                'from'         => ['emailAddress' => ['address' => $m->fromEmail, 'name' => $m->fromName]],
            ],
            'saveToSentItems' => false,
        ], JSON_UNESCAPED_UNICODE);
        [$code, $body] = $this->curl('https://graph.microsoft.com/v1.0/users/' . rawurlencode($m->fromEmail) . '/sendMail', [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->token(), 'Content-Type: application/json'],
        ]);
        if ($code !== 202) {
            $j = json_decode($body, true);
            throw new RuntimeException('Microsoft Graph : ' . ($j['error']['message'] ?? "HTTP $code"));
        }
    }
}
