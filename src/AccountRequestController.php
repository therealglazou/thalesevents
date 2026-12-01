<?php
declare(strict_types=1);

/**
 * Demandes de création de compte Créateur.
 *  - Public : formulaire /register (lié depuis la page de connexion).
 *  - Administrateurs : liste en tête de leur page d'accueil, acceptation (création du compte + mail) ou refus (suppression).
 */
final class AccountRequestController
{
    public static function form(): void
    {
        if (Auth::user()) {
            redirect('events');
        }
        render('auth/register', ['old' => [], 'errors' => []], 'layout_public');
    }

    public static function submit(): void
    {
        if (Auth::user()) {
            redirect('events');
        }
        // Pot de miel anti-robots : champ invisible qui doit rester vide.
        if (post('website') !== '') {
            $_SESSION['account_requested'] = true;
            redirect('register/sent');
        }
        $bucket = 'account-request:' . client_ip();
        if (RateLimit::tooMany($bucket, 5, 3600)) {
            http_response_code(429);
            render('auth/register', ['old' => $_POST, 'errors' => ['_' => __('Trop de demandes envoyées depuis ce poste. Réessayez dans une heure.')]], 'layout_public');
            return;
        }

        $_POST['role'] = 'creator'; // une demande publique ne peut viser qu'un compte Créateur
        [$d, $errors] = UserController::validate(null, true);
        if (!isset($errors['email']) && Db::value('SELECT 1 FROM account_requests WHERE email = ?', [$d['email']])) {
            $errors['email'] = __('Une demande de compte est déjà en attente pour cette adresse.');
        }
        if ($errors) {
            http_response_code(422);
            render('auth/register', ['old' => $_POST, 'errors' => $errors], 'layout_public');
            return;
        }
        RateLimit::hit($bucket);
        try {
            Db::exec('INSERT INTO account_requests (email, first_name, last_name, password_hash, language, ip, created_at) VALUES (?,?,?,?,?,?,?)',
                [$d['email'], $d['first_name'], $d['last_name'], password_hash($d['password'], PASSWORD_DEFAULT), Lang::current(), client_ip(), now()]);
        } catch (PDOException $e) {
            // Double envoi simultané : la contrainte d'unicité a déjà enregistré la demande.
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }
        $_SESSION['account_requested'] = true;
        redirect('register/sent');
    }

    public static function sent(): void
    {
        if (empty($_SESSION['account_requested'])) {
            redirect('register');
        }
        unset($_SESSION['account_requested']);
        render('auth/register_sent', [], 'layout_public');
    }

    /** Demandes en attente (page d'accueil des Administrateurs). */
    public static function pending(): array
    {
        return Db::all('SELECT id, email, first_name, last_name, language, created_at FROM account_requests ORDER BY created_at');
    }

    private static function load(string $id): array
    {
        Auth::requireAdmin();
        $r = Db::one('SELECT * FROM account_requests WHERE id = ?', [(int) $id]);
        if (!$r) {
            flash('info', __('Cette demande a déjà été traitée.'));
            redirect('events');
        }
        return $r;
    }

    public static function accept(string $id): void
    {
        $r = self::load($id);
        $name = $r['first_name'] . ' ' . $r['last_name'];
        $created = Db::tx(static function () use ($r) {
            if (Db::value('SELECT 1 FROM users WHERE email = ?', [$r['email']])) {
                Db::exec('DELETE FROM account_requests WHERE id = ?', [$r['id']]);
                return false;
            }
            Db::exec('INSERT INTO users (email, first_name, last_name, password_hash, role, created_at) VALUES (?,?,?,?,?,?)',
                [$r['email'], $r['first_name'], $r['last_name'], $r['password_hash'], 'creator', now()]);
            Db::exec('DELETE FROM account_requests WHERE id = ?', [$r['id']]);
            return true;
        });
        if (!$created) {
            flash('warning', __('Un compte existe déjà pour %s : la demande a été retirée.', $r['email']));
            redirect('events');
        }

        // Mail d'acceptation, dans la langue utilisée par le demandeur
        [$subject, $html] = Lang::with($r['language'], static fn() => [
            __('Votre compte ThalesEvents est créé'),
            View::partial('mail/account_accepted', ['r' => $r, 'loginUrl' => url('login', ['lang' => $r['language']])]),
        ]);
        $err = Mailer::send($r['email'], $subject, $html, 'account');
        $err
            ? flash('warning', __('Compte Créateur créé pour %s.', $name) . ' ' . __("Le mail n'a pas pu être envoyé : %s", $err))
            : flash('success', __('Compte Créateur créé pour %s. Un mail de confirmation lui a été envoyé.', $name));
        redirect('events');
    }

    public static function refuse(string $id): void
    {
        $r = self::load($id);
        Db::exec('DELETE FROM account_requests WHERE id = ?', [$r['id']]);
        flash('success', __('La demande de %s a été refusée et retirée.', $r['first_name'] . ' ' . $r['last_name']));
        redirect('events');
    }
}
