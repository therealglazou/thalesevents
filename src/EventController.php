<?php
declare(strict_types=1);

final class EventController
{
    private const MAX_RECIPIENTS = 2000;

    // ------------------------------------------------------------------ listes

    public static function index(): void
    {
        $u = Auth::requireLogin();
        $all = Auth::isAdmin() && query('scope', 'all') === 'all';
        render('events/index', ['events' => EventRepo::listFor($u, $all), 'scopeAll' => $all]);
    }

    // ------------------------------------------------------------------ création / édition

    private static function blank(): array
    {
        return [
            'id' => null, 'type' => 'seminar', 'format' => 'onsite', 'language' => 'fr',
            'title_fr' => '', 'title_en' => '', 'description_fr' => '', 'description_en' => '',
            'location_fr' => '', 'location_en' => '', 'authority_fr' => '', 'authority_en' => '',
            'invitation_type' => 'open', 'validation_mode' => 'none', 'capacity' => null,
            'registration_deadline' => '', 'is_published' => 0,
        ];
    }

    public static function createForm(): void
    {
        Auth::requireLogin();
        render('events/form', ['e' => self::blank(), 'dates' => [['event_date' => '', 'start_time' => '09:00', 'end_time' => '12:00']], 'allowed' => '', 'errors' => []]);
    }

    /** Lit et valide le formulaire d'évènement. Retourne [données, dates, adresses autorisées, erreurs]. */
    private static function readForm(?array $existing): array
    {
        $errors = [];
        $d = [];
        $d['type'] = post('type') === 'webinar' ? 'webinar' : 'seminar';
        $d['format'] = $d['type'] === 'webinar' ? 'remote' : (post('format') === 'hybrid' ? 'hybrid' : 'onsite');
        $d['language'] = I18n::lang(post('language'));
        foreach (['fr', 'en'] as $l) {
            $d["title_$l"] = post("title_$l");
            $d["description_$l"] = HtmlSanitizer::clean($_POST["description_$l"] ?? '');
            $d["location_$l"] = post("location_$l");
            $d["authority_$l"] = post("authority_$l");
            // Seul le titre français est obligatoire ; à défaut de contenu anglais, la version française est affichée.
            if ($l === 'fr' && $d['title_fr'] === '') {
                $errors['title_fr'] = 'Le titre en français est obligatoire.';
            }
            foreach (['title', 'location', 'authority'] as $f) {
                if (mb_strlen($d["{$f}_$l"]) > 255) {
                    $errors["{$f}_$l"] = 'Ce champ est limité à 255 caractères.';
                }
            }
            if (strlen($d["description_$l"]) > 1_000_000) {
                $errors["description_$l"] = 'Description trop longue.';
            }
        }
        $d['invitation_type'] = post('invitation_type') === 'restricted' ? 'restricted' : 'open';
        $d['validation_mode'] = post('validation_mode') === 'creator' ? 'creator' : 'none';

        $cap = post('capacity');
        if ($cap === '') {
            $d['capacity'] = null;
            if ($d['type'] === 'seminar') {
                $errors['capacity'] = 'Un Séminaire doit indiquer la capacité maximale (places assises) du lieu.';
            }
        } elseif (!ctype_digit($cap) || (int) $cap < 1 || (int) $cap > 1_000_000) {
            $errors['capacity'] = 'La capacité doit être un nombre entier positif.';
            $d['capacity'] = null;
        } else {
            $d['capacity'] = (int) $cap;
        }
        if ($existing && $d['capacity'] !== null) {
            $used = $existing['confirmed_count'] + $existing['pending_count'];
            if ($d['capacity'] < $used) {
                $errors['capacity'] = "La capacité ne peut pas être inférieure au nombre d'inscriptions et de demandes en cours ($used).";
            }
        }

        $deadline = DateTime::createFromFormat('Y-m-d\TH:i', post('registration_deadline'));
        if (!$deadline) {
            $errors['registration_deadline'] = "La date limite d'inscription est obligatoire.";
            $d['registration_deadline'] = post('registration_deadline');
        } else {
            $d['registration_deadline'] = $deadline->format('Y-m-d H:i:00');
        }

        $dates = [];
        $days = (array) ($_POST['date_day'] ?? []);
        $starts = (array) ($_POST['date_start'] ?? []);
        $ends = (array) ($_POST['date_end'] ?? []);
        foreach ($days as $i => $day) {
            $day = is_string($day) ? trim($day) : '';
            $s = is_string($starts[$i] ?? null) ? trim($starts[$i]) : '';
            $en = is_string($ends[$i] ?? null) ? trim($ends[$i]) : '';
            if ($day === '' && $s === '' && $en === '') {
                continue;
            }
            $row = ['event_date' => $day, 'start_time' => $s, 'end_time' => $en];
            $dates[] = $row;
            $okDay = DateTime::createFromFormat('Y-m-d', $day) !== false;
            $okTimes = preg_match('/^\d{2}:\d{2}$/', $s) && preg_match('/^\d{2}:\d{2}$/', $en);
            if (!$okDay || !$okTimes) {
                $errors['dates'] = 'Chaque date doit comporter un jour, une heure de début et une heure de fin.';
            } elseif ($s >= $en) {
                $errors['dates'] = "L'heure de fin doit être postérieure à l'heure de début.";
            }
        }
        if (!$dates) {
            $errors['dates'] = 'Indiquez au moins une date.';
            $dates[] = ['event_date' => '', 'start_time' => '', 'end_time' => ''];
        }
        if (count($dates) > 100) {
            $errors['dates'] = '100 dates maximum.';
        }
        usort($dates, static fn($a, $b) => strcmp($a['event_date'] . $a['start_time'], $b['event_date'] . $b['start_time']));

        $allowedText = (string) ($_POST['allowed_emails'] ?? '');
        [$allowed, $badAllowed] = parse_email_list($allowedText);
        if ($d['invitation_type'] === 'restricted' && $badAllowed) {
            $errors['allowed_emails'] = 'Adresses invalides : ' . implode(', ', array_slice($badAllowed, 0, 5));
        }
        return [$d, $dates, $allowed, $allowedText, $errors];
    }

