<?php
declare(strict_types=1);

final class AuthController
{
    private static function noUsers(): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM users') === 0;
    }

    public static function setupForm(): void
    {
        if (!self::noUsers()) {
            redirect('login');
        }
        render('auth/setup', ['old' => [], 'errors' => []], 'layout_public');
    }

    public static function setup(): void
    {
        if (!self::noUsers()) {
            redirect('login');
        }
        [$data, $errors] = UserController::validate(null, true);
        if ($errors) {
            render('auth/setup', ['old' => $_POST, 'errors' => $errors], 'layout_public');
            return;
        }
        $id = Db::insert('INSERT INTO users (email, first_name, last_name, password_hash, role, created_at) VALUES (?,?,?,?,?,?)',
            [$data['email'], $data['first_name'], $data['last_name'], password_hash($data['password'], PASSWORD_DEFAULT), 'admin', now()]);
        Auth::login($id);
        flash('success', __('Bienvenue ! Votre compte Administrateur a été créé. Pensez à configurer le connecteur Exchange.'));
        redirect('admin/mail');
    }

    public static function loginForm(): void
    {
        if (Auth::user()) {
            redirect('events');
        }
        render('auth/login', ['email' => ''], 'layout_public');
    }

    public static function login(): void
    {
        $email = normalize_email(post('email'));
        $password = (string) ($_POST['password'] ?? '');
        $bucketIp = 'login-ip:' . client_ip();
        $bucketUser = 'login-user:' . $email;
        if (RateLimit::tooMany($bucketIp, 20, 900) || RateLimit::tooMany($bucketUser, 5, 900)) {
            http_response_code(429);
            flash('error', __('Trop de tentatives de connexion. Réessayez dans 15 minutes.'));
            render('auth/login', ['email' => $email], 'layout_public');
            return;
        }
        if ($email !== '' && Auth::attempt($email, $password)) {
            RateLimit::clear($bucketUser);
            redirect('events');
        }
        RateLimit::hit($bucketIp);
        RateLimit::hit($bucketUser);
        flash('error', __('Adresse e-mail ou mot de passe incorrect.'));
        render('auth/login', ['email' => $email], 'layout_public');
    }

    public static function logout(): void
    {
        Auth::logout();
        redirect('login');
    }

    public static function profileForm(): void
    {
        $u = Auth::requireLogin();
        render('auth/profile', ['u' => $u, 'errors' => []]);
    }

    public static function profile(): void
    {
        $u = Auth::requireLogin();
        $errors = [];
        $first = post('first_name');
        $last = post('last_name');
        if ($first === '' || $last === '' || mb_strlen($first) > 100 || mb_strlen($last) > 100) {
            $errors[] = __('Nom et prénom sont obligatoires (100 caractères maximum).');
        }
        $new = (string) ($_POST['new_password'] ?? '');
        if ($new !== '') {
            $hash = (string) Db::value('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
            if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) {
                $errors[] = __('Le mot de passe actuel est incorrect.');
            } elseif ($new !== ($_POST['new_password_confirm'] ?? '')) {
                $errors[] = __('La confirmation du nouveau mot de passe ne correspond pas.');
            } elseif ($err = Auth::passwordError($new)) {
                $errors[] = $err;
            }
        }
        if ($errors) {
            render('auth/profile', ['u' => array_merge($u, ['first_name' => $first, 'last_name' => $last]), 'errors' => $errors]);
            return;
        }
        Db::exec('UPDATE users SET first_name = ?, last_name = ?, updated_at = ? WHERE id = ?', [$first, $last, now(), $u['id']]);
        if ($new !== '') {
            Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            Auth::login((int) $u['id']);
        }
        flash('success', __('Profil mis à jour.'));
        redirect('profile');
    }
}
