<?php
declare(strict_types=1);
/**
 * Test de bout en bout de ThalesEvents (instance fraîchement installée, connecteur en mode « journal »).
 * Usage : php tests/e2e.php http://localhost:8080
 *         TE_INSECURE=1 php tests/e2e.php https://hote-de-test   (certificat auto-signé)
 */
$base = rtrim($argv[1] ?? 'http://localhost:8080', '/');
$pass = 0;
$failures = [];

final class Client
{
    private string $jar;
    public int $status = 0;
    public string $body = '';
    public array $headers = [];

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'te');
    }

    public function req(string $method, string $path, array $data = [], bool $multipart = false): string
    {
        $ch = curl_init(str_starts_with($path, 'http') ? $path : $this->base . $path);
        $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
                 CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_PROXY => ''];
        if (getenv('TE_INSECURE')) { // certificat auto-signé (instance de test)
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = 0;
        }
        if ($method === 'POST') {
            $opts[CURLOPT_POSTFIELDS] = $multipart ? $data : http_build_query($data);
        }
        curl_setopt_array($ch, $opts);
        $raw = (string) curl_exec($ch);
        $this->status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        $this->headers = [];
        foreach (explode("\r\n", substr($raw, 0, $hs)) as $l) {
            if (str_contains($l, ':')) {
                [$k, $v] = explode(':', $l, 2);
                $this->headers[strtolower(trim($k))] = trim($v);
            }
        }
        $this->body = substr($raw, $hs);
        return $this->body;
    }

    public function get(string $path, bool $follow = true): string
    {
        $this->req('GET', $path);
        $n = 0;
        while ($follow && in_array($this->status, [301, 302, 303], true) && $n++ < 5) {
            $this->req('GET', $this->headers['location']);
        }
        return $this->body;
    }

    public function post(string $path, array $data, bool $multipart = false, bool $withCsrf = true): string
    {
        if ($withCsrf && !isset($data['_csrf'])) {
            $data['_csrf'] = $this->csrf();
        }
        $this->req('POST', $path, $data, $multipart);
        if (in_array($this->status, [301, 302, 303], true)) {
            $this->get($this->headers['location']);
        }
        return $this->body;
    }

    public function csrf(): string
    {
        if (!preg_match('/name="_csrf" value="([a-f0-9]+)"/', $this->body, $m)) {
            $this->get('/profile');
            preg_match('/name="_csrf" value="([a-f0-9]+)"/', $this->body, $m);
        }
        return $m[1] ?? '';
    }
}

function check(string $label, bool $cond, string $ctx = ''): void
{
    global $pass, $failures;
    if ($cond) {
        $pass++;
        echo "  \033[32m✔\033[0m $label\n";
    } else {
        $failures[] = $label;
        echo "  \033[31m✘ $label\033[0m" . ($ctx ? "\n      " . substr(strip_tags($ctx), 0, 300) : '') . "\n";
    }
}

$admin = new Client($base);
echo "Premier lancement\n";
$admin->get('/');
check('Redirection vers /setup', str_contains($admin->body, 'Créer le compte Administrateur'));
$admin->post('/setup', ['email' => 'Admin@Thales.test', 'first_name' => 'Alice', 'last_name' => 'Admin', 'password' => 'court', 'password_confirm' => 'court']);
check('Mot de passe faible refusé', str_contains($admin->body, '12 caractères'));
$admin->post('/setup', ['email' => 'admin@thales.test', 'first_name' => 'Alice', 'last_name' => 'Admin', 'password' => 'MotDePasse2026!', 'password_confirm' => 'MotDePasse2026!']);
check('Administrateur créé et connecté', str_contains($admin->body, 'Connecteur Exchange') && str_contains($admin->body, 'Alice Admin'));
$admin->get('/setup');
check('/setup inaccessible ensuite', !str_contains($admin->body, 'Créer le compte Administrateur'));

echo "Sécurité\n";
$admin->post('/admin/users/new', ['email' => 'x@x.test'], false, false);
check('POST sans jeton CSRF refusé (419)', $admin->status === 419);
$admin->get('/events');
check('En-tête CSP présent', str_contains($admin->headers['content-security-policy'] ?? '', "script-src 'self'"));

