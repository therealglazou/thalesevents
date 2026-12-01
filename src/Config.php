<?php
declare(strict_types=1);

final class Config
{
    private static array $data = [];

    public static function load(array $data): void
    {
        self::$data = $data;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $node = self::$data;
        foreach (explode('.', $key) as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) {
                return $default;
            }
            $node = $node[$part];
        }
        return $node;
    }

    public static function baseUrl(): string
    {
        return rtrim((string) self::get('base_url', ''), '/');
    }

    /** Chemin de base (ex. "/events" si l'URL est https://hote/events). */
    public static function basePath(): string
    {
        return rtrim((string) (parse_url(self::baseUrl(), PHP_URL_PATH) ?? ''), '/');
    }

    public static function isHttps(): bool
    {
        return str_starts_with(self::baseUrl(), 'https://');
    }
}
