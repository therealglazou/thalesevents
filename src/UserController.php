<?php
declare(strict_types=1);

final class UserController
{
    /** Valide le formulaire de compte. Retourne [données, erreurs]. */
    public static function validate(?int $userId, bool $passwordRequired): array
    {
        $d = [
            'email'      => normalize_email(post('email')),
            'first_name' => post('first_name'),
            'last_name'  => post('last_name'),
            'role'       => post('role', 'creator') === 'admin' ? 'admin' : 'creator',
            'password'   => (string) ($_POST['password'] ?? ''),
        ];
        $errors = [];
        if (!valid_email($d['email'])) {
            $errors['email'] = __('Adresse e-mail invalide.');
        } elseif (Db::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$d['email'], $userId ?? 0])) {
            $errors['email'] = __('Un compte existe déjà avec cette adresse.');
        }
        if ($d['first_name'] === '' || mb_strlen($d['first_name']) > 100) {
            $errors['first_name'] = __('Prénom obligatoire.');
        }
        if ($d['last_name'] === '' || mb_strlen($d['last_name']) > 100) {
            $errors['last_name'] = __('Nom obligatoire.');
        }
        if ($passwordRequired || $d['password'] !== '') {
            if ($err = Auth::passwordError($d['password'])) {
                $errors['password'] = $err;
            } elseif ($d['password'] !== ($_POST['password_confirm'] ?? '')) {
                $errors['password'] = __('La confirmation ne correspond pas.');
            }
        }
        return [$d, $errors];
    }

    public static function index(): void
    {
        Auth::requireAdmin();
        $users = Db::all('SELECT u.*, (SELECT COUNT(*) FROM event_creators ec WHERE ec.user_id = u.id) AS event_count FROM users u ORDER BY u.last_name, u.first_name');
        render('users/index', ['users' => $users]);
    }

    public static function createForm(): void
    {
        Auth::requireAdmin();
        render('users/form', ['u' => ['id' => null, 'email' => '', 'first_name' => '', 'last_name' => '', 'role' => 'creator'], 'errors' => []]);
    }

    public static function create(): void
    {
        Auth::requireAdmin();
        [$d, $errors] = self::validate(null, true);
        if ($errors) {
            render('users/form', ['u' => ['id' => null] + $d, 'errors' => $errors]);
            return;
        }
        Db::insert('INSERT INTO users (email, first_name, last_name, password_hash, role, created_at) VALUES (?,?,?,?,?,?)',
            [$d['email'], $d['first_name'], $d['last_name'], password_hash($d['password'], PASSWORD_DEFAULT), $d['role'], now()]);
        flash('success', $d['role'] === 'admin' ? __('Compte Administrateur créé pour %s.', $d['email']) : __('Compte Créateur créé pour %s.', $d['email']));
        redirect('admin/users');
    }

    private static function load(string $id): array
    {
        $u = Db::one('SELECT * FROM users WHERE id = ?', [(int) $id]);
        if (!$u) {
            abort(404);
        }
        return $u;
    }

    public static function editForm(string $id): void
    {
        Auth::requireAdmin();
        render('users/form', ['u' => self::load($id), 'errors' => []]);
    }

    public static function update(string $id): void
    {
        $me = Auth::requireAdmin();
        $u = self::load($id);
        [$d, $errors] = self::validate((int) $u['id'], false);
        if ((int) $u['id'] === (int) $me['id'] && $d['role'] !== 'admin') {
            $errors['role'] = __('Vous ne pouvez pas retirer vos propres droits Administrateur.');
        }
        if ($errors) {
            render('users/form', ['u' => ['id' => $u['id']] + $d, 'errors' => $errors]);
            return;
        }
        Db::exec('UPDATE users SET email = ?, first_name = ?, last_name = ?, role = ?, updated_at = ? WHERE id = ?',
            [$d['email'], $d['first_name'], $d['last_name'], $d['role'], now(), $u['id']]);
        if ($d['password'] !== '') {
            Db::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($d['password'], PASSWORD_DEFAULT), $u['id']]);
            if ((int) $u['id'] === (int) $me['id']) {
                Auth::login((int) $me['id']);
            }
        }
        flash('success', __('Compte mis à jour.'));
        redirect('admin/users');
    }

    public static function delete(string $id): void
    {
        $me = Auth::requireAdmin();
        $u = self::load($id);
        if ((int) $u['id'] === (int) $me['id']) {
            flash('error', __('Vous ne pouvez pas supprimer votre propre compte.'));
            redirect('admin/users');
        }
        Db::exec('DELETE FROM users WHERE id = ?', [$u['id']]);
        flash('success', __('Compte %s supprimé. Ses évènements restent accessibles aux Administrateurs et à leurs autres Créateurs.', $u['email']));
        redirect('admin/users');
    }
}
