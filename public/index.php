<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

// En-têtes de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' https: data:; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
if (Config::isHttps()) {
    header('Strict-Transport-Security: max-age=31536000');
}
header('Content-Type: text/html; charset=utf-8');

set_exception_handler(static function (Throwable $e): void {
    error_log('[ThalesEvents] ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo View::render('error', ['code' => 500, 'title' => __('Erreur interne'), 'message' => Config::get('debug') ? $e->getMessage() : __("Une erreur inattendue s'est produite.")], 'layout_public');
});

Schema::ensureUpToDate();
Auth::startSession();
Lang::init();

// Premier lancement : création du compte Administrateur initial.
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = Config::basePath();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path !== '/setup' && !str_starts_with($path, '/e/') && !str_starts_with($path, '/lang/') && (int) Db::value('SELECT COUNT(*) FROM users') === 0) {
    redirect('setup');
}

$r = new Router();

$r->get('/', static fn() => redirect(Auth::user() ? 'events' : 'login'));
// Sélecteur de langue, disponible sur toutes les pages
$r->get('/lang/{code}', static function (string $code): void {
    Lang::remember($code);
    redirect(Lang::safeBack(query('back', '/')));
});
$r->get('/setup', [AuthController::class, 'setupForm']);
$r->post('/setup', [AuthController::class, 'setup']);
$r->get('/login', [AuthController::class, 'loginForm']);
$r->post('/login', [AuthController::class, 'login']);
$r->get('/register', [AccountRequestController::class, 'form']);
$r->post('/register', [AccountRequestController::class, 'submit']);
$r->get('/register/sent', [AccountRequestController::class, 'sent']);
$r->post('/admin/account-requests/{id}/accept', [AccountRequestController::class, 'accept']);
$r->post('/admin/account-requests/{id}/refuse', [AccountRequestController::class, 'refuse']);
$r->post('/logout', [AuthController::class, 'logout']);
$r->get('/profile', [AuthController::class, 'profileForm']);
$r->post('/profile', [AuthController::class, 'profile']);

$r->get('/admin/users', [UserController::class, 'index']);
$r->get('/admin/users/new', [UserController::class, 'createForm']);
$r->post('/admin/users/new', [UserController::class, 'create']);
$r->get('/admin/users/{id}', [UserController::class, 'editForm']);
$r->post('/admin/users/{id}', [UserController::class, 'update']);
$r->post('/admin/users/{id}/delete', [UserController::class, 'delete']);
$r->get('/admin/mail', [SettingsController::class, 'mailForm']);
$r->post('/admin/mail', [SettingsController::class, 'mailSave']);
$r->post('/admin/mail/test', [SettingsController::class, 'mailTest']);
$r->get('/admin/maps', [MapsController::class, 'settingsForm']);
$r->post('/admin/maps', [MapsController::class, 'settingsSave']);
$r->post('/maps/static', [MapsController::class, 'staticMap']);

$r->get('/events', [EventController::class, 'index']);
$r->get('/events/new', [EventController::class, 'createForm']);
$r->post('/events/new', [EventController::class, 'create']);
$r->post('/events/form-preview', [EventController::class, 'previewForm']);
$r->get('/events/{id}', [EventController::class, 'show']);
$r->post('/events/{id}', [EventController::class, 'update']);
$r->post('/events/{id}/delete', [EventController::class, 'delete']);
$r->post('/events/{id}/publish', [EventController::class, 'publish']);
$r->post('/events/{id}/unpublish', [EventController::class, 'unpublish']);
$r->post('/events/{id}/creators', [EventController::class, 'addCreator']);
$r->post('/events/{id}/creators/{uid}/remove', [EventController::class, 'removeCreator']);
$r->post('/events/{id}/invite', [EventController::class, 'invite']);
$r->post('/events/{id}/mail', [EventController::class, 'mail']);
$r->post('/events/{id}/registrations/{rid}/{action}', [EventController::class, 'registrationAction']);
$r->get('/events/{id}/export', [EventController::class, 'export']);
$r->post('/events/{id}/fields/copy', [EventController::class, 'copyFields']);
$r->get('/events/{id}/preview', [EventController::class, 'previewInvitation']);
$r->post('/upload', [EventController::class, 'upload']);
$r->get('/snippets', [SnippetController::class, 'index']);
$r->post('/snippets', [SnippetController::class, 'save']);
$r->get('/snippets/{id}', [SnippetController::class, 'show']);
$r->post('/snippets/{id}/delete', [SnippetController::class, 'delete']);

$r->get('/e/{token}/calendar', [CalendarController::class, 'ics']);
$r->get('/e/{token}', [PublicController::class, 'show']);
$r->post('/e/{token}', [PublicController::class, 'register']);
$r->get('/e/{token}/merci', [PublicController::class, 'thanks']);

$r->dispatch($method, $path);
