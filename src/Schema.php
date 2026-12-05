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
        // Colonnes ajoutées après la création initiale des tables (CREATE TABLE IF NOT EXISTS ne les crée pas)
        foreach (self::ADDED_COLUMNS as [$table, $column, $definition]) {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
            $exists->execute([$table, $column]);
            if ((int) $exists->fetchColumn() === 0) {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            }
        }
    }

    /** Colonnes apparues dans une version ultérieure : [table, colonne, définition SQL]. */
    private const ADDED_COLUMNS = [
        ['events', 'banner_image', 'VARCHAR(255) NULL AFTER authority_en'], // 1.7.0
        // 1.7.0 : les évènements existants gardent leur titre dans le bandeau (les nouveaux : case décochée par défaut)
        ['events', 'banner_title', 'TINYINT(1) NOT NULL DEFAULT 1 AFTER banner_image'],
        ['events', 'hide_unit', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER banner_title'], // 1.8.0
    ];
}
