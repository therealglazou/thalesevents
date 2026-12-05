<?php
declare(strict_types=1);

/** Page publique d'inscription : /e/{jeton} */
final class PublicController
{
    private static function load(string $token): array
    {
        $e = EventRepo::findByToken($token);
        // Choix explicite du visiteur (sélecteur, ?lang=…), sinon langue de l'évènement
        $lang = Lang::explicit() ?? I18n::lang($e['language'] ?? null);
        Lang::use($lang);
        if (!$e || !$e['is_published']) {
            http_response_code(404);
            render('public/unavailable', ['lang' => $lang, 'token' => $token], 'layout_public');
            exit;
        }
        return [$e, $lang];
    }

    public static function show(string $token, array $extra = []): void
    {
        [$e, $lang] = self::load($token);
        render('public/event', $extra + [
            'e'      => $e,
            'lang'   => $lang,
            'dates'  => EventRepo::dates((int) $e['id']),
            'sections' => EventRepo::sections((int) $e['id']),
            'fields' => FormFields::forEvent((int) $e['id']),
            'old'    => [],
            'error'  => null,
            'fieldErrors' => [],
            'done'   => null,
        ], 'layout_public');
    }

    public static function register(string $token): void
    {
        [$e, $lang] = self::load($token);
        $old = [
            'first_name' => mb_substr(post('first_name'), 0, 100),
            'last_name'  => mb_substr(post('last_name'), 0, 100),
            'unit'       => mb_substr(post('unit'), 0, 190),
            'email'      => normalize_email(post('email')),
        ];
        $fields = FormFields::forEvent((int) $e['id']);
        [$answers, $fieldErrors, $oldAnswers] = FormFields::readAnswers($fields, $lang);
        $old += $oldAnswers;
        $fail = static function (string $key, array $fieldErrors = []) use ($token, $old, $lang): never {
            http_response_code(422);
            self::show($token, ['old' => $old, 'error' => I18n::t($key, $lang), 'fieldErrors' => $fieldErrors]);
            exit;
        };

        // Pot de miel anti-robots : champ invisible qui doit rester vide.
        if (post('website') !== '') {
            redirect('e/' . $token . '/merci');
        }
        $bucket = 'register:' . client_ip();
        if (RateLimit::tooMany($bucket, 30, 3600)) {
            $fail('too_many');
        }
        RateLimit::hit($bucket);

        if ($e['deadline_passed']) {
            $fail('closed_msg');
        }
        if ($e['hide_unit']) {
            $old['unit'] = '';
        }
        $missing = array_filter(['first_name', 'last_name', 'email'] + ($e['hide_unit'] ? [] : [3 => 'unit']), static fn($k) => $old[$k] === '');
        if ($missing || !valid_email($old['email'])) {
            $fail('invalid', $fieldErrors);
        }
        if ($fieldErrors) {
            $fail('fix_answers', $fieldErrors);
        }
        if ($e['invitation_type'] === 'restricted'
            && !Db::value('SELECT 1 FROM event_allowed_emails WHERE event_id = ? AND email = ?', [$e['id'], $old['email']])) {
            $fail('not_invited');
        }

        $status = $e['validation_mode'] === 'creator' ? 'pending' : 'confirmed';
        // Verrou sur l'évènement pour garantir le respect de la capacité en cas d'inscriptions simultanées.
        $result = Db::tx(static function () use ($e, $old, $status, $answers) {
            $cap = Db::value('SELECT capacity FROM events WHERE id = ? FOR UPDATE', [$e['id']]);
            if (Db::value('SELECT 1 FROM registrations WHERE event_id = ? AND email = ?', [$e['id'], $old['email']])) {
                return 'already';
            }
            if ($cap !== null) {
                $used = (int) Db::value('SELECT COUNT(*) FROM registrations WHERE event_id = ?', [$e['id']]);
                if ($used >= (int) $cap) {
                    return 'full_msg';
                }
            }
            Db::exec('INSERT INTO registrations (event_id, first_name, last_name, unit, email, status, created_at, confirmed_at) VALUES (?,?,?,?,?,?,?,?)',
                [$e['id'], $old['first_name'], $old['last_name'], $old['unit'], $old['email'], $status, now(), $status === 'confirmed' ? now() : null]);
            $rid = (int) Db::pdo()->lastInsertId();
            FormFields::saveAnswers($rid, $answers);
            return $rid;
        });
        if (is_string($result)) {
            $fail($result);
        }

        $reg = Db::one('SELECT * FROM registrations WHERE id = ?', [$result]);
        $fresh = EventRepo::find((int) $e['id']);
        [$s, $h] = EventMail::status($fresh, $reg, $status);
        Mailer::send($reg['email'], $s, $h, $status === 'confirmed' ? 'confirmation' : 'acknowledgement', (int) $e['id']);

        $_SESSION['registered'][$token] = $status;
        redirect('e/' . $token . '/merci');
    }

    public static function thanks(string $token): void
    {
        self::load($token);
        $status = $_SESSION['registered'][$token] ?? null;
        if (!$status) {
            redirect('e/' . $token);
        }
        // Le résultat s'affiche dans la fenêtre d'inscription de la page de l'évènement
        self::show($token, ['done' => $status]);
    }
}
