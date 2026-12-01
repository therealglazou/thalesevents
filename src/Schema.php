<?php
declare(strict_types=1);

/**
 * Mise à jour automatique du schéma : après le remplacement des fichiers du produit par une nouvelle
 * version, le schéma (idempotent) est réappliqué une fois, sans avoir à relancer le script d'installation.
 */
final class Schema
{
    public static function ensureUpToDate(): void
    {
        $marker = APP_ROOT . '/storage/schema-version';
        $expected = APP_VERSION . ':' . md5_file(APP_ROOT . '/database/schema.sql');
        if (is_file($marker) && trim((string) file_get_contents($marker)) === $expected) {
            return;
        }
        self::apply(Db::pdo());
        @file_put_contents($marker, $expected, LOCK_EX);
    }

    public static function apply(PDO $pdo): void
    {
        $sql = (string) file_get_contents(APP_ROOT . '/database/schema.sql');
        $sql = (string) preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            $pdo->exec($stmt);
        }
    }
}
