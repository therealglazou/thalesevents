<?php
declare(strict_types=1);

/**
 * Questions personnalisées du formulaire d'inscription (1.8.0).
 *
 * Une question = une ligne de event_fields ; ses réglages propres au type sont stockés en JSON (colonne settings) :
 *   options      [{id, fr, en, hidden}]   choix unique, liste déroulante, choix multiples
 *   other        bool                     option « Autre (précisez) » (choix unique, choix multiples)
 *   min_choices / max_choices  ?int       choix multiples
 *   maxlen       int                      texte court (≤ 200), texte long (≤ 2000)
 *   format       free|tel|email           texte court
 *   min / max    ?string                  nombre (décimal) ou date (AAAA-MM-JJ)
 *   decimal      bool                     nombre
 *   consent_fr / consent_en  string       consentement (texte riche court)
 *
 * Réponses (registration_answers) : value = valeur brute (JSON {"o":[ids],"other":…} pour les choix),
 * display = texte lisible en français, figé au moment de la réponse (liste des inscriptions, CSV).
 */
final class FormFields
{
    public const MAX_FIELDS = 20;
    public const TYPES = ['radio', 'select', 'checkbox', 'yesno', 'text', 'textarea', 'number', 'date', 'consent', 'section'];
    public const CHOICE_TYPES = ['radio', 'select', 'checkbox'];
    /** Types dont les réponses se comptent par option (synthèse, filtre des destinataires). */
    public const COUNTABLE = ['radio', 'select', 'checkbox', 'yesno', 'consent'];
    public const OTHER = '__other';

