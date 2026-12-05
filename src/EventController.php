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
        $period = query('period') === 'past' ? 'past' : 'active'; // évènements actifs par défaut
        [$active, $past] = EventRepo::splitByTime(EventRepo::listFor($u, $all));
        render('events/index', [
            'events'          => $period === 'past' ? $past : $active,
            'period'          => $period,
            'activeCount'     => count($active),
            'pastCount'       => count($past),
            'scopeAll'        => $all,
            'accountRequests' => Auth::isAdmin() ? AccountRequestController::pending() : null,
        ]);
    }

    // ------------------------------------------------------------------ création / édition

    private static function blank(): array
    {
        return [
            'id' => null, 'type' => 'seminar', 'format' => 'onsite', 'language' => 'fr',
            'title_fr' => '', 'title_en' => '', 'description_fr' => '', 'description_en' => '',
            'location_fr' => '', 'location_en' => '', 'authority_fr' => '', 'authority_en' => '',
            'invitation_type' => 'open', 'validation_mode' => 'none', 'capacity' => null,
            'registration_deadline' => '', 'is_published' => 0, 'banner_image' => null, 'banner_title' => 0, 'hide_unit' => 0,
        ];
    }

    public static function createForm(): void
    {
        Auth::requireLogin();
        render('events/form', ['e' => self::blank(), 'dates' => [['event_date' => '', 'start_time' => '09:00', 'end_time' => '12:00']], 'allowed' => '', 'sections' => [], 'fields' => [], 'errors' => []]);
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
                $errors['title_fr'] = __('Le titre en français est obligatoire.');
            }
            foreach (['title', 'location', 'authority'] as $f) {
                if (mb_strlen($d["{$f}_$l"]) > 255) {
                    $errors["{$f}_$l"] = __('Ce champ est limité à 255 caractères.');
                }
            }
            if (strlen($d["description_$l"]) > 1_000_000) {
                $errors["description_$l"] = __('Description trop longue.');
            }
        }
        $d['invitation_type'] = post('invitation_type') === 'restricted' ? 'restricted' : 'open';
        $d['validation_mode'] = post('validation_mode') === 'creator' ? 'creator' : 'none';

        $cap = post('capacity');
        if ($cap === '') {
            $d['capacity'] = null;
            if ($d['type'] === 'seminar') {
                $errors['capacity'] = __('Un Séminaire doit indiquer la capacité maximale (places assises) du lieu.');
            }
        } elseif (!ctype_digit($cap) || (int) $cap < 1 || (int) $cap > 1_000_000) {
            $errors['capacity'] = __('La capacité doit être un nombre entier positif.');
            $d['capacity'] = null;
        } else {
            $d['capacity'] = (int) $cap;
        }
        if ($existing && $d['capacity'] !== null) {
            $used = $existing['confirmed_count'] + $existing['pending_count'];
            if ($d['capacity'] < $used) {
                $errors['capacity'] = __("La capacité ne peut pas être inférieure au nombre d'inscriptions et de demandes en cours (%d).", $used);
            }
        }

        $deadline = DateTime::createFromFormat('Y-m-d\TH:i', post('registration_deadline'));
        if (!$deadline) {
            $errors['registration_deadline'] = __("La date limite d'inscription est obligatoire.");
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
                $errors['dates'] = __('Chaque date doit comporter un jour, une heure de début et une heure de fin.');
            } elseif ($s >= $en) {
                $errors['dates'] = __("L'heure de fin doit être postérieure à l'heure de début.");
            }
        }
        if (!$dates) {
            $errors['dates'] = __('Indiquez au moins une date.');
            $dates[] = ['event_date' => '', 'start_time' => '', 'end_time' => ''];
        }
        if (count($dates) > 100) {
            $errors['dates'] = __('100 dates maximum.');
        }
        usort($dates, static fn($a, $b) => strcmp($a['event_date'] . $a['start_time'], $b['event_date'] . $b['start_time']));

        $allowedText = (string) ($_POST['allowed_emails'] ?? '');
        [$allowed, $badAllowed] = parse_email_list($allowedText);
        if ($d['invitation_type'] === 'restricted' && $badAllowed) {
            $errors['allowed_emails'] = __('Adresses invalides : %s', implode(', ', array_slice($badAllowed, 0, 5)));
        }

        // Image de bandeau : uniquement une image déposée dans l'application (uploads/AAAA/MM/…)
        $d['banner_image'] = self::readBanner(post('banner_image'));
        if ($d['banner_image'] === false) {
            $errors['banner_image'] = __("L'image de bandeau est invalide : choisissez de nouveau une image.");
            $d['banner_image'] = null;
        }
        $d['banner_title'] = post('banner_title') === '1' ? 1 : 0;

        [$sections, $sectionError] = self::readSections();
        if ($sectionError) {
            $errors['sections'] = $sectionError;
        }

        // Formulaire d'inscription : champ « Unité » masquable, questions personnalisées
        $d['hide_unit'] = post('hide_unit') === '1' ? 1 : 0;
        $existingFields = $existing ? FormFields::forEvent((int) $existing['id']) : [];
        $usage = $existing ? FormFields::usage((int) $existing['id']) : [];
        [$fields, $fieldErrors] = FormFields::readEditor($existingFields, $usage);
        $errors += $fieldErrors;
        $fields = FormFields::forEditor($fields, $usage);
        return [$d, $dates, $allowed, $allowedText, $errors, $sections, $fields];
    }

    /** Chemin relatif d'une image déposée (null si aucune, false si invalide). */
    private static function readBanner(string $value): string|null|false
    {
        if ($value === '') {
            return null;
        }
        $base = Config::baseUrl() . '/';
        if (str_starts_with($value, $base)) {
            $value = substr($value, strlen($base));
        }
        $value = ltrim($value, '/');
        if (!preg_match('#^uploads/\d{4}/\d{2}/[a-f0-9]{32}\.(?:png|jpg|gif|webp)$#', $value) || !is_file(APP_ROOT . '/public/' . $value)) {
            return false;
        }
        return $value;
    }

    /**
     * Onglets d'informations envoyés par le formulaire : sections_order[] donne l'ordre,
     * sections[clé][title_fr|title_en|body_fr|body_en] le contenu. Retourne [onglets, erreur].
     */
    private static function readSections(): array
    {
        $order = array_values(array_filter((array) ($_POST['sections_order'] ?? []), static fn($k) => is_string($k) && preg_match('/^[a-z0-9]{1,24}$/', $k)));
        $raw = is_array($_POST['sections'] ?? null) ? $_POST['sections'] : [];
        $sections = [];
        $error = null;
        foreach (array_unique($order) as $key) {
            $in = is_array($raw[$key] ?? null) ? $raw[$key] : [];
            $sec = ['key' => $key];
            foreach (['fr', 'en'] as $l) {
                $sec["title_$l"] = trim(str_replace(["\r", "\n"], ' ', is_string($in["title_$l"] ?? null) ? $in["title_$l"] : ''));
                $sec["body_$l"] = HtmlSanitizer::clean(is_string($in["body_$l"] ?? null) ? $in["body_$l"] : '');
            }
            // Onglet ajouté puis laissé entièrement vide : ignoré
            if ($sec['title_fr'] === '' && $sec['title_en'] === '' && $sec['body_fr'] === '' && $sec['body_en'] === '') {
                continue;
            }
            $n = count($sections) + 1;
            if ($sec['title_fr'] === '') {
                $error ??= __("L'onglet d'informations n° %d doit avoir un titre en français.", $n);
            }
            if (mb_strlen($sec['title_fr']) > 120 || mb_strlen($sec['title_en']) > 120) {
                $error ??= __("Le titre de l'onglet d'informations n° %d est limité à 120 caractères.", $n);
            }
            $sections[] = $sec;
        }
        if (count($sections) > EventRepo::MAX_SECTIONS) {
            $error = __('%d onglets d\'informations au maximum.', EventRepo::MAX_SECTIONS);
            $sections = array_slice($sections, 0, EventRepo::MAX_SECTIONS);
        }
        return [$sections, $error];
    }

    /** Onglets enregistrés, au format attendu par le formulaire. */
    private static function formSections(int $eventId): array
    {
        return array_map(static fn($s) => [
            'key' => 's' . $s['id'], 'title_fr' => $s['title_fr'], 'title_en' => $s['title_en'],
            'body_fr' => (string) $s['body_fr'], 'body_en' => (string) $s['body_en'],
        ], EventRepo::sections($eventId));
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
        [$d, $dates, $allowed, $allowedText, $errors, $sections, $fields] = self::readForm(null);
        if ($errors) {
            render('events/form', ['e' => $d + self::blank(), 'dates' => $dates, 'allowed' => $allowedText, 'sections' => $sections, 'fields' => $fields, 'errors' => $errors]);
            return;
        }
        $id = Db::tx(static function () use ($d, $dates, $allowed, $sections, $fields, $u) {
            $cols = array_keys($d);
            $id = Db::insert(
                'INSERT INTO events (' . implode(',', $cols) . ', public_token, created_by, created_at) VALUES (' . str_repeat('?,', count($cols)) . '?,?,?)',
                [...array_values($d), random_token(24), $u['id'], now()]
            );
            Db::exec('INSERT INTO event_creators (event_id, user_id, added_at) VALUES (?,?,?)', [$id, $u['id'], now()]);
            self::saveDates($id, $dates);
            self::saveAllowed($id, $d['invitation_type'], $allowed);
            EventRepo::saveSections($id, $sections);
            FormFields::save($id, $fields);
            return $id;
        });
        flash('success', __('Évènement créé. Mettez-le en ligne pour pouvoir envoyer les invitations.'));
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
            abort(403, __("Vous n'êtes pas Créateur de cet évènement."));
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
        $fields = FormFields::forEvent((int) $e['id']);
        $usage = FormFields::usage((int) $e['id']);
        $inputs = FormFields::inputs($fields);
        // Colonnes de réponses affichées dans la liste des inscriptions (2 au plus)
        $cols = array_values(array_filter(array_map('intval', (array) ($_GET['cols'] ?? [])), static fn($c) => in_array($c, array_column($inputs, 'id'), true)));
        $copySources = array_values(array_filter(
            Db::all('SELECT e.id, e.title_fr, (SELECT COUNT(*) FROM event_fields f WHERE f.event_id = e.id) AS n FROM events e ORDER BY e.created_at DESC'),
            static fn($r) => (int) $r['n'] > 0 && (int) $r['id'] !== (int) $e['id'] && Auth::canManageEvent((int) $r['id'])
        ));
        render('events/show', $extra + [
            'e'             => $e,
            'fields'        => FormFields::forEditor($fields, $usage),
            'inputs'        => $inputs,
            'answers'       => FormFields::answersForEvent((int) $e['id']),
            'summary'       => FormFields::summary((int) $e['id'], $fields),
            'answerCols'    => array_slice(array_unique($cols), 0, 2),
            'filterChoices' => FormFields::filterChoices($fields),
            'copySources'   => $copySources,
            'tab'           => $tab,
            'dates'         => array_map(static fn($d) => ['event_date' => $d['event_date'], 'start_time' => substr($d['start_time'], 0, 5), 'end_time' => substr($d['end_time'], 0, 5)], $dates),
            'allowed'       => $allowed,
            'sections'      => self::formSections((int) $e['id']),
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
        [$d, $dates, $allowed, $allowedText, $errors, $sections, $fields] = self::readForm($e);
        if ($errors) {
            flash('error', __('Le formulaire contient des erreurs.'));
            self::show($id, ['tab' => 'details', 'formE' => $d + $e, 'formDates' => $dates, 'formAllowed' => $allowedText, 'formSections' => $sections, 'formFields' => $fields, 'errors' => $errors]);
            return;
        }
        Db::tx(static function () use ($d, $dates, $allowed, $sections, $fields, $e) {
            $set = implode(', ', array_map(static fn($c) => "$c = ?", array_keys($d)));
            Db::exec("UPDATE events SET $set, updated_at = ? WHERE id = ?", [...array_values($d), now(), $e['id']]);
            self::saveDates((int) $e['id'], $dates);
            self::saveAllowed((int) $e['id'], $d['invitation_type'], $allowed);
            EventRepo::saveSections((int) $e['id'], $sections);
            FormFields::save((int) $e['id'], $fields);
        });
        flash('success', __('Évènement enregistré.'));
        redirect('events/' . $e['id']);
    }

    public static function delete(string $id): void
    {
        $e = self::load($id);
        Db::exec('DELETE FROM events WHERE id = ?', [$e['id']]);
        flash('success', __('« %s » a été supprimé.', EventRepo::title($e, Lang::current())));
        redirect('events');
    }

    public static function publish(string $id): void
    {
        $e = self::load($id);
        Db::exec('UPDATE events SET is_published = 1, updated_at = ? WHERE id = ?', [now(), $e['id']]);
        flash('success', __("L'évènement est en ligne : %s", EventRepo::publicUrl($e)));
        redirect('events/' . $e['id']);
    }

    public static function unpublish(string $id): void
    {
        $e = self::load($id);
        Db::exec('UPDATE events SET is_published = 0, updated_at = ? WHERE id = ?', [now(), $e['id']]);
        flash('success', __("La mise en ligne a été annulée : la page d'inscription n'est plus accessible. Son adresse reste inchangée."));
        redirect('events/' . $e['id']);
    }

    // ------------------------------------------------------------------ partage

    public static function addCreator(string $id): void
    {
        $e = self::load($id);
        $uid = (int) post('user_id');
        if (!Db::value('SELECT id FROM users WHERE id = ?', [$uid])) {
            flash('error', __('Compte introuvable.'));
        } else {
            Db::exec('INSERT IGNORE INTO event_creators (event_id, user_id, added_at) VALUES (?,?,?)', [$e['id'], $uid, now()]);
            flash('success', __('Le compte a été associé à cet évènement.'));
        }
        redirect('events/' . $e['id'], ['tab' => 'sharing']);
    }

    public static function removeCreator(string $id, string $uid): void
    {
        $e = self::load($id);
        $count = (int) Db::value('SELECT COUNT(*) FROM event_creators WHERE event_id = ?', [$e['id']]);
        if ($count <= 1) {
            flash('error', __('Un évènement doit conserver au moins un Créateur.'));
        } else {
            Db::exec('DELETE FROM event_creators WHERE event_id = ? AND user_id = ?', [$e['id'], (int) $uid]);
            flash('success', __("Créateur retiré de l'évènement."));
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
            flash('success', __('%d message(s) envoyé(s).', $sent));
        }
        if ($failed) {
            flash('error', __('%d échec(s) : %s', count($failed), implode(' ; ', array_slice(array_map(static fn($m, $er) => "$m ($er)", array_keys($failed), $failed), 0, 5))));
        }
        if ($invalid) {
            flash('warning', __('%d adresse(s) ignorée(s) car invalide(s) : %s', count($invalid), implode(', ', array_slice($invalid, 0, 10))));
        }
        if ($skipped) {
            flash('info', __('%d adresse(s) déjà inscrite(s) ou en demande, non réinvitée(s) : %s', count($skipped), implode(', ', array_slice($skipped, 0, 10))));
        }
    }

    public static function invite(string $id): void
    {
        $e = self::load($id);
        if (!$e['is_published']) {
            flash('error', __("Mettez l'évènement en ligne avant d'envoyer les invitations : le lien d'inscription doit être actif."));
            redirect('events/' . $e['id'], ['tab' => 'invitations']);
        }
        [$emails, $invalid, $err] = self::recipients();
        if ($err || !$emails) {
            flash('error', $err ?: __('Aucune adresse valide à inviter.'));
            self::reportSend(0, [], $invalid);
            redirect('events/' . $e['id'], ['tab' => 'invitations']);
        }
        if (count($emails) > self::MAX_RECIPIENTS) {
            flash('error', __('Envoi limité à %d destinataires par lot.', self::MAX_RECIPIENTS));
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
        // Filtre facultatif « ayant répondu X à la question Y » : s'applique aux inscrits confirmés et aux demandes en attente
        $filter = post('answer_filter');
        $filter = isset(FormFields::filterChoices(FormFields::forEvent((int) $e['id']))[$filter]) ? $filter : '';
        foreach (['confirmed', 'pending'] as $st) {
            if (in_array($st, $groups, true)) {
                $emails = array_merge($emails, $filter !== ''
                    ? FormFields::emailsMatching((int) $e['id'], $filter, $st)
                    : array_column(Db::all('SELECT email FROM registrations WHERE event_id = ? AND status = ?', [$e['id'], $st]), 'email'));
            }
        }
        if (in_array('noresponse', $groups, true)) {
            $emails = array_merge($emails, array_column(EventRepo::nonResponders((int) $e['id']), 'email'));
        }
        $emails = array_values(array_unique($emails));
        $problem = $err ?? ($subject === '' ? __("L'objet du message est obligatoire.") : ($body === '' ? __('Le message est vide.') : (!$emails ? __('Aucun destinataire valide.') : null)));
        if ($problem === null && count($emails) > self::MAX_RECIPIENTS) {
            $problem = __('Envoi limité à %d destinataires par lot.', self::MAX_RECIPIENTS);
        }
        if ($problem) {
            flash('error', $problem);
            self::show($id, ['tab' => 'communication', 'mailOld' => ['subject' => $subject, 'body' => $body, 'emails' => post('emails'), 'groups' => $groups, 'answer_filter' => $filter]]);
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
                    flash($err ? 'warning' : 'success', __('Inscription de %s confirmée.', $name) . ' ' . ($err ? __("Le mail n'a pas pu être envoyé : %s", $err) : __('Un mail lui a été envoyé.')));
                }
                break;
            case 'unconfirm':
                if ($e['validation_mode'] !== 'creator') {
                    flash('error', __("La dé-confirmation n'est possible que pour les évènements avec validation par un Créateur."));
                } elseif ($reg['status'] === 'confirmed') {
                    Db::exec("UPDATE registrations SET status = 'pending', confirmed_at = NULL WHERE id = ?", [$reg['id']]);
                    [$s, $h] = EventMail::status($e, $reg, 'unconfirmed');
                    $err = Mailer::send($reg['email'], $s, $h, 'status', (int) $e['id']);
                    flash($err ? 'warning' : 'success', __("L'inscription de %s est repassée en attente.", $name) . ($err ? ' ' . __("Le mail n'a pas pu être envoyé : %s", $err) : ''));
                }
                break;
            case 'delete':
                Db::exec('DELETE FROM registrations WHERE id = ?', [$reg['id']]);
                flash('success', __("L'inscription de %s a été supprimée.", $name));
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
        header('Content-Disposition: attachment; filename="' . (Lang::isEn() ? 'registrations-' : 'inscriptions-') . ($slug ?: 'evenement') . '-' . date('Ymd') . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $cell = static fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v; // anti-injection de formules
        $sep = Lang::isEn() ? ',' : ';'; // séparateur attendu par Excel selon la langue
        $inputs = FormFields::inputs(FormFields::forEvent((int) $e['id']));
        $answers = FormFields::answersForEvent((int) $e['id']);
        fputcsv($out, array_map($cell, array_merge([__('Nom'), __('Prénom'), __('Unité'), __('Adresse e-mail'), __('Statut'), __('Date de la demande'), __('Date de confirmation')],
            array_column($inputs, 'label_fr'))), $sep);
        foreach ($rows as $r) {
            $extra = array_map(static fn($f) => $answers[(int) $r['id']][$f['id']]['display'] ?? '', $inputs);
            fputcsv($out, array_map($cell, array_merge([
                $r['last_name'], $r['first_name'], $r['unit'], $r['email'],
                $r['status'] === 'confirmed' ? __('Confirmée') : __('En attente'),
                fmt_datetime($r['created_at']), $r['confirmed_at'] ? fmt_datetime($r['confirmed_at']) : '',
            ], $extra)), $sep);
        }
        fclose($out);
    }

    // ------------------------------------------------------------------ questions du formulaire d'inscription

    /** Copie les questions d'un autre évènement à la suite des questions existantes. */
    public static function copyFields(string $id): void
    {
        $e = self::load($id);
        $from = (int) post('from');
        if (!$from || $from === (int) $e['id'] || !EventRepo::find($from) || !Auth::canManageEvent($from)) {
            flash('error', __('Évènement source introuvable.'));
            redirect('events/' . $e['id']);
        }
        $n = Db::tx(static fn() => FormFields::copy($from, (int) $e['id']));
        flash($n ? 'success' : 'warning', $n ? __('%d question(s) copiée(s) à la suite du formulaire.', $n) : __('Aucune question copiée : le formulaire compte déjà %d questions.', FormFields::MAX_FIELDS));
        redirect('events/' . $e['id']);
    }

    /** Aperçu du formulaire d'inscription d'après le formulaire d'édition en cours (sans rien enregistrer). */
    public static function previewForm(): void
    {
        Auth::requireLogin();
        $existing = [];
        $eid = (int) post('event_id');
        if ($eid && Auth::canManageEvent($eid)) {
            $existing = FormFields::forEvent($eid);
        }
        [$fields] = FormFields::readEditor($existing, []);
        foreach ($fields as $i => &$f) {
            $f['id'] = $i + 1; // identifiants factices : l'aperçu n'envoie rien
        }
        unset($f);
        $hideUnit = post('hide_unit') === '1';
        $html = '';
        foreach (['fr', 'en'] as $l) {
            $html .= '<section class="formpreview" data-preview-lang="' . $l . '" lang="' . $l . '"' . ($l === 'en' ? ' hidden' : '') . '>'
                . View::partial('public/_regform', ['fields' => $fields, 'lang' => $l, 'old' => [], 'fieldErrors' => [], 'hideUnit' => $hideUnit,
                    'action' => '#', 'preview' => true, 'e' => ['validation_mode' => post('validation_mode') === 'creator' ? 'creator' : 'none']])
                . '</section>';
        }
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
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
            $fail(__('Téléversement impossible.'));
        }
        if ($f['size'] > 5 * 1024 * 1024) {
            $fail(__('Image trop volumineuse (5 Mo maximum).'));
        }
        $info = @getimagesize($f['tmp_name']);
        $types = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($types[$info[2]])) {
            $fail(__('Format accepté : PNG, JPEG, GIF ou WebP.'));
        }
        $sub = date('Y/m');
        $dir = APP_ROOT . '/public/uploads/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $fail(__('Répertoire de stockage inaccessible.'));
        }
        $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) {
            $fail(__('Enregistrement impossible.'));
        }
        @chmod("$dir/$name", 0644);
        echo json_encode(['url' => url("uploads/$sub/$name")]);
    }
}
