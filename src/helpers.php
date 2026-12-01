<?php
declare(strict_types=1);

/** Traduction d'un texte de l'interface (clé = texte français), avec arguments sprintf facultatifs. */
function __(string $text, mixed ...$args): string
{
    return Lang::translate($text, $args);
}

/** Échappement HTML. */
function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL absolue de l'application. */
function url(string $path = '/', array $query = []): string
{
    $u = Config::baseUrl() . '/' . ltrim($path, '/');
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : APP_VERSION;
    return url('assets/' . ltrim($path, '/'), ['v' => $v]);
}

function redirect(string $path, array $query = []): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path, $query)));
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function normalize_email(string $email): string
{
    return mb_strtolower(trim($email));
}

function valid_email(string $email): bool
{
    return strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Extrait les adresses d'un texte libre (une par ligne, ou séparées par , ; espace)
 * Retourne [valides uniques, invalides].
 */
function parse_email_list(string $text): array
{
    $valid = [];
    $invalid = [];
    foreach (preg_split('/[\s,;]+/u', $text) ?: [] as $raw) {
        $raw = trim($raw, " \t\n\r\0\x0B<>\"'");
        if ($raw === '') {
            continue;
        }
        $mail = normalize_email($raw);
        if (valid_email($mail)) {
            $valid[$mail] = true;
        } else {
            $invalid[] = $raw;
        }
    }
    return [array_keys($valid), $invalid];
}

/** Lit un fichier texte d'adresses téléversé (champ $field). */
function uploaded_email_file(string $field): string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024 || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException(__("Le fichier d'adresses est invalide (2 Mo maximum)."));
    }
    $content = (string) file_get_contents($f['tmp_name']);
    if (str_starts_with($content, "\xEF\xBB\xBF")) {
        $content = substr($content, 3);
    }
    if (!mb_check_encoding($content, 'UTF-8')) {
        $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }
    return $content;
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function random_token(int $length = 24): string
{
    $alphabet = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

function render(string $template, array $vars = [], ?string $layout = 'layout'): void
{
    echo View::render($template, $vars, $layout);
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [403 => __('Accès refusé'), 404 => __('Page introuvable'), 419 => __('Session expirée'), 429 => __('Trop de tentatives'), 500 => __('Erreur interne')];
    echo View::render('error', ['code' => $code, 'title' => $titles[$code] ?? __('Erreur'), 'message' => $message], Auth::user() ? 'layout' : 'layout_public');
    exit;
}

function fmt_datetime(?string $dt, ?string $lang = null): string
{
    $lang ??= Lang::current();
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    return $lang === 'en' ? date('M j, Y g:i A', $ts) : date('d/m/Y H:i', $ts);
}

function fmt_date_long(string $date, ?string $lang = null): string
{
    $lang ??= Lang::current();
    $ts = strtotime($date);
    if ($lang === 'en') {
        return date('l, F j, Y', $ts);
    }
    $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $months = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return $days[(int) date('w', $ts)] . ' ' . (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function fmt_time(string $time, ?string $lang = null): string
{
    $lang ??= Lang::current();
    $ts = strtotime('1970-01-01 ' . $time);
    return $lang === 'en' ? date('g:i A', $ts) : date('H\hi', $ts);
}