echo "Comptes\n";
$admin->get('/admin/users/new');
$admin->post('/admin/users/new', ['email' => 'bob@thales.test', 'first_name' => 'Bob', 'last_name' => 'Créateur', 'role' => 'creator', 'password' => 'CreateurPass2026', 'password_confirm' => 'CreateurPass2026']);
check('Créateur créé', str_contains($admin->body, 'bob@thales.test'));
$admin->post('/admin/users/new', ['email' => 'carol@thales.test', 'first_name' => 'Carol', 'last_name' => 'Second', 'role' => 'creator', 'password' => 'CreateurPass2026', 'password_confirm' => 'CreateurPass2026']);
$admin->post('/admin/users/new', ['email' => 'bob@thales.test', 'first_name' => 'B', 'last_name' => 'D', 'role' => 'creator', 'password' => 'CreateurPass2026', 'password_confirm' => 'CreateurPass2026']);
check('Adresse en double refusée', str_contains($admin->body, 'existe déjà'));
preg_match('#/admin/users/(\d+)"[^>]*>Modifier</a>\s*<form method="post" action="[^"]*/admin/users/\d+/delete" data-confirm="Supprimer définitivement le compte carol#', $admin->get('/admin/users'), $m);
$carolId = $m[1] ?? null;
$admin->post("/admin/users/$carolId/delete", []);
check('Compte supprimé', !str_contains($admin->get('/admin/users'), 'carol@thales.test'));

echo "Création d'évènement (Créateur)\n";
$bob = new Client($base);
$bob->get('/login');
$bob->post('/login', ['email' => 'bob@thales.test', 'password' => 'mauvais']);
check('Mauvais mot de passe refusé', str_contains($bob->body, 'incorrect'));
$bob->post('/login', ['email' => 'BOB@thales.test', 'password' => 'CreateurPass2026']);
check('Connexion Créateur', str_contains($bob->body, 'Aucun évènement'));
$bob->get('/admin/users');
check('Créateur sans accès à l\'administration (403)', $bob->status === 403);

$bob->get('/events/new');
$form = [
    'type' => 'seminar', 'format' => 'hybrid', 'language' => 'fr',
    'title_fr' => 'Journée Innovation', 'title_en' => 'Innovation Day',
    'description_fr' => '<p>Bienvenue <strong>à tous</strong><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">lien</a></p>',
    'description_en' => '<p>Welcome</p>',
    'location_fr' => 'Meudon – Auditorium', 'location_en' => 'Meudon – Auditorium',
    'authority_fr' => 'Direction Technique', 'authority_en' => 'Technical Directorate',
    'invitation_type' => 'restricted', 'validation_mode' => 'creator', 'capacity' => '',
    'registration_deadline' => date('Y-m-d\TH:i', strtotime('+10 days')),
    'date_day' => [date('Y-m-d', strtotime('+20 days')), date('Y-m-d', strtotime('+21 days'))],
    'date_start' => ['09:00', '14:00'], 'date_end' => ['12:00', '17:30'],
    'allowed_emails' => "dave@thales.test",
];
$bob->post('/events/new', $form);
check('Séminaire sans capacité refusé', str_contains($bob->body, 'capacité maximale'));
$form['capacity'] = '2';
$bob->post('/events/new', $form);
check('Évènement créé', str_contains($bob->body, 'Évènement créé'), $bob->body);
preg_match('#/events/(\d+)/publish#', $bob->body, $m);
$eid = $m[1] ?? '0';
check('Capacité restante affichée en haut de page', str_contains($bob->body, 'Capacité restante'));
check('Description filtrée (pas de script / javascript: / onerror)', !preg_match('/<script>alert|javascript:alert|onerror/i', html_entity_decode($bob->body)) && str_contains($bob->body, 'à tous'));

echo "Invitations\n";
$bob->get("/events/$eid?tab=invitations");
$bob->post("/events/$eid/invite", ['emails' => 'erin@thales.test']);
check('Invitation refusée tant que hors ligne', str_contains($bob->body, 'Mettez l&#039;évènement en ligne'));
$bob->post("/events/$eid/publish", []);
preg_match('#value="(http[^"]+/e/([A-Za-z0-9]{24}))"#', $bob->body, $m);
$publicUrl = $m[1] ?? '';
$token = $m[2] ?? '';
check('URL publique stable affichée', $token !== '');
$tmp = tempnam(sys_get_temp_dir(), 'mails') . '.txt';
file_put_contents($tmp, "\xEF\xBB\xBFfrank@thales.test\r\npas-une-adresse\r\ngrace@thales.test\r\n");
$bob->get("/events/$eid?tab=invitations");
$bob->post("/events/$eid/invite", ['_csrf' => $bob->csrf(), 'emails' => "erin@thales.test, dave@thales.test", 'emails_file' => new CURLFile($tmp, 'text/plain', 'liste.txt')], true);
check('4 invitations envoyées (saisie + fichier)', str_contains($bob->body, '4 message(s) envoyé(s)'), $bob->body);
check('Adresse invalide signalée', str_contains($bob->body, 'pas-une-adresse'));

