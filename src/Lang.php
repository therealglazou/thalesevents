<?php
declare(strict_types=1);

/**
 * Langue de l'interface (français / anglais).
 *
 * Les textes sont écrits en français dans le code et traduits via __('Texte français').
 * Le dictionnaire anglais est dans lang/en.php (clé = texte français).
 *
 * Choix de la langue, par ordre de priorité :
 *   1. paramètre ?lang=fr|en (liens des mails) ou route /lang/{fr|en}
 *   2. choix mémorisé (session, puis cookie d'un an)
 *   3. pour la page publique d'un évènement : la langue de l'évènement
 *   4. langue du navigateur (Accept-Language), sinon français
 */
final class Lang
{
    public const SUPPORTED = ['fr', 'en'];
    private const COOKIE = 'te_lang';

    private static string $current = 'fr';
    private static ?string $explicit = null;
    private static ?array $dict = null;

    public static function init(): void
    {
        $q = $_GET['lang'] ?? null;
        if (is_string($q) && in_array($q, self::SUPPORTED, true)) {
            self::remember($q);
        } elseif (isset($_SESSION['lang']) && in_array($_SESSION['lang'], self::SUPPORTED, true)) {
            self::$explicit = $_SESSION['lang'];
        } elseif (isset($_COOKIE[self::COOKIE]) && in_array($_COOKIE[self::COOKIE], self::SUPPORTED, true)) {
            self::$explicit = $_COOKIE[self::COOKIE];
            $_SESSION['lang'] = self::$explicit;
        }
        self::$current = self::$explicit ?? self::fromBrowser();
    }

    /** Mémorise un choix explicite de langue (session + cookie). */
    public static function remember(string $lang): void
    {
        $lang = in_array($lang, self::SUPPORTED, true) ? $lang : 'fr';
        self::$explicit = $lang;
        self::$current = $lang;
        $_SESSION['lang'] = $lang;
        if (!headers_sent()) {
            setcookie(self::COOKIE, $lang, [
                'expires'  => time() + 365 * 86400,
                'path'     => (Config::basePath() ?: '') . '/',
                'secure'   => Config::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /** Langue choisie explicitement par le visiteur, ou null s'il n'a jamais choisi. */
    public static function explicit(): ?string
    {
        return self::$explicit;
    }

    /** Impose la langue pour la requête en cours, sans la mémoriser. */
    public static function use(string $lang): void
    {
        self::$current = in_array($lang, self::SUPPORTED, true) ? $lang : 'fr';
    }

    /** Exécute $fn dans une autre langue (ex. mail dans la langue du destinataire), puis rétablit la langue courante. */
    public static function with(string $lang, callable $fn): mixed
    {
        $previous = self::$current;
        self::use($lang);
        try {
            return $fn();
        } finally {
            self::$current = $previous;
        }
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function isEn(): bool
    {
        return self::$current === 'en';
    }

    private static function fromBrowser(): string
    {
        $header = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        foreach (explode(',', $header) as $part) {
            $code = substr(trim($part), 0, 2);
            if (in_array($code, self::SUPPORTED, true)) {
                return $code;
            }
        }
        return 'fr';
    }

    public static function translate(string $text, array $args = []): string
    {
        if (self::$current === 'en') {
            if (self::$dict === null) {
                $file = APP_ROOT . '/lang/en.php';
                self::$dict = is_file($file) ? (array) require $file : [];
            }
            $text = self::$dict[$text] ?? $text;
        }
        return $args ? vsprintf($text, $args) : $text;
    }

    /**
     * Lien du sélecteur de langue : passe par /lang/{code}?back=… pour revenir sur la page affichée.
     * Après un envoi de formulaire (POST), on revient sur la page d'origine (Referer de même origine).
     */
    public static function switchUrl(string $lang): string
    {
        return url('lang/' . $lang, ['back' => self::backPath()]);
    }

    private static function backPath(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
            $origin = preg_replace('#^(https?://[^/]+).*$#', '$1', Config::baseUrl());
            $uri = ($ref !== '' && str_starts_with($ref, $origin . '/')) ? substr($ref, strlen($origin)) : '/';
        }
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $base = Config::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        parse_str((string) parse_url($uri, PHP_URL_QUERY), $q);
        unset($q['lang']);
        return '/' . ltrim($path, '/') . ($q ? '?' . http_build_query($q) : '');
    }

    /** Valide une adresse de retour : chemin interne uniquement (pas de redirection ouverte). */
    public static function safeBack(string $back): string
    {
        if ($back === '' || $back[0] !== '/' || str_starts_with($back, '//') || str_contains($back, '\\') || preg_match('/[\x00-\x1F]/', $back)) {
            return '/';
        }
        return $back;
    }
}
