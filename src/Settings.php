<?php
declare(strict_types=1);

/** Paramètres applicatifs en base. Les secrets sont chiffrés (AES-256-GCM, clé dérivée de app_secret). */
final class Settings
{
    private const SECRET_KEYS = ['mail.smtp_password', 'mail.ews_password', 'mail.graph_client_secret', 'maps.api_key'];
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

    /** Clé de chiffrement (256 bits) dérivée de app_secret. */
    private static function key(): string
    {
        return hash_hmac('sha256', 'thalesevents-settings', (string) Config::get('app_secret'), true);
    }

    /**
     * Chiffrement AES-256-GCM (OpenSSL), disponible sur toutes les plateformes visées.
     * L'extension sodium n'est pas utilisée : elle est absente de RHEL 9.
     */
    private static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, 'thalesevents', 16);
        if ($cipher === false) {
            throw new RuntimeException('Chiffrement impossible (OpenSSL).');
        }
        return 'enc2:' . base64_encode($iv . $tag . $cipher);
    }

    private static function decrypt(string $stored): string
    {
        if (str_starts_with($stored, 'enc2:')) {
            $raw = base64_decode(substr($stored, 5), true);
            if ($raw === false || strlen($raw) < 28) {
                return '';
            }
            $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'thalesevents');
            return $plain === false ? '' : $plain;
        }
        if (str_starts_with($stored, 'enc:')) {
            // Format des versions ≤ 1.5 (libsodium). Lisible tant que l'extension est présente ;
            // la valeur est réécrite au format AES-256-GCM au prochain enregistrement de la configuration.
            if (!function_exists('sodium_crypto_secretbox_open')) {
                return '';
            }
            $raw = base64_decode(substr($stored, 4), true);
            if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
                return '';
            }
            $key = sodium_crypto_generichash('thalesevents-settings|' . Config::get('app_secret'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
            $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
            return $plain === false ? '' : $plain;
        }
        return $stored;
    }
}
