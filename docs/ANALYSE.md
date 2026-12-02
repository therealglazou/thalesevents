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
    - **Vérification** : pas de machine RHEL 9 disponible. Le RPM a été construit sur le vrai code, puis son contenu installé à ses emplacements réels, sur une pile équivalente : MySQL 8.0, nginx, PHP‑FPM 8.3 sans sodium, HTTPS. `systemctl` et `timedatectl` y étaient simulés. `thalesevents-setup` s'y exécute jusqu'au bout ; les 84 tests fonctionnels passent à travers nginx ; la sauvegarde et la restauration ont été vérifiées. **Restent à valider sur un vrai RHEL 9** : SELinux en mode enforcing, firewalld, les services systemd réels et l'installation des dépendances par `dnf`.

## 4. Modèle de données

```
users(id, email*, first_name, last_name, password_hash, role[admin|creator], created_at)
account_requests(id, email*, first_name, last_name, password_hash, language, ip, created_at)
events(id, type[seminar|webinar], format[onsite|hybrid|remote], language[fr|en],
       title_fr, title_en, description_fr, description_en, location_fr, location_en,
       authority_fr, authority_en, invitation_type[open|restricted],
       validation_mode[none|creator], capacity NULL, registration_deadline,
       public_token*, is_published, created_by, created_at, updated_at)
event_dates(id, event_id, event_date, start_time, end_time)
event_creators(event_id, user_id)
event_allowed_emails(event_id, email)
invitations(id, event_id, email, first_sent_at, last_sent_at, send_count)
registrations(id, event_id, first_name, last_name, unit, email, status[pending|confirmed],
              created_at, confirmed_at)        UNIQUE(event_id, email)
settings(name, value)                          configuration du connecteur Exchange (secrets en AES-256-GCM)
mail_log(id, event_id, recipient, subject, kind, status, error, created_at)
rate_limits(id, bucket, created_at)                 limitation de débit (connexion, inscriptions)
```

## 5. Évolutions recommandées (hors périmètre)

- File d'attente asynchrone pour les envois de plusieurs milliers de mails (cron).
- Pièce jointe iCalendar (.ics) dans les mails de confirmation.
- Authentification SSO (SAML / Entra ID) pour les comptes internes.
- Désinscription en libre‑service par lien personnel.
- Vérification de signature GPG de l'archive MySQL téléchargée par `install-macos.sh`.