echo "Page publique et inscriptions\n";
$visitor = new Client($base);
$visitor->get("/e/$token");
check('Page publique en français', str_contains($visitor->body, 'Journée Innovation') && str_contains($visitor->body, '2</strong> places restantes'));
$visitor->get("/e/$token?lang=en");
check('Bascule en anglais', str_contains($visitor->body, 'Innovation Day') && str_contains($visitor->body, 'seats left'));
$reg = static fn(string $mail) => ['first_name' => 'Prénom', 'last_name' => 'Nom' . $mail[0], 'unit' => 'DT/Lab', 'email' => $mail, 'website' => ''];
$visitor->get("/e/$token");
$visitor->post("/e/$token?lang=fr", $reg('intrus@ext.test'));
check('Adresse non invitée refusée (invitation restreinte)', str_contains($visitor->body, 'ne figure pas parmi les invités'));
$visitor->post("/e/$token?lang=fr", $reg('dave@thales.test'));
check('Demande envoyée (validation par un Créateur)', str_contains($visitor->body, 'a bien été envoyée'), $visitor->body);
$v2 = new Client($base);
$v2->get("/e/$token");
$v2->post("/e/$token?lang=fr", $reg('dave@thales.test'));
check('Doublon refusé', str_contains($v2->body, 'existe déjà'));
$v2->post("/e/$token?lang=fr", $reg('erin@thales.test'));
$v3 = new Client($base);
$v3->get("/e/$token");
check('Complet : formulaire fermé', str_contains($v3->body, 'Complet') && !str_contains($v3->body, 'name="first_name"'));
$v3->post("/e/$token?lang=fr", $reg('frank@thales.test'));
check('Inscription refusée au-delà de la capacité', str_contains($v3->body, 'complet'));

echo "Gestion des inscriptions\n";
$bob->get("/events/$eid?tab=registrations");
check('Liste des demandes', substr_count($bob->body, 'En attente') >= 2);
preg_match_all('#/registrations/(\d+)/confirm#', $bob->body, $m);
$rid = $m[1][0] ?? '0';
$bob->post("/events/$eid/registrations/$rid/confirm", []);
check('Confirmation + mail au demandeur', str_contains($bob->body, 'confirmée. Un mail lui a été envoyé'), $bob->body);
$bob->post("/events/$eid/registrations/$rid/unconfirm", []);
check('Dé-confirmation', str_contains($bob->body, 'repassée en attente'));
$bob->post("/events/$eid/registrations/$rid/delete", []);
check('Suppression', str_contains($bob->body, 'a été supprimée'));
$bob->req('GET', "/events/$eid/export");
check('Export CSV', str_contains($bob->headers['content-type'] ?? '', 'text/csv') && str_contains($bob->body, 'Nom;Prénom;Unité'));
$bob->get("/events/$eid?tab=noresponse");
check('Invités sans réponse (frank, grace, dave supprimé)', str_contains($bob->body, 'frank@thales.test') && str_contains($bob->body, 'grace@thales.test') && !str_contains($bob->body, 'erin@thales.test'));
$bob->post("/events/$eid/mail", ['subject' => 'Infos pratiques', 'body' => '<p>Badge obligatoire</p>', 'groups' => ['pending', 'noresponse'], 'emails' => '']);
check('Mail libre envoyé (groupes)', str_contains($bob->body, 'message(s) envoyé(s)'), $bob->body);

