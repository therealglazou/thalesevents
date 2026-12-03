<?php
declare(strict_types=1);

/**
 * Textes riches sauvegardés dans le compte de l'utilisateur connecté (menu ⇄ des zones de texte riche).
 * API JSON : chaque utilisateur (Créateur ou Administrateur) ne voit et ne modifie que ses propres textes.
 */
final class SnippetController
{
    private const MAX_PER_USER = 200;

    private static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private static function user(): array
    {
        $u = Auth::user();
        if (!$u) {
            self::json(['error' => __('Votre session a expiré, veuillez vous reconnecter.')], 401);
        }
        return $u;
    }

    /** GET /snippets : liste des textes sauvegardés (sans leur contenu). */
    public static function index(): void
    {
        $u = self::user();
        $rows = Db::all('SELECT id, name, updated_at FROM rich_snippets WHERE user_id = ? ORDER BY name', [$u['id']]);
        self::json(['snippets' => array_map(static fn($r) => [
            'id'      => (int) $r['id'],
            'name'    => $r['name'],
            'updated' => fmt_datetime($r['updated_at']),
        ], $rows)]);
    }

    /** GET /snippets/{id} : contenu d'un texte sauvegardé. */
    public static function show(string $id): void
    {
        $u = self::user();
        $html = Db::value('SELECT html FROM rich_snippets WHERE id = ? AND user_id = ?', [(int) $id, $u['id']]);
        if ($html === null) {
            self::json(['error' => __('Texte sauvegardé introuvable.')], 404);
        }
        self::json(['html' => HtmlSanitizer::clean((string) $html)]);
    }

    /** POST /snippets : sauvegarde (ou remplacement, à nom identique) du texte riche d'une zone. */
    public static function save(): void
    {
        $u = self::user();
        $name = mb_substr(trim(str_replace(["\r", "\n", "\t"], ' ', post('name'))), 0, 100);
        $html = HtmlSanitizer::clean($_POST['html'] ?? '');
        if ($name === '') {
            self::json(['error' => __('Donnez un nom au texte à sauvegarder.')], 422);
        }
        if ($html === '') {
            self::json(['error' => __('La zone de texte est vide : il n\'y a rien à sauvegarder.')], 422);
        }
        if (strlen($html) > 1_000_000) {
            self::json(['error' => __('Texte trop long pour être sauvegardé.')], 422);
        }
        $exists = Db::value('SELECT id FROM rich_snippets WHERE user_id = ? AND name = ?', [$u['id'], $name]);
        if (!$exists && (int) Db::value('SELECT COUNT(*) FROM rich_snippets WHERE user_id = ?', [$u['id']]) >= self::MAX_PER_USER) {
            self::json(['error' => __('Vous avez atteint la limite de %d textes sauvegardés : supprimez-en avant d\'en ajouter.', self::MAX_PER_USER)], 422);
        }
        Db::exec('INSERT INTO rich_snippets (user_id, name, html, created_at, updated_at) VALUES (?,?,?,?,?)
                  ON DUPLICATE KEY UPDATE html = VALUES(html), updated_at = VALUES(updated_at)',
            [$u['id'], $name, $html, now(), now()]);
        self::json(['message' => $exists ? __('Texte « %s » mis à jour.', $name) : __('Texte « %s » sauvegardé.', $name)]);
    }

    /** POST /snippets/{id}/delete */
    public static function delete(string $id): void
    {
        $u = self::user();
        if (Db::exec('DELETE FROM rich_snippets WHERE id = ? AND user_id = ?', [(int) $id, $u['id']]) === 0) {
            self::json(['error' => __('Texte sauvegardé introuvable.')], 404);
        }
        self::json(['message' => __('Texte sauvegardé supprimé.')]);
    }
}