    private static function saveDates(int $eventId, array $dates): void
    {
        Db::exec('DELETE FROM event_dates WHERE event_id = ?', [$eventId]);
        foreach ($dates as $dt) {
            Db::exec('INSERT INTO event_dates (event_id, event_date, start_time, end_time) VALUES (?,?,?,?)',
                [$eventId, $dt['event_date'], $dt['start_time'] . ':00', $dt['end_time'] . ':00']);
        }
    }

    private static function saveAllowed(int $eventId, string $type, array $allowed): void
    {
        Db::exec('DELETE FROM event_allowed_emails WHERE event_id = ?', [$eventId]);
        if ($type === 'restricted') {
            EventRepo::addAllowedEmails($eventId, $allowed);
        }
    }

    public static function create(): void
    {
        $u = Auth::requireLogin();
        [$d, $dates, $allowed, $allowedText, $errors] = self::readForm(null);
        if ($errors) {
            render('events/form', ['e' => $d + self::blank(), 'dates' => $dates, 'allowed' => $allowedText, 'errors' => $errors]);
            return;
        }
        $id = Db::tx(static function () use ($d, $dates, $allowed, $u) {
            $cols = array_keys($d);
            $id = Db::insert(
                'INSERT INTO events (' . implode(',', $cols) . ', public_token, created_by, created_at) VALUES (' . str_repeat('?,', count($cols)) . '?,?,?)',
                [...array_values($d), random_token(24), $u['id'], now()]
            );
            Db::exec('INSERT INTO event_creators (event_id, user_id, added_at) VALUES (?,?,?)', [$id, $u['id'], now()]);
            self::saveDates($id, $dates);
            self::saveAllowed($id, $d['invitation_type'], $allowed);
            return $id;
        });
        flash('success', 'Évènement créé. Mettez-le en ligne pour pouvoir envoyer les invitations.');
        redirect('events/' . $id);
    }

    private static function load(string $id): array
    {
        Auth::requireLogin();
        $e = EventRepo::find((int) $id);
        if (!$e) {
            abort(404);
        }
        if (!Auth::canManageEvent((int) $e['id'])) {
            abort(403, "Vous n'êtes pas Créateur de cet évènement.");
        }
        return $e;
    }

