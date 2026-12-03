<?php
declare(strict_types=1);

/** Fichier iCalendar (RFC 5545) d'un évènement en ligne : /e/{jeton}/calendar */
final class CalendarController
{
    public static function ics(string $token): void
    {
        $e = EventRepo::findByToken($token);
        if (!$e || !$e['is_published']) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo I18n::t('unavailable', I18n::lang($_GET['lang'] ?? null));
            return;
        }
        $lang = I18n::lang($_GET['lang'] ?? $e['language']);
        $title = EventRepo::title($e, $lang);
        $location = EventRepo::field($e, 'location', $lang);
        $authority = EventRepo::field($e, 'authority', $lang);
        $publicUrl = EventRepo::publicUrl($e) . '?lang=' . $lang;

        // Description complète en texte : autorité invitante, description, onglets d'informations, lien d'inscription
        $parts = [];
        if ($authority !== '') {
            $parts[] = I18n::t('invited_by', $lang) . ' : ' . $authority;
        }
        $desc = EventRepo::field($e, 'description', $lang);
        if ($desc !== '') {
            $parts[] = HtmlSanitizer::toText(HtmlSanitizer::absolutize($desc));
        }
        foreach (EventRepo::sections((int) $e['id']) as $s) {
            $t = $lang === 'en' && $s['title_en'] !== '' ? $s['title_en'] : $s['title_fr'];
            $b = $lang === 'en' && (string) $s['body_en'] !== '' ? (string) $s['body_en'] : (string) $s['body_fr'];
            $parts[] = $t . "\n" . HtmlSanitizer::toText(HtmlSanitizer::absolutize($b));
        }
        $parts[] = I18n::t('ics_link', $lang) . ' : ' . $publicUrl;
        $description = implode("\n\n", $parts);

        $host = parse_url(Config::baseUrl(), PHP_URL_HOST) ?: 'thalesevents';
        $utc = new DateTimeZone('UTC');
        $stamp = (new DateTimeImmutable('now', $utc))->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ThalesEvents//' . APP_VERSION . '//' . strtoupper($lang), 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::text($title)];
        foreach (EventRepo::dates((int) $e['id']) as $d) {
            $start = (new DateTimeImmutable($d['event_date'] . ' ' . $d['start_time']))->setTimezone($utc);
            $end = (new DateTimeImmutable($d['event_date'] . ' ' . $d['end_time']))->setTimezone($utc);
            array_push($lines,
                'BEGIN:VEVENT',
                'UID:' . $e['public_token'] . '-' . $d['id'] . '@' . $host,
                'DTSTAMP:' . $stamp,
                'DTSTART:' . $start->format('Ymd\THis\Z'),
                'DTEND:' . $end->format('Ymd\THis\Z'),
                'SUMMARY:' . self::text($title),
            );
            if ($location !== '') {
                $lines[] = 'LOCATION:' . self::text($location);
            }
            $lines[] = 'DESCRIPTION:' . self::text($description);
            $lines[] = 'URL:' . $publicUrl;
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        $file = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: 'evenement'), '-') ?: 'evenement';
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . substr($file, 0, 60) . '.ics"');
        header('Cache-Control: no-store');
        echo implode("\r\n", array_map([self::class, 'fold'], $lines)) . "\r\n";
    }

    /** Échappement d'une valeur TEXT (RFC 5545 § 3.3.11). */
    private static function text(string $s): string
    {
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\\,', '\\n'], $s);
    }

    /** Pliage des lignes à 75 octets sans couper un caractère UTF-8 (RFC 5545 § 3.1). */
    private static function fold(string $line): string
    {
        $out = '';
        $limit = 75;
        while (strlen($line) > $limit) {
            $cut = $limit;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $out .= substr($line, 0, $cut) . "\r\n ";
            $line = substr($line, $cut);
            $limit = 74; // l'espace de continuation compte
        }
        return $out . $line;
    }
}
