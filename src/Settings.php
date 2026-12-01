<?php
declare(strict_types=1);

/** Paramètres applicatifs en base. Les secrets sont chiffrés (libsodium, clé dérivée de app_secret). */
final class Settings
{
    private const SECRET_KEYS = ['mail.smtp_password', 'mail.ews_password', 'mail.graph_client_secret'];
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Db::all('SELECT name, value FROM settings') as $r) {
                self::$cache[$r['name']] = $r['value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $name, string $default = ''): string
    {
        $v = self::all()[$name] ?? null;
        if ($v === null || $v === '') {
            return $default;
        }
        return in_array($name, self::SECRET_KEYS, true) ? self::decrypt($v) : $v;
    }

    public static function set(string $name, string $value): void
    {
        if (in_array($name, self::SECRET_KEYS, true) && $value !== '') {
            $value = self::encrypt($value);
        }
        Db::exec('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
        self::$cache = null;
    }

    private static function key(): string
    {
        return sodium_crypto_generichash('thalesevents-settings|' . Config::get('app_secret'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    private static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'enc:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    private static function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, 'enc:')) {
            return $stored;
        }
        $raw = base64_decode(substr($stored, 4), true);
        if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key());
        return $plain === false ? '' : $plain;
    }
}