    public static function show(string $id, array $extra = []): void
    {
        $e = self::load($id);
        $tab = $extra['tab'] ?? query('tab', 'details');
        $tabs = ['details', 'invitations', 'communication', 'registrations', 'noresponse', 'sharing'];
        if (!in_array($tab, $tabs, true)) {
            $tab = 'details';
        }
        $dates = EventRepo::dates((int) $e['id']);
        $allowed = implode("\n", array_column(EventRepo::allowedEmails((int) $e['id']), 'email'));
        $creators = EventRepo::creators((int) $e['id']);
        $creatorIds = array_column($creators, 'id');
        $candidates = array_filter(
            Db::all('SELECT id, email, first_name, last_name, role FROM users ORDER BY last_name, first_name'),
            static fn($u) => !in_array($u['id'], $creatorIds)
        );
        render('events/show', $extra + [
            'e'             => $e,
            'tab'           => $tab,
            'dates'         => array_map(static fn($d) => ['event_date' => $d['event_date'], 'start_time' => substr($d['start_time'], 0, 5), 'end_time' => substr($d['end_time'], 0, 5)], $dates),
            'allowed'       => $allowed,
            'creators'      => $creators,
            'candidates'    => $candidates,
            'registrations' => EventRepo::registrations((int) $e['id']),
            'nonResponders' => EventRepo::nonResponders((int) $e['id']),
            'invitedCount'  => EventRepo::invitationCount((int) $e['id']),
            'errors'        => [],
        ]);
    }

    public static function update(string $id): void
    {
        $e = self::load($id);
        [$d, $dates, $allowed, $allowedText, $errors] = self::readForm($e);
        if ($errors) {
            flash('error', 'Le formulaire contient des erreurs.');
            self::show($id, ['tab' => 'details', 'formE' => $d + $e, 'formDates' => $dates, 'formAllowed' => $allowedText, 'errors' => $errors]);
            return;
        }
        Db::tx(static function () use ($d, $dates, $allowed, $e) {
            $set = implode(', ', array_map(static fn($c) => "$c = ?", array_keys($d)));
            Db::exec("UPDATE events SET $set, updated_at = ? WHERE id = ?", [...array_values($d), now(), $e['id']]);
            self::saveDates((int) $e['id'], $dates);
            self::saveAllowed((int) $e['id'], $d['invitation_type'], $allowed);
        });
        flash('success', 'Évènement enregistré.');
        redirect('events/' . $e['id']);
    }

    public static function delete(string $id): void
    {
        $e = self::load($id);
        Db::exec('DELETE FROM events WHERE id = ?', [$e['id']]);
        flash('success', '« ' . EventRepo::title($e, 'fr') . ' » a été supprimé.');
        redirect('events');
    }

    public static function publish(string $id): void
    {
        $e = self::load($id);
        Db::exec('UPDATE events SET is_published = 1, updated_at = ? WHERE id = ?', [now(), $e['id']]);
        flash('success', "L'évènement est en ligne : " . EventRepo::publicUrl($e));
        redirect('events/' . $e['id']);
    }

    public static function unpublish(string $id): void
    {
        $e = self::load($id);
        Db::exec('UPDATE events SET is_published = 0, updated_at = ? WHERE id = ?', [now(), $e['id']]);
        flash('success', "La mise en ligne a été annulée : la page d'inscription n'est plus accessible. Son adresse reste inchangée.");
        redirect('events/' . $e['id']);
    }

    // ------------------------------------------------------------------ partage

    public static function addCreator(string $id): void
    {
        $e = self::load($id);
        $uid = (int) post('user_id');
        if (!Db::value('SELECT id FROM users WHERE id = ?', [$uid])) {
            flash('error', 'Compte introuvable.');
        } else {
            Db::exec('INSERT IGNORE INTO event_creators (event_id, user_id, added_at) VALUES (?,?,?)', [$e['id'], $uid, now()]);
            flash('success', 'Le compte a été associé à cet évènement.');
        }
        redirect('events/' . $e['id'], ['tab' => 'sharing']);
    }

    public static function removeCreator(string $id, string $uid): void
    {
        $e = self::load($id);
        $count = (int) Db::value('SELECT COUNT(*) FROM event_creators WHERE event_id = ?', [$e['id']]);
        if ($count <= 1) {
            flash('error', "Un évènement doit conserver au moins un Créateur.");
        } else {
            Db::exec('DELETE FROM event_creators WHERE event_id = ? AND user_id = ?', [$e['id'], (int) $uid]);
            flash('success', 'Créateur retiré de l\'évènement.');
            if ((int) $uid === Auth::id() && !Auth::isAdmin()) {
                redirect('events');
            }
        }
        redirect('events/' . $e['id'], ['tab' => 'sharing']);
    }

    // ------------------------------------------------------------------ envois

    /** Destinataires saisis + fichier texte. */
    private static function recipients(): array
    {
        try {
            $text = post('emails') . "\n" . uploaded_email_file('emails_file');
        } catch (RuntimeException $ex) {
            return [[], [], $ex->getMessage()];
        }
        [$valid, $invalid] = parse_email_list($text);
        return [$valid, $invalid, null];
    }