echo "Contenu anglais optionnel\n";
$bob->get('/events/new');
$bob->post('/events/new', array_merge($form, ['title_fr' => 'Atelier Cybersécurité', 'title_en' => '', 'description_en' => '', 'location_en' => '', 'authority_en' => '', 'invitation_type' => 'open', 'allowed_emails' => '']));
check('Évènement créé sans aucun contenu anglais', str_contains($bob->body, 'Évènement créé'), $bob->body);
$bob->post('/events/new', array_merge($form, ['title_fr' => '', 'title_en' => 'Only English']));
check('Titre français toujours obligatoire', str_contains($bob->body, 'Le titre en français est obligatoire'));
$bob->get('/events');
preg_match('#href="[^"]*/events/(\d+)">Atelier Cybersécurité#', $bob->body, $m);
$bob->post('/events/' . ($m[1] ?? 0) . '/publish', []);
preg_match('#/e/([A-Za-z0-9]{24})#', $bob->body, $m);
$visitor->get('/e/' . ($m[1] ?? '') . '?lang=en');
check('Page anglaise : repli sur le contenu français', str_contains($visitor->body, 'Atelier Cybersécurité') && str_contains($visitor->body, 'Register'));

echo "Évènements actifs et passés\n";
$bob->get('/events/new');
$bob->post('/events/new', array_merge($form, ['title_fr' => 'Colloque Archivé', 'title_en' => '', 'invitation_type' => 'open', 'allowed_emails' => '',
    'registration_deadline' => date('Y-m-d\TH:i', strtotime('-15 days')),
    'date_day' => [date('Y-m-d', strtotime('-12 days')), date('Y-m-d', strtotime('-10 days'))], 'date_start' => ['09:00', '09:00'], 'date_end' => ['12:00', '12:00']]));
$bob->post('/events/new', array_merge($form, ['title_fr' => 'Forum En Cours', 'title_en' => '', 'invitation_type' => 'open', 'allowed_emails' => '',
    'date_day' => [date('Y-m-d', strtotime('-3 days')), date('Y-m-d', strtotime('+3 days'))], 'date_start' => ['09:00', '09:00'], 'date_end' => ['12:00', '12:00']]));
$bob->get('/events');
check('Par défaut : évènements actifs seulement', str_contains($bob->body, 'id="active-events"') && !str_contains($bob->body, 'id="past-events"'));
check('Évènement futur et évènement en cours affichés parmi les actifs', str_contains($bob->body, 'Journée Innovation') && str_contains($bob->body, 'Forum En Cours'));
check('Évènement terminé absent de la liste des actifs', !str_contains($bob->body, 'Colloque Archivé'));
check('Sélecteur Actifs / Passés avec compteurs', (bool) preg_match('#is-active"[^>]*>Actifs <span class="segmented__count">3</span>#', $bob->body) && str_contains($bob->body, 'Passés <span class="segmented__count">1</span>'));
$bob->get('/events?period=past');
check('Choix « Passés » : évènements terminés seulement', str_contains($bob->body, 'Colloque Archivé') && !str_contains($bob->body, 'Journée Innovation') && !str_contains($bob->body, 'Forum En Cours'));
$admin->get('/events?scope=all&period=past');
check('Administrateur : choix combinés « Tous » + « Passés »', str_contains($admin->body, 'Colloque Archivé') && !str_contains($admin->body, 'Journée Innovation')
    && str_contains($admin->body, 'scope=mine&amp;period=past') && str_contains($admin->body, 'href="' . $base . '/events?scope=all"'));
$admin->get('/events');
check('Administrateur : actifs par défaut', str_contains($admin->body, 'Journée Innovation') && !str_contains($admin->body, 'Colloque Archivé'));

echo "Listes et partage\n";
$bob->get('/events');
check('Liste Créateur : colonnes', str_contains($bob->body, 'Demandes non confirmées') && str_contains($bob->body, 'Capacité restante') && str_contains($bob->body, 'Journée Innovation'));
$admin->get('/events');
check("L'Administrateur voit tous les évènements", str_contains($admin->body, 'Journée Innovation'));
$admin->get("/events/$eid");
check("L'Administrateur a les droits de Créateur", $admin->status === 200 && str_contains($admin->body, 'Enregistrer les modifications'));
$admin->post('/admin/users/new', ['email' => 'heidi@thales.test', 'first_name' => 'Heidi', 'last_name' => 'Tiers', 'role' => 'creator', 'password' => 'CreateurPass2026', 'password_confirm' => 'CreateurPass2026']);
$heidi = new Client($base);
$heidi->get('/login');
$heidi->post('/login', ['email' => 'heidi@thales.test', 'password' => 'CreateurPass2026']);
$heidi->get("/events/$eid");
check('Évènement non partagé inaccessible (403)', $heidi->status === 403);
$bob->get("/events/$eid?tab=sharing");
preg_match('#<option value="(\d+)">Tiers Heidi#', $bob->body, $m);
$bob->post("/events/$eid/creators", ['user_id' => $m[1] ?? '0']);
$heidi->get("/events/$eid");
check('Évènement partagé accessible', $heidi->status === 200);
$bob->get("/events/$eid");
check('Le Créateur initial conserve ses droits', $bob->status === 200);

