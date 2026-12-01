<?php
declare(strict_types=1);
/**
 * Installation / mise à jour de ThalesEvents (appelé par install.sh / install-macos.sh).
 * Paramètres lus dans l'environnement (évite d'exposer le mot de passe dans la liste des processus) :
 *   TE_BASE_URL, TE_LISTEN, TE_DB_HOST, TE_DB_PORT, TE_DB_NAME, TE_DB_USER, TE_DB_PASS, TE_DB_SOCKET, TE_TIMEZONE
 * Usage : php bin/install.php [check|install|listen]
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__);
$mode = $argv[1] ?? 'install';

function out(string $m): void { fwrite(STDOUT, $m . PHP_EOL); }
function fail(string $m): never { fwrite(STDERR, "\033[31mERREUR\033[0m : $m" . PHP_EOL); exit(1); }

if ($mode === 'check') {
    $errors = [];
    if (PHP_VERSION_ID < 80100) {
        $errors[] = 'PHP 8.1 ou supérieur est requis (version actuelle : ' . PHP_VERSION . ').';
    }
    foreach (['pdo_mysql', 'mbstring', 'dom', 'sodium', 'openssl', 'json', 'session', 'fileinfo'] as $ext) {
        if (!extension_loaded($ext)) {
            $errors[] = "Extension PHP manquante : $ext";
        }
    }
    if (!extension_loaded('curl')) {
        out("Avertissement : l'extension curl est absente. Les connecteurs EWS et Microsoft Graph ne seront pas disponibles (SMTP reste utilisable).");
    }
    if (!extension_loaded('gd') && !function_exists('getimagesize')) {
        $errors[] = 'Fonction getimagesize indisponible.';
    }
    if ($errors) {
        fail(implode(PHP_EOL . '  ', $errors));
    }
    out('PHP ' . PHP_VERSION . ' : OK');
    exit(0);
}

if ($mode === 'listen') {
    // Affiche l'adresse d'écoute configurée (utilisé par le script de lancement)
    $c = is_file("$root/config/config.php") ? require "$root/config/config.php" : [];
    out($c['listen'] ?? '127.0.0.1:8080');
    exit(0);
}

$env = static fn(string $k, string $d = ''): string => (string) (getenv($k) !== false ? getenv($k) : $d);
$baseUrl = rtrim($env('TE_BASE_URL'), '/');
if (!preg_match('#^https?://[^/\s]+(/[^\s]*)?$#i', $baseUrl)) {
    fail("URL de base invalide : « $baseUrl » (exemple : https://events.exemple.com ou http://localhost:8080)");
}
$db = [
    'host'   => $env('TE_DB_HOST', '127.0.0.1'),
    'port'   => (int) $env('TE_DB_PORT', '3306'),
    'name'   => $env('TE_DB_NAME', 'thalesevents'),
    'user'   => $env('TE_DB_USER', 'thalesevents'),
    'pass'   => $env('TE_DB_PASS'),
    'socket' => $env('TE_DB_SOCKET'),
];
if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $db['name'])) {
    fail('Nom de base invalide (lettres, chiffres et _ uniquement).');
}

require "$root/src/Db.php";
out('Connexion au serveur MySQL ' . ($db['socket'] ?: $db['host'] . ':' . $db['port']) . '…');
try {
    $pdo = Db::connect($db, false);
} catch (PDOException $e) {
    fail('Connexion MySQL impossible : ' . $e->getMessage());
}
try {
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $db['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
} catch (PDOException $e) {
    out("Base non créée automatiquement (droits insuffisants ?) : on suppose qu'elle existe déjà.");
}
try {
    $pdo = Db::connect($db, true);
} catch (PDOException $e) {
    fail("Accès à la base « {$db['name']} » impossible : " . $e->getMessage());
}

out('Création / mise à jour du schéma…');
$sql = (string) file_get_contents("$root/database/schema.sql");
$sql = preg_replace('/^--.*$/m', '', $sql);
foreach (array_filter(array_map('trim', explode(';', (string) $sql))) as $stmt) {
    try {
        $pdo->exec($stmt);
    } catch (PDOException $e) {
        fail('Erreur SQL : ' . $e->getMessage());
    }
}

$configFile = "$root/config/config.php";
$existing = is_file($configFile) ? (require $configFile) : [];
$host = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
$port = parse_url($baseUrl, PHP_URL_PORT) ?: 8080;
$defaultListen = (in_array($host, ['localhost', '127.0.0.1'], true) ? '127.0.0.1' : '0.0.0.0') . ':' . $port;
$listen = $env('TE_LISTEN', $existing['listen'] ?? $defaultListen);
if (!preg_match('/^[0-9a-zA-Z.\-\[\]:]+:\d{2,5}$/', $listen)) {
    fail("Adresse d'écoute invalide : $listen (format hôte:port)");
}
$tz = $env('TE_TIMEZONE', $existing['timezone'] ?? 'Europe/Paris');
try {
    new DateTimeZone($tz);
} catch (Throwable $e) {
    fail("Fuseau horaire inconnu : $tz");
}

$config = [
    'base_url'   => $baseUrl,
    'listen'     => $listen,
    'timezone'   => $tz,
    'debug'      => (bool) ($existing['debug'] ?? false),
    'app_secret' => $existing['app_secret'] ?? bin2hex(random_bytes(32)),
    'db'         => $db,
];
@mkdir("$root/config", 0700, true);
$content = "<?php\n// Généré par l'installeur ThalesEvents le " . date('Y-m-d H:i:s') . " – ne pas diffuser (contient des secrets)\nreturn " . var_export($config, true) . ";\n";
if (file_put_contents($configFile, $content, LOCK_EX) === false) {
    fail("Écriture impossible de $configFile");
}
chmod($configFile, 0600);

foreach (['storage/logs', 'storage/sessions', 'storage/mail', 'public/uploads'] as $dir) {
    if (!is_dir("$root/$dir")) {
        mkdir("$root/$dir", $dir === 'public/uploads' ? 0755 : 0700, true);
    }
}
$users = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
out('Configuration écrite dans config/config.php');
out($users === 0 ? 'Premier lancement : le compte Administrateur vous sera demandé à la première connexion.' : "$users compte(s) existant(s) conservé(s).");
