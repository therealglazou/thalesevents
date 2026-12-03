<?php
declare(strict_types=1);

final class Auth
{
    private const IDLE_TIMEOUT = 7200; // 2 h
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function startSession(): void
    {
        $dir = APP_ROOT . '/storage/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
        session_name('THALESEVENTS');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => (Config::basePath() ?: '') . '/',
            'secure'   => Config::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::IDLE_TIMEOUT);
        session_start();

        if (isset($_SESSION['uid'])) {
            if (time() - (int) ($_SESSION['last_seen'] ?? 0) > self::IDLE_TIMEOUT) {
                self::logout();
                session_start();
                flash('info', __('Votre session a expiré, veuillez vous reconnecter.'));
            } else {
                $_SESSION['last_seen'] = time();
            }
        }
    }

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            if (!empty($_SESSION['uid'])) {
                self::$user = Db::one('SELECT id, email, first_name, last_name, role FROM users WHERE id = ?', [$_SESSION['uid']]);
                // Invalidation si le mot de passe a été changé ailleurs.
                if (self::$user && ($_SESSION['pwv'] ?? '') !== self::passwordVersion((int) self::$user['id'])) {
                    self::$user = null;
                }
                if (!self::$user) {
                    unset($_SESSION['uid']);
                }
            }
        }
        return self::$user;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function requireLogin(): array
    {
        $u = self::user();
        if (!$u) {
            redirect('login');
        }
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = self::requireLogin();
        if ($u['role'] !== 'admin') {
            abort(403, __('Cette page est réservée aux Administrateurs.'));
        }
        return $u;
    }

    public static function attempt(string $email, string $password): bool
    {
        $row = Db::one('SELECT * FROM users WHERE email = ?', [normalize_email($email)]);
        // Vérification à temps constant même si le compte n'existe pas.
        $hash = $row['password_hash'] ?? password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $ok = password_verify($password, $hash) && $row !== null;
        if ($ok) {
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
            }
            self::login((int) $row['id']);
        }
        return $ok;
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $userId;
        $_SESSION['pwv'] = self::passwordVersion($userId);
        $_SESSION['last_seen'] = time();
        self::$loaded = false;
        Csrf::rotate();
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = true;
    }

    /** Empreinte du hash courant : change si le mot de passe change. */
    private static function passwordVersion(int $userId): string
    {
        $hash = (string) Db::value('SELECT password_hash FROM users WHERE id = ?', [$userId]);
        return hash_hmac('sha256', $hash, (string) Config::get('app_secret'));
    }

    public static function passwordError(string $password): ?string
    {
        if (mb_strlen($password) < 12) {
            return __('Le mot de passe doit contenir au moins 12 caractères.');
        }
        if (!preg_match('/[a-zA-Z]/', $password) || !preg_match('/\d/', $password)) {
            return __('Le mot de passe doit contenir au moins une lettre et un chiffre.');
        }
        if (strlen($password) > 1024) {
            return __('Mot de passe trop long.');
        }
        return null;
    }

    /** Un utilisateur peut-il gérer cet évènement ? (Créateur associé ou Administrateur) */
    public static function canManageEvent(int $eventId): bool
    {
        if (self::isAdmin()) {
            return true;
        }
        return (bool) Db::value('SELECT 1 FROM event_creators WHERE event_id = ? AND user_id = ?', [$eventId, self::id()]);
    }
}