echo "Demandes de compte Créateur\n";
$cand = new Client($base);
$cand->get('/login');
check('Lien de demande de compte sur la page de connexion', str_contains($cand->body, '/register') && str_contains($cand->body, 'Demander un compte Créateur'));
$cand->get('/register');
$req = ['email' => 'Ivan@Thales.test', 'first_name' => 'Ivan', 'last_name' => 'Demandeur', 'password' => 'court', 'password_confirm' => 'court', 'website' => ''];
$cand->post('/register', $req);
check('Demande : mot de passe faible refusé', str_contains($cand->body, '12 caractères'));
$cand->post('/register', array_merge($req, ['role' => 'admin', 'password' => 'DemandeIvan2026', 'password_confirm' => 'DemandeIvan2026']));
check('Demande envoyée', str_contains($cand->body, 'Votre demande a bien été envoyée'), $cand->body);
$cand->get('/register');
$cand->post('/register', array_merge($req, ['password' => 'DemandeIvan2026', 'password_confirm' => 'DemandeIvan2026']));
check('Seconde demande pour la même adresse refusée', str_contains($cand->body, 'déjà en attente'));
$cand->post('/register', array_merge($req, ['email' => 'bob@thales.test', 'password' => 'DemandeIvan2026', 'password_confirm' => 'DemandeIvan2026']));
check('Demande pour une adresse déjà titulaire d\'un compte refusée', str_contains($cand->body, 'existe déjà'));
$cand->get('/login');
$cand->post('/login', ['email' => 'ivan@thales.test', 'password' => 'DemandeIvan2026']);
check('Connexion impossible avant acceptation', str_contains($cand->body, 'incorrect'));
$bob->get('/events');
check('Les Créateurs ne voient pas les demandes', !str_contains($bob->body, 'Demandes de compte Créateur'));
$admin->get('/events');
check('Demande visible sur l\'accueil Administrateur, au-dessus des évènements',
    str_contains($admin->body, 'ivan@thales.test') && strpos($admin->body, 'Demandes de compte Créateur') < strpos($admin->body, '<h1>Évènements</h1>'));
preg_match('#/admin/account-requests/(\d+)/accept#', $admin->body, $m);
$rqId = $m[1] ?? '0';
$bob->post("/admin/account-requests/$rqId/accept", []);
check('Un Créateur ne peut pas accepter une demande (403)', $bob->status === 403);
$admin->post("/admin/account-requests/$rqId/accept", []);
check('Acceptation : compte créé et mail envoyé', str_contains($admin->body, 'Compte Créateur créé pour Ivan Demandeur. Un mail de confirmation lui a été envoyé.'), $admin->body);
check('Demande retirée de la liste après acceptation', !str_contains($admin->body, 'ivan@thales.test') && str_contains($admin->body, 'Aucune demande de compte en attente'));
$admin->get('/admin/mail');
check('Mail d\'acceptation journalisé', str_contains($admin->body, 'ivan@thales.test') && str_contains($admin->body, 'création de compte'));
$cand->get('/login');
$cand->post('/login', ['email' => 'ivan@thales.test', 'password' => 'DemandeIvan2026']);
check('Connexion avec le mot de passe choisi lors de la demande', str_contains($cand->body, 'Ivan Demandeur'));
$cand->get('/admin/users');
check('Le compte créé est un compte Créateur (pas Administrateur)', $cand->status === 403);
$judy = new Client($base);
$judy->get('/lang/en?back=/register');
check('Formulaire de demande en anglais', str_contains($judy->body, 'Request a Creator account'));
$judy->post('/register', ['email' => 'judy@thales.test', 'first_name' => 'Judy', 'last_name' => 'Refus', 'password' => 'DemandeJudy2026', 'password_confirm' => 'DemandeJudy2026', 'website' => '']);
check('Demande envoyée (anglais)', str_contains($judy->body, 'Your request has been sent'));
$admin->get('/events');
preg_match('#/admin/account-requests/(\d+)/refuse#', $admin->body, $m);
$admin->post('/admin/account-requests/' . ($m[1] ?? 0) . '/refuse', []);
check('Refus : demande définitivement retirée', str_contains($admin->body, 'refusée et retirée') && !str_contains($admin->body, 'judy@thales.test'));
$judy->get('/login');
$judy->post('/login', ['email' => 'judy@thales.test', 'password' => 'DemandeJudy2026']);
check('Aucun compte créé après un refus', str_contains($judy->body, 'Incorrect'));
$admin->post('/admin/account-requests/' . ($m[1] ?? 0) . '/refuse', []);
check('Demande déjà traitée : message clair', str_contains($admin->body, 'déjà été traitée'));

