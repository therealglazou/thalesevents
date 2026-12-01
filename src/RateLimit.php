<?php
declare(strict_types=1);

/** Limitation de débit simple stockée en base (connexion, inscriptions publiques). */
final class RateLimit
{
    public static function tooMany(string $bucket, int $max, int $windowSeconds): bool
    {
        $since = date('Y-m-d H:i:s', time() - $windowSeconds);
        return (int) Db::value('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND created_at > ?', [$bucket, $since]) >= $max;
    }

    public static function hit(string $bucket): void
    {
        Db::exec('INSERT INTO rate_limits (bucket, created_at) VALUES (?, ?)', [$bucket, now()]);
        if (random_int(1, 50) === 1) {
            Db::exec('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        }
    }

    public static function clear(string $bucket): void
    {
        Db::exec('DELETE FROM rate_limits WHERE bucket = ?', [$bucket]);
    }
}
