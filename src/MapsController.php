<?php
declare(strict_types=1);

/**
 * Cartes Google Maps pour les textes riches.
 * La carte statique est demandée par le serveur (Maps Static API, clé gardée secrète côté serveur)
 * puis enregistrée comme une image déposée : les visiteurs et les destinataires des mails ne contactent pas Google.
 */
final class MapsController
{
    public const KEY_SETTING = 'maps.api_key';
    private const DEFAULT_ENDPOINT = 'https://maps.googleapis.com/maps/api/staticmap';

    public static function searchUrl(string $address): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
    }

    /** POST /maps/static : address → {link, url?, warning?} */
    public static function staticMap(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json');
        $address = trim((string) preg_replace('/\s+/u', ' ', post('address')));
        $lang = post('lang') === 'en' ? 'en' : 'fr';
        if ($address === '' || mb_strlen($address) > 200) {
            http_response_code(422);
            echo json_encode(['error' => __("Saisissez l'adresse du lieu (200 caractères au plus).")]);
            return;
        }
        $link = self::searchUrl($address);
        $key = Settings::get(self::KEY_SETTING);
        if ($key === '') {
            echo json_encode(['link' => $link, 'warning' => __("Aucune clé Google Maps n'est configurée : seul le bouton d'ouverture dans Google Maps a été inséré. Un Administrateur peut ajouter la clé dans Administration › Google Maps.")]);
            return;
        }
        $bucket = 'maps:' . (Auth::user()['id'] ?? 0);
        if (RateLimit::tooMany($bucket, 60, 3600)) {
            http_response_code(429);
            echo json_encode(['error' => __('Trop de cartes demandées : réessayez dans une heure.')]);
            return;
        }
        RateLimit::hit($bucket);
        $marker = 'color:red|' . $address;
        $url = (string) Config::get('maps.static_endpoint', self::DEFAULT_ENDPOINT) . '?' . http_build_query([
            'center' => $address, 'zoom' => 15, 'size' => '640x320', 'scale' => 2,
            'markers' => $marker, 'language' => $lang, 'key' => $key,
        ], '', '&', PHP_QUERY_RFC3986);
        try {
            $png = self::fetch($url);
        } catch (RuntimeException $ex) {
            http_response_code(502);
            echo json_encode(['error' => __('Carte indisponible : %s', $ex->getMessage()), 'link' => $link]);
            return;
        }
        $info = @getimagesizefromstring($png);
        $types = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif'];
        if (!$info || !isset($types[$info[2]])) {
            http_response_code(502);
            echo json_encode(['error' => __("Google Maps n'a pas renvoyé d'image : vérifiez la clé et que l'API « Maps Static API » est activée."), 'link' => $link]);
            return;
        }
        $sub = date('Y/m');
        $dir = APP_ROOT . '/public/uploads/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            http_response_code(500);
            echo json_encode(['error' => __('Répertoire de stockage inaccessible.')]);
            return;
        }
        $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
        file_put_contents("$dir/$name", $png);
        @chmod("$dir/$name", 0644);
        echo json_encode(['link' => $link, 'url' => url("uploads/$sub/$name")]);
    }

    private static function fetch(string $url): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException(__("L'extension PHP curl est requise pour ce connecteur."));
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_MAXFILESIZE => 5 * 1024 * 1024,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new RuntimeException($err);
        }
        if ($code !== 200) {
            // Message d'erreur de Google (texte), sans jamais renvoyer la clé
            $msg = trim(mb_substr(strip_tags((string) $body), 0, 200));
            throw new RuntimeException('HTTP ' . $code . ($msg !== '' ? ' — ' . $msg : ''));
        }
        return (string) $body;
    }

    public static function settingsForm(): void
    {
        Auth::requireAdmin();
        render('settings/maps', ['keySet' => Settings::get(self::KEY_SETTING) !== '']);
    }

    public static function settingsSave(): void
    {
        Auth::requireAdmin();
        if (!empty($_POST['api_key_clear'])) {
            Settings::set(self::KEY_SETTING, '');
        } elseif (($k = trim((string) ($_POST['api_key'] ?? ''))) !== '') {
            if (!preg_match('/^[A-Za-z0-9_-]{20,100}$/', $k)) {
                flash('error', __('Clé Google Maps invalide.'));
                redirect('admin/maps');
            }
            Settings::set(self::KEY_SETTING, $k);
        }
        flash('success', __('Configuration Google Maps enregistrée.'));
        redirect('admin/maps');
    }
}