    private static function reportSend(int $sent, array $failed, array $invalid, array $skipped = []): void
    {
        if ($sent) {
            flash('success', "$sent message(s) envoyé(s).");
        }
        if ($failed) {
            flash('error', count($failed) . ' échec(s) : ' . implode(' ; ', array_slice(array_map(static fn($m, $er) => "$m ($er)", array_keys($failed), $failed), 0, 5)));
        }
        if ($invalid) {
            flash('warning', count($invalid) . ' adresse(s) ignorée(s) car invalide(s) : ' . implode(', ', array_slice($invalid, 0, 10)));
        }
        if ($skipped) {
            flash('info', count($skipped) . ' adresse(s) déjà inscrite(s) ou en demande, non réinvitée(s) : ' . implode(', ', array_slice($skipped, 0, 10)));
        }
    }

    public static function invite(string $id): void
    {
        $e = self::load($id);
        if (!$e['is_published']) {
            flash('error', "Mettez l'évènement en ligne avant d'envoyer les invitations : le lien d'inscription doit être actif.");
            redirect('events/' . $e['id'], ['tab' => 'invitations']);
        }
        [$emails, $invalid, $err] = self::recipients();
        if ($err || !$emails) {
            flash('error', $err ?: 'Aucune adresse valide à inviter.');
            self::reportSend(0, [], $invalid);
            redirect('events/' . $e['id'], ['tab' => 'invitations']);
        }
        if (count($emails) > self::MAX_RECIPIENTS) {
            flash('error', 'Envoi limité à ' . self::MAX_RECIPIENTS . ' destinataires par lot.');
            redirect('events/' . $e['id'], ['tab' => 'invitations']);
        }
        set_time_limit(0);
        $registered = array_flip(array_column(Db::all('SELECT email FROM registrations WHERE event_id = ?', [$e['id']]), 'email'));
        if ($e['invitation_type'] === 'restricted') {
            EventRepo::addAllowedEmails((int) $e['id'], $emails);
        }
        [$subject, $html] = EventMail::invitation($e);
        $sent = 0;
        $failed = [];
        $skipped = [];
        foreach ($emails as $m) {
            if (isset($registered[$m])) {
                $skipped[] = $m;
                continue;
            }
            $error = Mailer::send($m, $subject, $html, 'invitation', (int) $e['id']);
            if ($error) {
                $failed[$m] = $error;
                continue;
            }
            $sent++;
            Db::exec('INSERT INTO invitations (event_id, email, first_sent_at, last_sent_at, send_count) VALUES (?,?,?,?,1)
                      ON DUPLICATE KEY UPDATE last_sent_at = VALUES(last_sent_at), send_count = send_count + 1', [$e['id'], $m, now(), now()]);
        }
        Mailer::reset();
        self::reportSend($sent, $failed, $invalid, $skipped);
        redirect('events/' . $e['id'], ['tab' => 'invitations']);
    }

    public static function mail(string $id): void
    {
        $e = self::load($id);
        $subject = mb_substr(str_replace(["\r", "\n"], ' ', post('subject')), 0, 200);
        $body = HtmlSanitizer::clean($_POST['body'] ?? '');
        [$emails, $invalid, $err] = self::recipients();
        $groups = (array) ($_POST['groups'] ?? []);
        if (in_array('confirmed', $groups, true)) {
            $emails = array_merge($emails, array_column(Db::all("SELECT email FROM registrations WHERE event_id = ? AND status = 'confirmed'", [$e['id']]), 'email'));
        }
        if (in_array('pending', $groups, true)) {
            $emails = array_merge($emails, array_column(Db::all("SELECT email FROM registrations WHERE event_id = ? AND status = 'pending'", [$e['id']]), 'email'));
        }
        if (in_array('noresponse', $groups, true)) {
            $emails = array_merge($emails, array_column(EventRepo::nonResponders((int) $e['id']), 'email'));
        }
        $emails = array_values(array_unique($emails));
        $problem = $err ?? ($subject === '' ? "L'objet du message est obligatoire." : ($body === '' ? 'Le message est vide.' : (!$emails ? 'Aucun destinataire valide.' : null)));
        if ($problem === null && count($emails) > self::MAX_RECIPIENTS) {
            $problem = 'Envoi limité à ' . self::MAX_RECIPIENTS . ' destinataires par lot.';
        }
        if ($problem) {
            flash('error', $problem);
            self::show($id, ['tab' => 'communication', 'mailOld' => ['subject' => $subject, 'body' => $body, 'emails' => post('emails'), 'groups' => $groups]]);
            return;
        }
        set_time_limit(0);
        $html = EventMail::custom($e, $body);
        $sent = 0;
        $failed = [];
        foreach ($emails as $m) {
            $error = Mailer::send($m, $subject, $html, 'communication', (int) $e['id']);
            $error ? $failed[$m] = $error : $sent++;
        }
        Mailer::reset();
        self::reportSend($sent, $failed, $invalid);
        redirect('events/' . $e['id'], ['tab' => 'communication']);
    }

    public static function previewInvitation(string $id): void
    {
        $e = self::load($id);
        [$subject, $html] = EventMail::invitation($e);
        header("Content-Security-Policy: default-src 'none'; img-src 'self' https: http: data:; style-src 'unsafe-inline'; frame-ancestors 'none'");
        echo $html;
    }

    // ------------------------------------------------------------------ inscriptions

    public static function registrationAction(string $id, string $rid, string $action): void
    {
        $e = self::load($id);
        $reg = Db::one('SELECT * FROM registrations WHERE id = ? AND event_id = ?', [(int) $rid, $e['id']]);
        if (!$reg) {
            abort(404);
        }
        $name = $reg['first_name'] . ' ' . $reg['last_name'];
        switch ($action) {
            case 'confirm':
                if ($reg['status'] !== 'confirmed') {
                    Db::exec("UPDATE registrations SET status = 'confirmed', confirmed_at = ? WHERE id = ?", [now(), $reg['id']]);
                    [$s, $h] = EventMail::status($e, $reg, 'confirmed');
                    $err = Mailer::send($reg['email'], $s, $h, 'confirmation', (int) $e['id']);
                    flash($err ? 'warning' : 'success', "Inscription de $name confirmée." . ($err ? " Le mail n'a pas pu être envoyé : $err" : ' Un mail lui a été envoyé.'));
                }
                break;
            case 'unconfirm':
                if ($e['validation_mode'] !== 'creator') {
                    flash('error', 'La dé-confirmation n\'est possible que pour les évènements avec validation par un Créateur.');
                } elseif ($reg['status'] === 'confirmed') {
                    Db::exec("UPDATE registrations SET status = 'pending', confirmed_at = NULL WHERE id = ?", [$reg['id']]);
                    [$s, $h] = EventMail::status($e, $reg, 'unconfirmed');
                    $err = Mailer::send($reg['email'], $s, $h, 'status', (int) $e['id']);
                    flash($err ? 'warning' : 'success', "L'inscription de $name est repassée en attente." . ($err ? " Le mail n'a pas pu être envoyé : $err" : ''));
                }
                break;
            case 'delete':
                Db::exec('DELETE FROM registrations WHERE id = ?', [$reg['id']]);
                flash('success', "L'inscription de $name a été supprimée.");
                break;
            default:
                abort(404);
        }
        redirect('events/' . $e['id'], ['tab' => 'registrations']);
    }

    public static function export(string $id): void
    {
        $e = self::load($id);
        $rows = EventRepo::registrations((int) $e['id']);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', EventRepo::title($e, 'fr')) ?: 'evenement')), '-');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="inscriptions-' . ($slug ?: 'evenement') . '-' . date('Ymd') . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $cell = static fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v; // anti-injection de formules
        fputcsv($out, ['Nom', 'Prénom', 'Unité', 'Adresse e-mail', 'Statut', 'Date de la demande', 'Date de confirmation'], ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map($cell, [
                $r['last_name'], $r['first_name'], $r['unit'], $r['email'],
                $r['status'] === 'confirmed' ? 'Confirmée' : 'En attente',
                fmt_datetime($r['created_at']), $r['confirmed_at'] ? fmt_datetime($r['confirmed_at']) : '',
            ]), ';');
        }
        fclose($out);
    }

    // ------------------------------------------------------------------ images du texte riche

    public static function upload(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json');
        $f = $_FILES['image'] ?? null;
        $fail = static function (string $msg): never {
            http_response_code(422);
            echo json_encode(['error' => $msg]);
            exit;
        };
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $fail('Téléversement impossible.');
        }
        if ($f['size'] > 5 * 1024 * 1024) {
            $fail('Image trop volumineuse (5 Mo maximum).');
        }
        $info = @getimagesize($f['tmp_name']);
        $types = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($types[$info[2]])) {
            $fail('Format accepté : PNG, JPEG, GIF ou WebP.');
        }
        $sub = date('Y/m');
        $dir = APP_ROOT . '/public/uploads/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $fail('Répertoire de stockage inaccessible.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) {
            $fail('Enregistrement impossible.');
        }
        @chmod("$dir/$name", 0644);
        echo json_encode(['url' => url("uploads/$sub/$name")]);
    }
}
