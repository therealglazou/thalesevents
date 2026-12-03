<?php
declare(strict_types=1);

final class EventRepo
{
    private const LIST_SQL = "SELECT e.*,
        (SELECT MIN(CONCAT(d.event_date, ' ', d.start_time)) FROM event_dates d WHERE d.event_id = e.id) AS first_date,
        (SELECT MAX(CONCAT(d.event_date, ' ', d.end_time)) FROM event_dates d WHERE d.event_id = e.id) AS last_end,
        (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') AS confirmed_count,
        (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'pending') AS pending_count
        FROM events e";

    /** Évènements visibles : ceux de l'utilisateur, ou tous pour un Administrateur. */
    public static function listFor(array $user, bool $all): array
    {
        if ($all && $user['role'] === 'admin') {
            $rows = Db::all(self::LIST_SQL . ' ORDER BY e.created_at DESC');
        } else {
            $rows = Db::all(self::LIST_SQL . ' JOIN event_creators ec ON ec.event_id = e.id AND ec.user_id = ? ORDER BY e.created_at DESC', [$user['id']]);
        }
        return array_map([self::class, 'decorate'], $rows);
    }

    /**
     * Sépare une liste en évènements actifs (au moins une date présente ou future), triés de la plus proche
     * à la plus lointaine, et évènements passés, du plus récent au plus ancien.
     */
    public static function splitByTime(array $events): array
    {
        $active = array_values(array_filter($events, static fn($e) => !$e['is_past']));
        $past = array_values(array_filter($events, static fn($e) => $e['is_past']));
        usort($active, static fn($a, $b) => strcmp((string) $a['first_date'], (string) $b['first_date']));
        usort($past, static fn($a, $b) => strcmp((string) $b['last_end'], (string) $a['last_end']));
        return [$active, $past];
    }

    public static function find(int $id): ?array
    {
        $row = Db::one(self::LIST_SQL . ' WHERE e.id = ?', [$id]);
        return $row ? self::decorate($row) : null;
    }

    public static function findByToken(string $token): ?array
    {
        $row = Db::one(self::LIST_SQL . ' WHERE e.public_token = ?', [$token]);
        return $row ? self::decorate($row) : null;
    }

    public static function decorate(array $e): array
    {
        $e['confirmed_count'] = (int) $e['confirmed_count'];
        $e['pending_count'] = (int) $e['pending_count'];
        $e['capacity'] = $e['capacity'] !== null ? (int) $e['capacity'] : null;
        $e['remaining'] = $e['capacity'] ? max(0, $e['capacity'] - $e['confirmed_count'] - $e['pending_count']) : null;
        $e['deadline_passed'] = strtotime($e['registration_deadline']) < time();
        // Évènement passé : toutes ses dates sont terminées (fin de la dernière séance dépassée)
        $e['is_past'] = !empty($e['last_end']) && strtotime($e['last_end']) < time();
        return $e;
    }

    public static function dates(int $eventId): array
    {
        return Db::all('SELECT * FROM event_dates WHERE event_id = ? ORDER BY event_date, start_time', [$eventId]);
    }

    /** Onglets d'informations d'un évènement, dans l'ordre choisi par ses Créateurs. */
    public static function sections(int $eventId): array
    {
        return Db::all('SELECT * FROM event_sections WHERE event_id = ? ORDER BY position, id', [$eventId]);
    }

    public const MAX_SECTIONS = 16;

    public static function saveSections(int $eventId, array $sections): void
    {
        Db::exec('DELETE FROM event_sections WHERE event_id = ?', [$eventId]);
        foreach (array_values($sections) as $i => $sec) {
            Db::exec('INSERT INTO event_sections (event_id, position, title_fr, title_en, body_fr, body_en) VALUES (?,?,?,?,?,?)',
                [$eventId, $i + 1, $sec['title_fr'], $sec['title_en'], $sec['body_fr'], $sec['body_en']]);
        }
    }

    /** Adresse publique de l'image de bandeau, ou null. */
    public static function bannerUrl(array $e): ?string
    {
        $p = (string) ($e['banner_image'] ?? '');
        return $p !== '' ? url($p) : null;
    }

    /** Dimensions intrinsèques [largeur, hauteur] de l'image de bandeau, ou null si inconnues. */
    public static function bannerSize(array $e): ?array
    {
        $p = (string) ($e['banner_image'] ?? '');
        $file = $p !== '' ? dirname(__DIR__) . '/public/' . $p : '';
        if ($file === '' || !is_file($file)) {
            return null;
        }
        $size = @getimagesize($file);
        return $size && $size[0] > 0 && $size[1] > 0 ? [(int) $size[0], (int) $size[1]] : null;
    }

    public static function creators(int $eventId): array
    {
        return Db::all('SELECT u.id, u.email, u.first_name, u.last_name, u.role FROM event_creators ec JOIN users u ON u.id = ec.user_id WHERE ec.event_id = ? ORDER BY u.last_name, u.first_name', [$eventId]);
    }

    public static function allowedEmails(int $eventId): array
    {
        return Db::all('SELECT email FROM event_allowed_emails WHERE event_id = ? ORDER BY email', [$eventId]);
    }

    public static function addAllowedEmails(int $eventId, array $emails): void
    {
        foreach ($emails as $m) {
            Db::exec('INSERT IGNORE INTO event_allowed_emails (event_id, email) VALUES (?, ?)', [$eventId, $m]);
        }
    }

    public static function registrations(int $eventId): array
    {
        return Db::all('SELECT * FROM registrations WHERE event_id = ? ORDER BY created_at', [$eventId]);
    }

    /** Invités n'ayant ni inscription ni demande. */
    public static function nonResponders(int $eventId): array
    {
        return Db::all('SELECT i.* FROM invitations i
            LEFT JOIN registrations r ON r.event_id = i.event_id AND r.email = i.email
            WHERE i.event_id = ? AND r.id IS NULL ORDER BY i.email', [$eventId]);
    }

    public static function invitationCount(int $eventId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM invitations WHERE event_id = ?', [$eventId]);
    }

    public static function title(array $e, ?string $lang = null): string
    {
        $lang = $lang ?? $e['language'];
        return $e['title_' . $lang] ?: $e['title_' . ($lang === 'fr' ? 'en' : 'fr')];
    }

    public static function field(array $e, string $name, string $lang): string
    {
        $v = (string) ($e[$name . '_' . $lang] ?? '');
        return $v !== '' ? $v : (string) ($e[$name . '_' . ($lang === 'fr' ? 'en' : 'fr')] ?? '');
    }

    public static function publicUrl(array $e, ?string $lang = null): string
    {
        return url('e/' . $e['public_token'], $lang ? ['lang' => $lang] : []);
    }
}