echo "Interface bilingue\n";
$pages = ['/events', "/events/$eid", "/events/$eid?tab=invitations", "/events/$eid?tab=communication", "/events/$eid?tab=registrations",
          "/events/$eid?tab=noresponse", "/events/$eid?tab=sharing", '/events/new', '/profile', '/admin/users', '/admin/users/new', '/admin/mail'];
$withSwitch = 0;
foreach ($pages as $pg) {
    $admin->get($pg);
    if (str_contains($admin->body, 'class="langswitch"') && str_contains($admin->body, '/lang/en?back=')) {
        $withSwitch++;
    }
}
check('Sélecteur FR/EN présent sur les ' . count($pages) . ' pages du back-office', $withSwitch === count($pages));
$admin->get('/lang/en?back=' . rawurlencode("/events/$eid?tab=registrations"));
check('Bascule en anglais et retour sur la même page', str_contains($admin->body, 'Registrations and requests') && str_contains($admin->body, '<html lang="en">'));
$enOk = true;
$frWords = ['Évènements', 'Inscriptions et demandes', 'Enregistrer', 'Déconnexion', 'Supprimer', 'Envoyer'];
foreach ($pages as $pg) {
    $admin->get($pg);
    $visible = preg_replace('/<(script|style|textarea)[^>]*>.*?<\/\1>|<[^>]+>/s', ' ', $admin->body);
    foreach ($frWords as $w) {
        if (str_contains($visible, $w)) {
            $enOk = false;
            echo "      « $w » encore présent sur $pg\n";
        }
    }
}
check('Aucun libellé français résiduel sur les pages en anglais', $enOk);
$admin->get('/events');
check('Choix mémorisé (session)', str_contains($admin->body, 'Remaining capacity') && str_contains($admin->body, 'Sign out'));
$admin->get("/events/$eid/export");
check('Export CSV en anglais', str_contains($admin->body, '"Last name","First name",Unit,"Email address",Status'));
$admin->get('/lang/en?back=' . rawurlencode('//evil.example/x'));
check('Pas de redirection vers un site externe', !str_contains($admin->headers['location'] ?? '', 'evil') && $admin->status === 200);
$admin->post('/events/new', ['type' => 'seminar', 'title_fr' => '']);
check('Messages de validation en anglais', str_contains($admin->body, 'The French title is required.'));
$guest = new Client($base);
$guest->get('/login');
check('Page de connexion avec sélecteur (FR par défaut)', str_contains($guest->body, 'Se connecter') && str_contains($guest->body, 'class="langswitch"'));
$guest->get('/lang/en?back=/login');
check('Page de connexion en anglais', str_contains($guest->body, 'Sign in') && str_contains($guest->body, 'Email address'));
$guest->get('/events/999999');
$guest->get('/e/inexistant');
check('Page d\'erreur en anglais', str_contains($guest->body, 'This event is not available'));
$v4 = new Client($base);
$v4->get("/e/$token");
check('Page publique : langue de l\'évènement par défaut', str_contains($v4->body, '<html lang="fr">') && preg_match('/place(s)? restante|Complet/', $v4->body) === 1);
$v4->get('/lang/en?back=' . rawurlencode("/e/$token"));
check('Page publique : sélecteur → anglais', str_contains($v4->body, 'Innovation Day') && str_contains($v4->body, '<html lang="en">'));
$admin->get('/lang/fr?back=/events');
check('Retour en français', str_contains($admin->body, 'Capacité restante'));

echo "Mise en ligne\n";
$heidi->post("/events/$eid/unpublish", []);
$v3->get("/e/$token");
check('Mise en ligne annulée par un co-Créateur', $v3->status === 404);
$heidi->post("/events/$eid/publish", []);
$v3->get("/e/$token");
check('Même URL après remise en ligne', $v3->status === 200);

echo "\n$pass test(s) réussi(s), " . count($failures) . " échec(s)\n";
exit($failures ? 1 : 0);
