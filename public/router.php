<?php
// Routeur pour le serveur intégré PHP (php -S) : ne sert en direct que les fichiers statiques autorisés.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$config = is_file(__DIR__ . '/../config/config.php') ? require __DIR__ . '/../config/config.php' : [];
$base = rtrim((string) (parse_url($config['base_url'] ?? '', PHP_URL_PATH) ?? ''), '/');
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
if (preg_match('#^/(assets|uploads)/[A-Za-z0-9_./-]+\.(css|js|png|jpe?g|gif|webp|svg|ico|woff2?)$#', $path) && !str_contains($path, '..')) {
    $file = __DIR__ . $path;
    if (is_file($file)) {
        $types = ['css' => 'text/css', 'js' => 'application/javascript', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                  'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2'];
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        header('Content-Type: ' . $types[$ext]);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=86400');
        if (str_starts_with($path, '/uploads/')) {
            header("Content-Security-Policy: default-src 'none'; sandbox");
        }
        readfile($file);
        return true;
    }
}
require __DIR__ . '/index.php';