    /** Libellé du type dans l'interface (français, traduit par __()). */
    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'radio' => __('Choix unique'),
            'select' => __('Choix unique (liste)'),
            'checkbox' => __('Choix multiples'),
            'yesno' => __('Oui / Non'),
            'text' => __('Texte court'),
            'textarea' => __('Texte long'),
            'number' => __('Nombre'),
            'date' => __('Date'),
            'consent' => __('Consentement'),
            'section' => __('Titre de section'),
            default => $type,
        };
    }

    public static function typeIcon(string $type): string
    {
        return ['radio' => '◉', 'select' => '▾', 'checkbox' => '☑', 'yesno' => '±', 'text' => 'T', 'textarea' => '¶',
            'number' => '#', 'date' => '▦', 'consent' => '✓', 'section' => '§'][$type] ?? '?';
    }

    // ------------------------------------------------------------------ lecture en base

    /** Questions d'un évènement, dans l'ordre, réglages décodés. */
    public static function forEvent(int $eventId): array
    {
        return array_map([self::class, 'decode'], Db::all('SELECT * FROM event_fields WHERE event_id = ? ORDER BY position, id', [$eventId]));
    }

    private static function decode(array $f): array
    {
        $f['id'] = (int) $f['id'];
        $f['required'] = (bool) $f['required'];
        $f['help_fr'] = (string) $f['help_fr'];
        $f['help_en'] = (string) $f['help_en'];
        $s = json_decode((string) $f['settings'], true);
        $f['settings'] = is_array($s) ? $s : [];
        $f['settings']['options'] = array_values(array_filter($f['settings']['options'] ?? [], 'is_array'));
        return $f;
    }

    /** Questions qui demandent une saisie (tout sauf les titres de section). */
    public static function inputs(array $fields): array
    {
        return array_values(array_filter($fields, static fn($f) => $f['type'] !== 'section'));
    }

    public static function label(array $f, string $lang): string
    {
        return $lang === 'en' && $f['label_en'] !== '' ? $f['label_en'] : $f['label_fr'];
    }

    public static function help(array $f, string $lang): string
    {
        return $lang === 'en' && $f['help_en'] !== '' ? $f['help_en'] : $f['help_fr'];
    }

    public static function optionLabel(array $o, string $lang): string
    {
        return $lang === 'en' && ($o['en'] ?? '') !== '' ? (string) $o['en'] : (string) ($o['fr'] ?? '');
    }

    /** Options proposées aux nouveaux inscrits (les options masquées restent dans les réponses). */
    public static function visibleOptions(array $f): array
    {
        return array_values(array_filter($f['settings']['options'], static fn($o) => empty($o['hidden'])));
    }

    /**
     * Utilisation des questions : nombre de réponses par question et par option.
     * @return array<int, array{answers:int, options:array<string,int>}>
     */
    public static function usage(int $eventId): array
    {
        $out = [];
        $rows = Db::all('SELECT a.field_id, a.value FROM registration_answers a JOIN event_fields f ON f.id = a.field_id WHERE f.event_id = ?', [$eventId]);
        foreach ($rows as $r) {
            $fid = (int) $r['field_id'];
            $out[$fid] ??= ['answers' => 0, 'options' => []];
            $out[$fid]['answers']++;
            $v = json_decode((string) $r['value'], true);
            if (is_array($v) && isset($v['o'])) {
                foreach ((array) $v['o'] as $oid) {
                    $out[$fid]['options'][(string) $oid] = ($out[$fid]['options'][(string) $oid] ?? 0) + 1;
                }
            }
        }
        return $out;
    }

    /** Réponses d'un évènement : [registration_id => [field_id => ['value','display']]]. */
    public static function answersForEvent(int $eventId): array
    {
        $out = [];
        $rows = Db::all('SELECT a.registration_id, a.field_id, a.value, a.display FROM registration_answers a
                         JOIN registrations r ON r.id = a.registration_id WHERE r.event_id = ?', [$eventId]);
        foreach ($rows as $r) {
            $out[(int) $r['registration_id']][(int) $r['field_id']] = ['value' => (string) $r['value'], 'display' => (string) $r['display']];
        }
        return $out;
    }

    public static function answersForRegistration(int $registrationId): array
    {
        $out = [];
        foreach (Db::all('SELECT field_id, value, display FROM registration_answers WHERE registration_id = ?', [$registrationId]) as $r) {
            $out[(int) $r['field_id']] = ['value' => (string) $r['value'], 'display' => (string) $r['display']];
        }
        return $out;
    }

    /**
     * Synthèse des réponses comptables : par question, par option, confirmés / en attente.
     * @return list<array{field:array, rows:list<array{label:string, confirmed:int, pending:int}>}>
     */
    public static function summary(int $eventId, array $fields): array
    {
        $counts = [];
        $rows = Db::all('SELECT a.field_id, a.value, r.status FROM registration_answers a JOIN registrations r ON r.id = a.registration_id WHERE r.event_id = ?', [$eventId]);
        foreach ($rows as $r) {
            $fid = (int) $r['field_id'];
            $v = json_decode((string) $r['value'], true);
            $keys = is_array($v) && isset($v['o']) ? array_map('strval', (array) $v['o']) : [(string) $r['value']];
            foreach ($keys as $k) {
                $counts[$fid][$k][$r['status']] = ($counts[$fid][$k][$r['status']] ?? 0) + 1;
            }
        }
        $out = [];
        foreach ($fields as $f) {
            if (!in_array($f['type'], self::COUNTABLE, true)) {
                continue;
            }
            $choices = match ($f['type']) {
                'yesno' => ['1' => __('Oui'), '0' => __('Non')],
                'consent' => ['1' => __('Accepté')],
                default => array_column(array_map(static fn($o) => ['id' => (string) $o['id'], 'l' => $o['fr'] . (!empty($o['hidden']) ? ' (' . __('masquée') . ')' : '')], $f['settings']['options']), 'l', 'id')
                    + (!empty($f['settings']['other']) ? [self::OTHER => __('Autre')] : []),
            };
            $list = [];
            foreach ($choices as $k => $label) {
                $c = $counts[$f['id']][(string) $k] ?? [];
                $list[] = ['label' => (string) $label, 'confirmed' => (int) ($c['confirmed'] ?? 0), 'pending' => (int) ($c['pending'] ?? 0)];
            }
            $out[] = ['field' => $f, 'rows' => $list];
        }
        return $out;
    }

    /** Choix possibles pour le filtre des destinataires : "idQuestion:clé" => libellé. */
    public static function filterChoices(array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            if (!in_array($f['type'], self::COUNTABLE, true) || $f['type'] === 'consent') {
                continue;
            }
            $label = $f['label_fr'];
            if ($f['type'] === 'yesno') {
                $out[$f['id'] . ':1'] = $label . ' — ' . __('Oui');
                $out[$f['id'] . ':0'] = $label . ' — ' . __('Non');
                continue;
            }
            foreach ($f['settings']['options'] as $o) {
                $out[$f['id'] . ':' . $o['id']] = $label . ' — ' . $o['fr'];
            }
            if (!empty($f['settings']['other'])) {
                $out[$f['id'] . ':' . self::OTHER] = $label . ' — ' . __('Autre');
            }
        }
        return $out;
    }

    /** Adresses des inscrits ayant donné une réponse (filtre "idQuestion:clé"), éventuellement limitées à un statut. */
    public static function emailsMatching(int $eventId, string $filter, ?string $status = null): array
    {
        if (!preg_match('/^(\d+):([a-z0-9_]{1,24})$/', $filter, $m)) {
            return [];
        }
        $sql = 'SELECT r.email, a.value FROM registration_answers a JOIN registrations r ON r.id = a.registration_id
                WHERE r.event_id = ? AND a.field_id = ?' . ($status ? ' AND r.status = ?' : '');
        $out = [];
        foreach (Db::all($sql, array_merge([$eventId, (int) $m[1]], $status ? [$status] : [])) as $r) {
            $v = json_decode((string) $r['value'], true);
            $keys = is_array($v) && isset($v['o']) ? array_map('strval', (array) $v['o']) : [(string) $r['value']];
            if (in_array($m[2], $keys, true)) {
                $out[] = $r['email'];
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ édition (vue Détails)

    /**
     * Lit les questions envoyées par le formulaire d'évènement.
     * $existing : questions en base (pour conserver les identifiants et appliquer les règles de modification),
     * $usage : résultat de usage().
     * @return array{0: list<array>, 1: array<string,string>}  [questions, erreurs (clé 'fields' et 'field:<clé>')]
     */
    public static function readEditor(array $existing, array $usage): array
    {
        $byId = [];
        foreach ($existing as $f) {
            $byId[$f['id']] = $f;
        }
        $posted = is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [];
        $order = array_values(array_filter((array) ($_POST['fields_order'] ?? []), static fn($k) => is_string($k) && preg_match('/^[a-z0-9]{1,24}$/', $k)));
        $out = [];
        $errors = [];
        $n = 0;
        foreach (array_unique($order) as $key) {
            $p = is_array($posted[$key] ?? null) ? $posted[$key] : [];
            $n++;
            $str = static fn(string $k, int $max) => mb_substr(trim(is_string($p[$k] ?? null) ? $p[$k] : ''), 0, $max);
            $id = preg_match('/^f(\d+)$/', $key, $m) && isset($byId[(int) $m[1]]) ? (int) $m[1] : null;
            $old = $id ? $byId[$id] : null;
            $used = $id ? ($usage[$id]['answers'] ?? 0) : 0;
            $type = $str('type', 20);
            if ($old && $used > 0) {
                $type = $old['type']; // le type d'une question ayant des réponses ne change pas
            }
            if (!in_array($type, self::TYPES, true)) {
                $errors["field:$key"] = __('Type de question inconnu.');
                continue;
            }
            $f = [
                'id' => $id, 'key' => $key, 'type' => $type,
                'required' => $type === 'consent' || ($type !== 'section' && !empty($p['required'])),
                'label_fr' => $str('label_fr', 200), 'label_en' => $str('label_en', 200),
                'help_fr' => $str('help_fr', 1000), 'help_en' => $str('help_en', 1000),
                'settings' => [],
            ];
            $err = null;
            if ($f['label_fr'] === '') {
                $err = __('Le libellé en français est obligatoire.');
            }
            $s = &$f['settings'];
            if (in_array($type, self::CHOICE_TYPES, true)) {
                $oldOpts = [];
                foreach ($old['settings']['options'] ?? [] as $o) {
                    $oldOpts[(string) $o['id']] = $o;
                }
                $opts = [];
                $pOpts = is_array($p['opts'] ?? null) ? $p['opts'] : [];
                $oOrder = array_values(array_filter((array) ($p['opt_order'] ?? []), static fn($k) => is_string($k) && preg_match('/^[a-z0-9]{1,24}$/', $k)));
                foreach (array_unique($oOrder) as $okey) {
                    $po = is_array($pOpts[$okey] ?? null) ? $pOpts[$okey] : [];
                    $fr = mb_substr(trim(is_string($po['fr'] ?? null) ? $po['fr'] : ''), 0, 200);
                    $en = mb_substr(trim(is_string($po['en'] ?? null) ? $po['en'] : ''), 0, 200);
                    if ($fr === '' && $en === '') {
                        continue;
                    }
                    if ($fr === '') {
                        $err ??= __('Chaque option doit avoir un libellé en français.');
                    }
                    $oid = isset($oldOpts[$okey]) ? $okey : bin2hex(random_bytes(4));
                    $opts[] = ['id' => $oid, 'fr' => $fr, 'en' => $en, 'hidden' => !empty($po['hidden'])];
                }
                // Une option déjà choisie ne peut pas être supprimée : elle peut seulement être masquée
                $kept = array_column($opts, 'id');
                foreach ($usage[$id]['options'] ?? [] as $oid => $cnt) {
                    if ($oid !== self::OTHER && isset($oldOpts[$oid]) && !in_array($oid, $kept, true)) {
                        $err ??= __("L'option « %s » a déjà été choisie (%d fois) : elle ne peut pas être supprimée, mais vous pouvez la masquer.", $oldOpts[$oid]['fr'], $cnt);
                    }
                }
                $max = $type === 'select' ? 50 : 20;
                $visible = count(array_filter($opts, static fn($o) => !$o['hidden']));
                if (count($opts) > $max) {
                    $err ??= __('%d options au maximum pour ce type de question.', $max);
                } elseif ($visible < 2 && !($type !== 'select' && !empty($p['other']) && $visible >= 1)) {
                    $err ??= __('Proposez au moins deux options.');
                }
                $s['options'] = $opts;
                if ($type !== 'select') {
                    $s['other'] = !empty($p['other']);
                }
                if ($type === 'checkbox') {
                    $min = $str('min_choices', 3) === '' ? null : (int) $str('min_choices', 3);
                    $maxc = $str('max_choices', 3) === '' ? null : (int) $str('max_choices', 3);
                    if (($min !== null && $min < 0) || ($maxc !== null && $maxc < 1) || ($min !== null && $maxc !== null && $min > $maxc)) {
                        $err ??= __('Nombre de choix minimal et maximal incohérents.');
                    }
                    $s['min_choices'] = $min;
                    $s['max_choices'] = $maxc;
                }
            } elseif ($type === 'text' || $type === 'textarea') {
                $limit = $type === 'text' ? 200 : 2000;
                $ml = (int) $str('maxlen', 5);
                $s['maxlen'] = $ml > 0 ? min($ml, $limit) : $limit;
                if ($type === 'text') {
                    $fmt = $str('format', 10);
                    $s['format'] = in_array($fmt, ['free', 'tel', 'email'], true) ? $fmt : 'free';
                }
            } elseif ($type === 'number') {
                $s['decimal'] = !empty($p['decimal']);
                foreach (['min', 'max'] as $b) {
                    $v = str_replace(',', '.', $str("num_$b", 20));
                    if ($v !== '' && !is_numeric($v)) {
                        $err ??= __('Les bornes doivent être des nombres.');
                    }
                    $s[$b] = $v === '' || !is_numeric($v) ? null : $v;
                }
                if ($s['min'] !== null && $s['max'] !== null && (float) $s['min'] > (float) $s['max']) {
                    $err ??= __('Le minimum est supérieur au maximum.');
                }
            } elseif ($type === 'date') {
                foreach (['min', 'max'] as $b) {
                    $v = $str("date_$b", 10);
                    if ($v !== '' && !self::isDate($v)) {
                        $err ??= __('Date invalide.');
                    }
                    $s[$b] = self::isDate($v) ? $v : null;
                }
                if ($s['min'] !== null && $s['max'] !== null && $s['min'] > $s['max']) {
                    $err ??= __('La date minimale est postérieure à la date maximale.');
                }
            } elseif ($type === 'consent') {
                $s['consent_fr'] = HtmlSanitizer::clean(is_string($p['consent_fr'] ?? null) ? $p['consent_fr'] : '');
                $s['consent_en'] = HtmlSanitizer::clean(is_string($p['consent_en'] ?? null) ? $p['consent_en'] : '');
                if (mb_strlen($s['consent_fr']) > 5000 || mb_strlen($s['consent_en']) > 5000) {
                    $err ??= __('Texte de consentement trop long.');
                }
            }
            unset($s);
            if ($err) {
                $errors["field:$key"] = $err;
                $errors['fields'] ??= __('Question n° %d : %s', $n, $err);
            }
            $out[] = $f;
        }
        if (count($out) > self::MAX_FIELDS) {
            $errors['fields'] = __('%d questions au maximum.', self::MAX_FIELDS);
        }
        return [$out, $errors];
    }

    /** Enregistre les questions (dans la transaction de l'évènement) : mise à jour, création, suppression. */
    public static function save(int $eventId, array $fields): void
    {
        $keep = [];
        foreach ($fields as $i => $f) {
            $vals = [$i + 1, $f['type'], $f['required'] ? 1 : 0, $f['label_fr'], $f['label_en'], $f['help_fr'], $f['help_en'],
                json_encode($f['settings'], JSON_UNESCAPED_UNICODE)];
            if ($f['id']) {
                Db::exec('UPDATE event_fields SET position = ?, type = ?, required = ?, label_fr = ?, label_en = ?, help_fr = ?, help_en = ?, settings = ?
                          WHERE id = ? AND event_id = ?', array_merge($vals, [$f['id'], $eventId]));
                $keep[] = $f['id'];
            } else {
                Db::exec('INSERT INTO event_fields (position, type, required, label_fr, label_en, help_fr, help_en, settings, event_id) VALUES (?,?,?,?,?,?,?,?,?)',
                    array_merge($vals, [$eventId]));
                $keep[] = (int) Db::pdo()->lastInsertId();
            }
        }
        if ($keep) {
            Db::exec('DELETE FROM event_fields WHERE event_id = ? AND id NOT IN (' . implode(',', array_map('intval', $keep)) . ')', [$eventId]);
        } else {
            Db::exec('DELETE FROM event_fields WHERE event_id = ?', [$eventId]);
        }
    }

    /** Copie les questions d'un évènement à la suite de celles d'un autre (nouvelles options, sans réponses). */
    public static function copy(int $fromEventId, int $toEventId): int
    {
        $existing = self::forEvent($toEventId);
        $room = self::MAX_FIELDS - count($existing);
        $pos = count($existing);
        $n = 0;
        foreach (array_slice(self::forEvent($fromEventId), 0, max(0, $room)) as $f) {
            foreach ($f['settings']['options'] as &$o) {
                $o['id'] = bin2hex(random_bytes(4));
                $o['hidden'] = false;
            }
            unset($o);
            Db::exec('INSERT INTO event_fields (event_id, position, type, required, label_fr, label_en, help_fr, help_en, settings) VALUES (?,?,?,?,?,?,?,?,?)',
                [$toEventId, ++$pos, $f['type'], $f['required'] ? 1 : 0, $f['label_fr'], $f['label_en'], $f['help_fr'], $f['help_en'], json_encode($f['settings'], JSON_UNESCAPED_UNICODE)]);
            $n++;
        }
        return $n;
    }

    /** Questions du formulaire d'édition, pour le rendu (clé de formulaire « f<id> »). */
    public static function forEditor(array $fields, array $usage = []): array
    {
        return array_map(static fn($f) => ['key' => $f['id'] ? 'f' . $f['id'] : $f['key'],
            'answers' => $f['id'] ? ($usage[$f['id']]['answers'] ?? 0) : 0,
            'optCounts' => $f['id'] ? ($usage[$f['id']]['options'] ?? []) : []] + $f, $fields);
    }

    // ------------------------------------------------------------------ réponses (page d'inscription)

    /**
     * Valide les réponses envoyées par la page d'inscription.
     * @return array{0: array<int, array{value:string, display:string}>, 1: array<int,string>, 2: array} [réponses, erreurs par question, saisies à réafficher]
     */
    public static function readAnswers(array $fields, string $lang): array
    {
        $q = is_array($_POST['q'] ?? null) ? $_POST['q'] : [];
        $qo = is_array($_POST['q_other'] ?? null) ? $_POST['q_other'] : [];
        $answers = [];
        $errors = [];
        $old = ['q' => [], 'q_other' => []];
        $t = static fn(string $k, ...$a) => sprintf(I18n::t($k, $lang), ...$a);
        foreach (self::inputs($fields) as $f) {
            $id = $f['id'];
            $raw = $q[$id] ?? null;
            $s = $f['settings'];
            $other = mb_substr(trim(is_string($qo[$id] ?? null) ? $qo[$id] : ''), 0, 200);
            $old['q_other'][$id] = $other;
            $value = null;
            $display = '';
            switch ($f['type']) {
                case 'radio':
                case 'select':
                case 'checkbox':
                    $picked = $f['type'] === 'checkbox' ? (is_array($raw) ? $raw : []) : (is_string($raw) && $raw !== '' ? [$raw] : []);
                    $picked = array_values(array_unique(array_filter($picked, 'is_string')));
                    $old['q'][$id] = $picked;
                    $valid = array_column(self::visibleOptions($f), null, 'id');
                    $labels = [];
                    $keys = [];
                    foreach ($picked as $p) {
                        if ($p === self::OTHER && !empty($s['other'])) {
                            if ($other === '') {
                                $errors[$id] = $t('f_other');
                            }
                            $keys[] = self::OTHER;
                            $labels[] = __('Autre') . ' : ' . $other;
                        } elseif (isset($valid[$p])) {
                            $keys[] = $p;
                            $labels[] = $valid[$p]['fr'];
                        } else {
                            $errors[$id] = $t('f_choice');
                        }
                    }
                    if (!$keys) {
                        break;
                    }
                    if ($f['type'] === 'checkbox') {
                        if (!empty($s['min_choices']) && count($keys) < $s['min_choices']) {
                            $errors[$id] = $t('f_min_choices', $s['min_choices']);
                        }
                        if (!empty($s['max_choices']) && count($keys) > $s['max_choices']) {
                            $errors[$id] = $t('f_max_choices', $s['max_choices']);
                        }
                    }
                    $value = json_encode(['o' => $keys] + (in_array(self::OTHER, $keys, true) ? ['other' => $other] : []), JSON_UNESCAPED_UNICODE);
                    $display = implode(' ; ', $labels);
                    break;
                case 'yesno':
                    $v = is_string($raw) ? $raw : '';
                    $old['q'][$id] = $v;
                    if ($v === '1' || $v === '0') {
                        $value = $v;
                        $display = $v === '1' ? __('Oui') : __('Non');
                    } elseif ($v !== '') {
                        $errors[$id] = $t('f_choice');
                    }
                    break;
                case 'consent':
                    $v = is_string($raw) ? $raw : '';
                    $old['q'][$id] = $v;
                    if ($v === '1') {
                        $value = '1';
                        $display = __('Accepté');
                    }
                    break;
                case 'text':
                case 'textarea':
                    $v = trim(str_replace("\r\n", "\n", is_string($raw) ? $raw : ''));
                    if ($f['type'] === 'text') {
                        $v = preg_replace('/\s+/u', ' ', $v) ?? '';
                    }
                    $old['q'][$id] = $v;
                    if ($v === '') {
                        break;
                    }
                    if (mb_strlen($v) > (int) ($s['maxlen'] ?? 2000)) {
                        $errors[$id] = $t('f_too_long', (int) $s['maxlen']);
                    } elseif (($s['format'] ?? 'free') === 'email' && !valid_email($v)) {
                        $errors[$id] = $t('f_email');
                    } elseif (($s['format'] ?? 'free') === 'tel' && !preg_match('/^\+?[0-9 ().\-]{6,30}$/', $v)) {
                        $errors[$id] = $t('f_phone');
                    }
                    $value = $display = $v;
                    break;
                case 'number':
                    $v = str_replace([',', ' '], ['.', ''], trim(is_string($raw) ? $raw : ''));
                    $old['q'][$id] = is_string($raw) ? trim($raw) : '';
                    if ($v === '') {
                        break;
                    }
                    if (!is_numeric($v) || (empty($s['decimal']) && !preg_match('/^-?\d+$/', $v))) {
                        $errors[$id] = $t(empty($s['decimal']) ? 'f_integer' : 'f_number');
                    } elseif ($s['min'] !== null && (float) $v < (float) $s['min']) {
                        $errors[$id] = $t('f_min', self::num((string) $s['min'], $lang));
                    } elseif ($s['max'] !== null && (float) $v > (float) $s['max']) {
                        $errors[$id] = $t('f_max', self::num((string) $s['max'], $lang));
                    }
                    $value = $v;
                    $display = self::num($v, 'fr');
                    break;
                case 'date':
                    $v = is_string($raw) ? trim($raw) : '';
                    $old['q'][$id] = $v;
                    if ($v === '') {
                        break;
                    }
                    if (!self::isDate($v)) {
                        $errors[$id] = $t('f_date');
                    } elseif ($s['min'] !== null && $v < $s['min']) {
                        $errors[$id] = $t('f_date_min', self::fmtDate($s['min'], $lang));
                    } elseif ($s['max'] !== null && $v > $s['max']) {
                        $errors[$id] = $t('f_date_max', self::fmtDate($s['max'], $lang));
                    }
                    $value = $v;
                    $display = self::fmtDate($v, 'fr');
                    break;
            }
            if ($value === null) {
                if ($f['required'] && !isset($errors[$id])) {
                    $errors[$id] = $t($f['type'] === 'consent' ? 'f_consent' : 'f_required');
                }
                continue;
            }
            $answers[$id] = ['value' => $value, 'display' => $display];
        }
        return [$answers, $errors, $old];
    }

    public static function saveAnswers(int $registrationId, array $answers): void
    {
        foreach ($answers as $fid => $a) {
            Db::exec('INSERT INTO registration_answers (registration_id, field_id, value, display) VALUES (?,?,?,?)', [$registrationId, $fid, $a['value'], $a['display']]);
        }
    }

    /** Réponse lisible dans une langue (mails dans la langue de l'évènement), d'après la définition actuelle de la question. */
    public static function displayIn(array $f, array $answer, string $lang): string
    {
        $v = $answer['value'];
        switch ($f['type']) {
            case 'radio':
            case 'select':
            case 'checkbox':
                $j = json_decode($v, true);
                if (!is_array($j)) {
                    return $answer['display'];
                }
                $opts = array_column($f['settings']['options'], null, 'id');
                $labels = [];
                foreach ((array) ($j['o'] ?? []) as $k) {
                    $labels[] = $k === self::OTHER ? I18n::t('f_other_label', $lang) . ' : ' . ($j['other'] ?? '')
                        : (isset($opts[$k]) ? self::optionLabel($opts[$k], $lang) : '?');
                }
                return implode(' ; ', $labels);
            case 'yesno':
                return I18n::t($v === '1' ? 'yes' : 'no', $lang);
            case 'consent':
                return I18n::t('accepted', $lang);
            case 'number':
                return self::num($v, $lang);
            case 'date':
                return self::fmtDate($v, $lang);
            default:
                return $v;
        }
    }

    /** Récapitulatif [libellé, réponse] dans une langue, dans l'ordre des questions. */
    public static function recap(array $fields, array $answers, string $lang): array
    {
        $out = [];
        foreach (self::inputs($fields) as $f) {
            if (isset($answers[$f['id']])) {
                $out[] = [self::label($f, $lang), self::displayIn($f, $answers[$f['id']], $lang)];
            }
        }
        return $out;
    }

    public static function isDate(string $v): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public static function fmtDate(string $v, string $lang): string
    {
        if (!self::isDate($v)) {
            return $v;
        }
        [$y, $m, $d] = explode('-', $v);
        return $lang === 'en' ? "$m/$d/$y" : "$d/$m/$y";
    }

    public static function num(string $v, string $lang): string
    {
        return $lang === 'en' ? $v : str_replace('.', ',', $v);
    }
}
