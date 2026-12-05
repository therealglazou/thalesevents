# ThalesEvents – Analyse de la spécification fonctionnelle

## 1. Synthèse du besoin

Outil SaaS de création et de gestion d'évènements (Séminaires / Webinars), en PHP + MySQL,
avec envoi de mails par un connecteur Exchange intégré, deux profils (Administrateur, Créateur),
une page publique d'inscription bilingue FR/EN, et des scripts d'installation Linux / macOS
fonctionnant sans `sudo`.

## 2. Exigences extraites (traçabilité)

| Réf. | Exigence | Réalisation |
|------|----------|-------------|
| G1 | SaaS, PHP, MySQL | PHP ≥ 8.1 sans framework ni dépendance Composer, PDO MySQL |
| G2 | Connecteur Exchange intégré | `src/Mailer.php` : 3 transports — **EWS** (Exchange on‑premise / Online), **Microsoft Graph** (Exchange Online, OAuth2 client credentials), **SMTP** (STARTTLS + AUTH LOGIN, ex. `smtp.office365.com`). Mode « journal » (fichiers .eml) pour la recette |
| G3 | Script d'installation et de lancement Linux demandant URL de base + infos MySQL | `install.sh` |
| G4 | Script macOS | `install-macos.sh` (compatible bash 3.2 / BSD). **MySQL installé et géré automatiquement sans aucune question** : instance privée par socket Unix, mots de passe aléatoires, démarrage/arrêt/sauvegarde intégrés |
| G5 | Sans droits sudo | Tout est installé dans le répertoire du produit ; serveur `php -S` sur port non privilégié ; aucun fichier système modifié |
| G6 | Charte visuelle proche de thalesgroup.com | Bleu nuit Thales `#242A75`, turquoise `#00BBDD`, fonds blancs/gris clair, typographie sans‑serif sobre, bandeau sombre, cartes aérées |
| G7 | (2 décembre 2026) Packaging complet pour Red Hat 9 avec nginx, incluant tout le nécessaire, MySQL compris | `packaging/rhel9/` : `build-rpm.sh` produit le RPM `thalesevents` (dépendances nginx, PHP‑FPM ≥ 8.1, MySQL 8) et un bundle en ligne ou hors ligne. `install-rhel9.sh` active le flux PHP et installe. `thalesevents-setup` configure MySQL, l'application, nginx, TLS, SELinux et le pare‑feu. Sauvegarde quotidienne par timer systemd. Voir `packaging/rhel9/README.md`. **Intégré au code et vérifié sur la version 1.6.0** (décision 17) |
| G8 | (1.7) Logo propre au produit (calendrier coché) décliné en favicon ; lien « À propos » en pied de page des pages d'administration, ouvrant une fenêtre centrée (logo 64 × 64, copyright, auteur) fermée par une croix ou Échap | `public/assets/img/logo.svg`, `favicon.svg` (variante 16 px, thème sombre par `prefers-color-scheme`) ; élément HTML `<dialog>` modal (Échap géré nativement, focus piégé) |
| C1 | Comptes Administrateur / Créateur : mail, nom, prénom, mot de passe | Table `users` |
| C2 | Premier lancement : création du premier Administrateur | Écran `/setup` actif tant qu'aucun compte n'existe |
| C3 | Admin : créer/éditer/supprimer Admins et Créateurs | `/admin/users` |
| C3b | (1er décembre 2026) Demande de compte Créateur depuis la page de connexion, avec toutes les informations dont le mot de passe. Liste des demandes sur l'accueil des Administrateurs, au‑dessus de leurs évènements. Acceptation : compte créé et mail d'acceptation. Refus : demande définitivement retirée | `/register`, table `account_requests`, bloc « Demandes de compte Créateur » de `/events`, mail `mail/account_accepted` |
| C4 | Créateur : CRUD de ses évènements, partage à un autre Créateur sans perdre ses droits | Table `event_creators` (N‑N) |
| C5 | Liste des évènements du Créateur : titre, 1re date, inscrits, demandes non confirmées, capacité restante, date de création, tri par colonne | `/events` (tri client sur chaque colonne) |
| C6 | Admin : liste de tous les évènements + droits Créateur partout | Contrôle d'accès `Auth::canManageEvent()` |
| C7 | (1er décembre 2026) Listes séparées en évènements **actifs** (au moins une date présente ou future) et **passés** (toutes les dates passées), pour les Administrateurs comme pour les Créateurs | `EventRepo::splitByTime()`. Un sélecteur « Actifs / Passés » (avec compteurs) affiche une seule liste à la fois, les actifs par défaut. Il se combine avec « Tous / Les miens » des Administrateurs |
| E1 | Type Séminaire (présentiel ou hybride) / Webinar (distanciel) | `type` + `format` |
| E2 | Séminaire : capacité obligatoire ; Webinar : capacité optionnelle | Validation serveur |
| E3 | Champs bilingues FR/EN : titre, description riche (images, liens), dates multiples avec horaires, lieu, type d'invitation, langue, date limite, créateurs, autorité invitante, mode de validation | Formulaire unique, onglets FR/EN, éditeur riche intégré, upload d'images. **Seul le titre français est obligatoire** : le contenu anglais est optionnel, et tout champ anglais vide est remplacé par sa version française |
| E4 | Capacité restante en haut de page si capacité > 0 | Bandeau de statistiques |
| E5 | Envoi d'invitations attirantes à des adresses saisies ou importées d'un fichier texte (1 adresse/ligne) avec lien d'inscription | Onglet « Invitations » |
| E6 | Envoi d'un mail libre en texte riche (adresses ou fichier) | Onglet « Communication » |
| E7 | Mise en ligne via URL unique et stable ; annulable par n'importe quel Créateur | Jeton aléatoire de 24 caractères, généré à la création et jamais modifié : `/e/{jeton}` |
| E8 | (1.7) Image de bandeau optionnelle, en arrière-plan du bandeau de titre de la page d'inscription ; case « Inclure le titre de l'évènement dans la bannière » (décochée par défaut) : sinon titre, étiquettes et invitant passent dans le cadre sous le bandeau, avant les dates | Champs `banner_image` (chemin relatif d'une image déposée, `uploads/AAAA/MM/…`, contrôlé côté serveur ; aperçu et retrait dans le formulaire) et `banner_title` |
| E9 | (1.7) Menu ⇄ sur chaque zone de texte riche : sauvegarder le texte complet (avec son style) dans son compte, ou importer un texte sauvegardé au point d'insertion | Table `rich_snippets`, API JSON `/snippets` limitée aux textes de l'utilisateur connecté |
| E10 | (1.7) Jusqu'à 16 onglets d'informations (titre + texte riche, FR/EN), ajoutés dans les deux langues à la fois, réordonnables par appui long et glisser-déposer, supprimables, édités en accordéon ; repris en onglets sur la page d'inscription | Table `event_sections` ; listes FR et EN synchronisées ; onglets accessibles (ARIA, clavier) sur la page publique |
| E11 | (1.7.4) Bouton « Ajouter à mon calendrier » à côté des dates de la page d'inscription : fichier ICS de l'évènement complet | `CalendarController` : `/e/{jeton}/calendar?lang=fr|en`, RFC 5545 (un `VEVENT` par date, heures en UTC, échappement et pliage à 75 octets), `UID` stable par date |
| E12 | (1.7.4) Bouton « marqueur Google Maps » dans chaque éditeur de texte riche : adresse → petite carte statique + bouton « Ouvrir dans Google Maps » (nouvel onglet) | `MapsController` : la carte est demandée par le serveur à la Maps Static API (clé chiffrée en base, page Administration › Google Maps) et enregistrée dans `uploads/` ; lien `https://www.google.com/maps/search/?api=1&query=…` ; classes `te-map*` autorisées par le filtre HTML |
| E13 | (1.8.0) Questions personnalisées du formulaire d'inscription (10 types, 20 au plus), bilingues, réordonnables, aperçu, copie depuis un autre évènement ; « Unité » masquable ; réponses dans la liste des inscriptions, la synthèse, le CSV, les mails et le filtre des destinataires | `FormFields`, tables `event_fields` et `registration_answers`, colonne `events.hide_unit` ; partiels `events/_field.php`, `events/_qopt.php`, `public/_regform.php` |
| E14 | (1.8.0) Page d'inscription : bouton « Inscription » ouvrant une fenêtre centrée, défilante, fermée par une croix (ou Échap) | Élément `<dialog>` modal créé par le script autour du formulaire ; sans JavaScript, le formulaire reste dans la page |
| I1 | Liste des inscriptions / demandes : nom, prénom, unité, mail, date ; tri ; export CSV | Onglet « Inscriptions », export CSV UTF‑8 compatible Excel |
| I2 | Validation par un Créateur : confirmer, dé‑confirmer, supprimer ; mail au demandeur lors de la confirmation | Actions + mail automatique |
| I3 | Liste des invités ni inscrits ni demandeurs | Onglet « Sans réponse » |
| P1 | Page publique FR/EN avec bascule de langue, places restantes, blocage si complet | `/e/{jeton}?lang=fr|en` |
| P2 | Réponse selon le mode de validation | Messages distincts « inscription confirmée » / « demande transmise » |
| S1 | Étude de cybersécurité à chaque version | Voir `docs/SECURITE.md` : mesures intégrées pour préparer l'audit |

## 3. Points ambigus et décisions prises

1. **« Nombre d'inscrits » vs « demandes non confirmées »** : une inscription est soit
   *confirmée*, soit *en attente* (seulement pour le mode « validation par un Créateur »).
   En mode « sans validation », toute inscription est immédiatement confirmée.
2. **Capacité restante** = capacité − (confirmées + en attente). Les demandes en attente
   réservent une place, ce qui évite de confirmer plus de personnes que la salle n'en contient.
   La suppression d'une demande libère la place.
3. **Invitation restreinte** : seules les adresses de la liste autorisée peuvent s'inscrire.
   Les adresses auxquelles on envoie une invitation sont automatiquement ajoutées à cette liste.
4. **Doublons** : une même adresse ne peut s'inscrire qu'une fois par évènement.
5. **Envoi d'invitations** : il exige que l'évènement soit en ligne, car le lien d'inscription
   doit fonctionner. Les invitations sont rédigées dans la langue de l'évènement ; elles
   contiennent aussi un lien vers la version dans l'autre langue.
6. **Mail de confirmation** : il est envoyé lors de la confirmation par un Créateur (exigé)
   et aussi lors d'une inscription en mode « sans validation » (ajout utile).
   Un accusé de réception est envoyé en mode « validation ».
7. **Partage d'évènement** : tout Créateur d'un évènement peut y associer un autre compte.
   Il peut aussi retirer un co‑Créateur, mais pas le dernier.
8. **Administrateurs** : ils peuvent créer des évènements. Un Administrateur ne peut pas
   supprimer son propre compte, ce qui évite de perdre tout accès d'administration.
9. **Envois en masse** : un mail par destinataire, pour ne pas exposer les adresses des
   autres invités. L'envoi est synchrone et un bilan s'affiche (réussites / échecs).
10. **« Format CVS »** : interprété comme **CSV**.
11. **Contenu anglais optionnel** (demande du 1er décembre 2026) : seul le titre français est obligatoire. Un champ anglais vide (titre, description, lieu, autorité invitante) est remplacé par la version française sur la page publique et dans les mails. L'interface de la page publique (libellés, boutons) reste traduite.
12. **Interface bilingue** (demande du 1er décembre 2026) : toute l'interface est en français et en anglais, avec un sélecteur FR | EN en haut de chaque page. Le choix est mémorisé (session + cookie). À défaut, la langue suit le navigateur, ou la langue de l'évènement pour la page publique. Les mails aux invités suivent la langue de l'évènement, quelle que soit la langue de l'Administrateur ou du Créateur qui les envoie. Les données saisies (titres, noms) ne sont pas traduites.
13. **Demandes de compte Créateur** :
    - le mot de passe est haché dès la réception et n'est jamais stocké en clair ;
    - une seule demande en attente par adresse ; une adresse qui a déjà un compte est refusée ;
    - le mail d'acceptation est envoyé dans la langue utilisée par le demandeur ;
    - aucun mail n'est envoyé en cas de refus, conformément à la demande ;
    - les Administrateurs ne sont pas prévenus par mail d'une nouvelle demande : la liste est visible sur leur page d'accueil ;
    - le formulaire est limité à 5 demandes par heure et par poste, et protégé par un pot de miel.
14. **Évènements actifs / passés** : un évènement devient « passé » à l'heure de fin de sa dernière date. Un évènement en cours (date du jour non terminée, ou plusieurs dates dont une à venir) reste actif. Ordre par défaut : actifs du plus proche au plus lointain, passés du plus récent au plus ancien. La liste affichée reste triable sur toutes ses colonnes.
15. **Lieu** : optionnel selon la spec. Pour un Webinar, il peut contenir le lien de connexion.
16. **Packaging RHEL 9** (demande du 2 décembre 2026) :
    - c'est un mode **serveur**, distinct de G5 : services systemd, `sudo` requis, compte système `thalesevents`, SELinux enforcing pris en charge ;
    - MySQL 8 de RHEL (AppStream) est installé en dépendance et géré automatiquement, sans question : il n'écoute que sur 127.0.0.1, son mot de passe root est aléatoire (`/root/.my.cnf`) et le compte applicatif a son propre mot de passe aléatoire. Une base externe reste possible avec `--db-host` ;
    - PHP par défaut de RHEL 9 = 8.0 : l'installeur active le flux de module PHP ≥ 8.1 le plus récent ;
    - application dans `/opt/thalesevents` ; configuration générée par `thalesevents-setup`, qui est idempotent ;
    - HTTPS par défaut, avec redirection depuis HTTP. Le certificat est fourni par l'exploitant, sinon un certificat auto‑signé est créé en attendant ;
    - `httpd_can_network_connect` est activé pour le connecteur Exchange (EWS, Graph, SMTP). Le délai PHP / nginx est de 300 s pour les envois synchrones ;
    - bundle hors ligne : il embarque nginx, PHP, MySQL et toutes leurs dépendances, pour un serveur sans accès Internet ;
    - les hypothèses faites sans le code (format de `config/config.php`, racine web, dossiers inscriptibles, scripts SQL) ont été **vérifiées et corrigées** : voir la décision 17.
17. **Intégration du packaging RHEL 9 au code** (2 décembre 2026, version 1.6.0) :
    - **Configuration** : `thalesevents-setup` écrit exactement le format lu par l'application (`db.pass` et non `db.password` ; ajout de `timezone`, `app_secret`, `db.socket`). La clé `app_secret` est toujours conservée, car elle chiffre les secrets Exchange en base ;
    - **Extension sodium** : elle n'existe pas sous RHEL 9 (refus de Red Hat). Le chiffrement des secrets du connecteur passe donc en AES‑256‑GCM via OpenSSL. Les secrets chiffrés par les versions ≤ 1.5 restent lisibles là où sodium est présent, et sont réécrits au nouveau format au prochain enregistrement ;
    - **MySQL local** : l'application s'y connecte par le socket Unix, sans trafic TCP ;
    - **En-têtes HTTP** : l'application envoie ses propres en-têtes de sécurité (CSP stricte, `X-Frame-Options: DENY`, HSTS). nginx ne les duplique plus ; il ne les pose que sur les fichiers statiques. Les images déposées sont servies avec `CSP: sandbox`, comme avec le serveur intégré ;
    - **Contenu du RPM** : `lang/` est embarqué ; `mysql/` (instance macOS), `scripts/` et les sauvegardes locales sont exclus. Les dépendances inutilisées `php-intl` et `php-gd` sont retirées. La version vient de `APP_VERSION` ;
    - **Fuseau horaire** : choisi par `--timezone`, par défaut celui du système (Europe/Paris si le système est en UTC) ;
    - **Sauvegardes** : les fichiers de session (jetons de connexion actifs) n'y figurent plus ;
    - **Vérification** : pas de machine RHEL 9 disponible. Le RPM a été construit sur le vrai code, puis son contenu installé à ses emplacements réels, sur une pile équivalente : MySQL 8.0, nginx, PHP‑FPM 8.3 sans sodium, HTTPS. `systemctl` et `timedatectl` y étaient simulés. `thalesevents-setup` s'y exécute jusqu'au bout ; les 84 tests fonctionnels de la 1.6.0 passent à travers nginx ; la sauvegarde et la restauration ont été vérifiées. **Restent à valider sur un vrai RHEL 9** : SELinux en mode enforcing, firewalld, les services systemd réels et l'installation des dépendances par `dnf`.
18. **Image de bandeau** (version 1.7.0) : elle est **optionnelle** ; sans image, le bandeau garde son fond bleu Thales. L'image est déposée comme les images des textes riches (PNG, JPEG, GIF, WebP, 5 Mo maximum, contenu vérifié). Le serveur n'accepte qu'un chemin de la forme `uploads/AAAA/MM/<32 hex>.<ext>` correspondant à un fichier existant : aucun chemin ni URL arbitraire. L'image est affichée telle quelle, sans voile superposé ni redimensionnement, et le titre et ses étiquettes sont alors centrés dans le bandeau. La CSP interdisant les styles en ligne, l'image est appliquée par le script (attribut `data-bg`). Depuis la 1.7.3, l'image est en `background-size: contain` et `background-repeat: no-repeat`, et le bandeau prend les proportions de l'image (`aspect-ratio` posé par le script à partir des dimensions lues par le serveur avec `getimagesize` et transmises dans `data-bg-size`, sinon mesurées au chargement) : il se retaille donc avec la fenêtre. Avec une image, la hauteur minimale de 220 px du bandeau sans titre ne s'applique plus ; titre inclus, le bandeau grandit si le texte l'exige.
19. **Textes riches sauvegardés** (version 1.7.0) : ils appartiennent au **compte** (Créateur ou Administrateur) et ne sont pas partagés. Ils sont identifiés par un nom choisi à la sauvegarde ; sauvegarder sous un nom existant **remplace** le texte. Limite : 200 textes par compte. Le HTML est filtré à la sauvegarde et à l'import. L'import se fait au point d'insertion mémorisé, ou en fin de zone à défaut. La liste permet aussi de supprimer un texte sauvegardé.
20. **Onglets d'informations** (version 1.7.0) :
    - une zone ajoutée dans une langue l'est aussi dans l'autre ; le titre français est obligatoire, le titre et le texte anglais sont optionnels (repli sur le français, comme le reste du contenu) ;
    - un onglet entièrement vide est ignoré à l'enregistrement ; titres limités à 120 caractères ;
    - l'ordre est celui de la liste ; il est enregistré avec l'évènement (les onglets sont réécrits à chaque enregistrement). Le déplacement se fait par appui long (souris ou doigt) puis glisser, ou au clavier par Alt + flèche haut / bas ;
    - accordéon strict : un seul onglet ouvert à la fois, le même dans les listes française et anglaise. En cas d'erreur de validation, le premier onglet sans titre français est ouvert ;
    - sur la page d'inscription, la description devient le premier onglet, « Présentation » / « Overview ». Sans onglet d'informations, la page reste inchangée. Sans JavaScript, et à l'impression, tous les onglets s'affichent les uns sous les autres.
21. **Logo et « À propos »** (version 1.7.0) : la piste A (« calendrier validé ») a été retenue parmi trois propositions. Elle remplace la favicon « T » ; le bandeau supérieur garde le logo Thales. Le lien « À propos » n'apparaît que sur les pages d'administration (après connexion), pas sur la page d'inscription publique ni sur la page de connexion. La mention de copyright est fixe (« 2026 »), comme demandé.
22. **Titre dans la bannière** (version 1.7.0) : la case s'applique avec ou sans image de bandeau ; décochée, le bandeau n'affiche que son fond ; sans image il garde une hauteur fixe (220 px, 140 px sur mobile), avec image il prend les proportions de celle-ci (décision 18). Les nouveaux évènements ont la case décochée ; les évènements créés avant la 1.7.0 la reçoivent **cochée** à la migration, pour que leur page d'inscription reste identique.

23. **Calendrier ICS** (version 1.7.4) : un évènement à plusieurs dates donne un fichier avec une entrée par date (même titre, même description). Les heures sont converties en UTC, ce qui évite d'embarquer une définition de fuseau horaire. Le fichier n'est servi que pour un évènement en ligne (404 sinon). La description reprend, en texte, l'autorité invitante, la description, les onglets d'informations et le lien d'inscription.
24. **Cartes Google Maps** (version 1.7.4) :
    - une carte « statique » exige une clé Google (Maps Static API). Plutôt que d'insérer dans la page une image hébergée par Google (clé visible par tous, appel à Google à chaque affichage), le serveur récupère l'image une fois et l'enregistre comme une image déposée : la clé reste secrète, les visiteurs et les destinataires des mails ne contactent pas Google, et la carte s'affiche aussi dans les mails ;
    - sans clé configurée, seul le bouton-lien est inséré (les liens Google Maps ne demandent aucune clé) et l'utilisateur en est averti ;
    - le texte du bouton suit la langue de la zone (FR / EN) ; l'adresse n'est jamais interprétée comme du HTML ; 60 cartes par heure et par compte au plus ;
    - une iframe Google Maps aurait été interactive mais non statique, refusée par la CSP et inutilisable dans les mails : écartée.
25. **Correctif** (version 1.7.4) : une tentative de connexion avec une adresse inconnue provoquait, environ une fois sur seize, une erreur 500 (empreinte factice calculée sur des octets aléatoires pouvant contenir un caractère nul, refusé par bcrypt depuis PHP 8.3). Corrigé ; découvert grâce aux tests répétés.
26. **Questions du formulaire d'inscription** (version 1.8.0, d'après la proposition validée le 5 décembre 2026) :
    - les questions sont mises à jour en place (identifiants stables), contrairement aux onglets d'informations réécrits à chaque enregistrement : les réponses y sont rattachées ;
    - une option a un identifiant stable ; une option déjà choisie ne peut qu'être masquée. La réponse conserve un texte lisible figé au moment de l'inscription (`display`, en français), utilisé par la liste et le CSV ; les mails recalculent le texte dans la langue de l'évènement ;
    - toutes les réponses sont revalidées par le serveur contre la définition de la question (obligatoire, option existante et non masquée, nombre de choix, longueur, format, bornes) ;
    - le filtre des destinataires s'applique aux inscrits confirmés et aux demandes en attente cochés, pas aux autres adresses saisies ;
    - recommandations reportées : bibliothèque de questions par compte, capacité par option, questions conditionnelles, modification des réponses par l'inscrit, téléversement de fichier, question « créneau ».
27. **Fenêtre d'inscription** (version 1.8.0) : le formulaire reste envoyé par un formulaire HTML classique (pas d'appel en arrière-plan) ; après l'envoi, la page de l'évènement s'affiche de nouveau avec la fenêtre ouverte sur le résultat ou sur les erreurs. L'ancienne page de remerciement séparée disparaît (son adresse `/e/{jeton}/merci` affiche la page de l'évènement avec le résultat).

## 4. Modèle de données

```
users(id, email*, first_name, last_name, password_hash, role[admin|creator], created_at)
account_requests(id, email*, first_name, last_name, password_hash, language, ip, created_at)
events(id, type[seminar|webinar], format[onsite|hybrid|remote], language[fr|en],
       title_fr, title_en, description_fr, description_en, location_fr, location_en,
       authority_fr, authority_en, invitation_type[open|restricted],
       validation_mode[none|creator], capacity NULL, registration_deadline,
       banner_image NULL, banner_title, hide_unit, public_token*, is_published, created_by, created_at, updated_at)
event_dates(id, event_id, event_date, start_time, end_time)
event_sections(id, event_id, position, title_fr, title_en, body_fr, body_en)   onglets d'informations (1.7)
event_creators(event_id, user_id)
event_allowed_emails(event_id, email)
invitations(id, event_id, email, first_sent_at, last_sent_at, send_count)
registrations(id, event_id, first_name, last_name, unit, email, status[pending|confirmed],
              created_at, confirmed_at)        UNIQUE(event_id, email)
settings(name, value)                          configuration du connecteur Exchange (secrets en AES-256-GCM)
mail_log(id, event_id, recipient, subject, kind, status, error, created_at)
rate_limits(id, bucket, created_at)                 limitation de débit (connexion, inscriptions)
rich_snippets(id, user_id, name, html, created_at, updated_at)  UNIQUE(user_id, name) — textes sauvegardés (1.7)
event_fields(id, event_id, position, type, required, label_fr, label_en, help_fr, help_en, settings JSON)   questions (1.8)
registration_answers(id, registration_id, field_id, value, display)  UNIQUE(registration_id, field_id) — réponses (1.8)
```

## 5. Évolutions recommandées (hors périmètre)

- File d'attente asynchrone pour les envois de plusieurs milliers de mails (cron).
- Pièce jointe iCalendar (.ics) dans les mails de confirmation.
- Authentification SSO (SAML / Entra ID) pour les comptes internes.
- Désinscription en libre‑service par lien personnel.
- Vérification de signature GPG de l'archive MySQL téléchargée par `install-macos.sh`.
