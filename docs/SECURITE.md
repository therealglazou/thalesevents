# ThalesEvents – Mesures de sécurité intégrées (v1.4.0)

Ce document prépare l'étude de cybersécurité prévue à chaque version. Il liste les mesures intégrées et les points à vérifier en priorité pendant l'audit.

## Authentification et sessions
- Mots de passe hachés avec `password_hash` (bcrypt par défaut, ré-hachage automatique). 12 caractères minimum, avec au moins une lettre et un chiffre.
- Vérification du mot de passe en temps constant, y compris quand le compte n'existe pas.
- Limitation des tentatives : 5 échecs par compte et 20 par adresse IP sur 15 minutes.
- Le cookie de session porte les attributs `HttpOnly` et `SameSite=Lax`, ainsi que `Secure` si l'URL de base est en HTTPS. La session utilise le mode strict, son identifiant est régénéré à la connexion et elle expire après 2 h d'inactivité.
- Un changement de mot de passe invalide les autres sessions de l'utilisateur.

## Autorisations
- Chaque action sur un évènement passe par `Auth::canManageEvent()`, qui exige d'être Créateur associé à l'évènement ou Administrateur.
- Les pages d'administration (comptes, connecteur) sont réservées aux Administrateurs. Un Administrateur ne peut ni supprimer son propre compte ni retirer ses propres droits.
- Les identifiants d'URL publique font 24 caractères aléatoires (`random_int`). Ils sont non devinables et ne changent jamais.

## Injections et XSS
- Toutes les requêtes SQL sont préparées (PDO, émulation désactivée).
- Tout l'affichage est échappé (`e()`).
- Le texte riche est filtré côté serveur par liste blanche (`HtmlSanitizer`). Il ne conserve que les balises et attributs autorisés, et les URL `http(s)`, `mailto` ou relatives. Les scripts, les gestionnaires `on*`, `javascript:`, les styles, les iframes et le SVG sont retirés.
- Une Content-Security-Policy stricte s'applique : `script-src 'self'`, aucun script ni style en ligne. S'y ajoutent `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, et HSTS en HTTPS.
- L'export CSV neutralise les formules (`= + - @` en début de cellule).
- Les en-têtes des mails sont débarrassés de CR/LF et les adresses sont validées.

## CSRF et abus
- Un jeton CSRF est exigé sur toutes les requêtes POST, y compris le formulaire public et le téléversement d'images.
- Le formulaire public est protégé par un pot de miel et limité à 30 soumissions par heure et par IP.
- Les envois sont limités à 2 000 destinataires par lot. Chaque destinataire reçoit son propre mail, pour qu'aucune adresse ne soit divulguée aux autres.

## Demandes de compte (formulaire public)
- Le rôle est imposé côté serveur : un champ `role` ajouté au formulaire est ignoré, et une demande ne peut produire qu'un compte Créateur.
- Le mot de passe est soumis à la même politique que les autres comptes et haché dès la réception.
- Le formulaire exige un jeton CSRF, contient un pot de miel et est limité à 5 demandes par heure et par IP. Les actions accepter et refuser sont réservées aux Administrateurs et exigent un jeton CSRF.
- Point d'attention pour l'audit (énumération de comptes) : le formulaire indique si une adresse a déjà un compte ou une demande en attente. C'est un choix d'ergonomie, que l'on peut remplacer par un message neutre si l'audit l'exige.

## Sélecteur de langue
- La route `/lang/{fr|en}?back=…` n'accepte comme retour qu'un chemin interne. Les URL absolues, `//hote` et les caractères de contrôle sont refusés, ce qui empêche toute redirection ouverte. Le cookie de langue porte les attributs `HttpOnly`, `SameSite=Lax` et `Secure` en HTTPS.

## Fichiers
- Les images téléversées sont contrôlées par `getimagesize` : PNG, JPEG, GIF ou WebP uniquement, 5 Mo maximum. Le nom de fichier est aléatoire et le SVG est refusé. Ces images sont servies avec `CSP: sandbox` et ne peuvent pas être exécutées (routeur + `.htaccess`).
- Les fichiers d'adresses sont limités à 2 Mo et traités comme du texte.
- Le routeur du serveur intégré ne sert en direct que des extensions statiques sous `assets/` et `uploads/`.

## Nouveautés 1.7.0
- **Image de bandeau** : le serveur n'enregistre qu'un chemin relatif `uploads/AAAA/MM/<32 hex>.<ext>` pointant vers une image réellement déposée ; toute autre valeur (URL externe, `../`, autre fichier) est refusée. L'URL n'est insérée qu'en attribut échappé (`data-bg`) et appliquée par le script, sans style en ligne (CSP inchangée).
- **Textes sauvegardés** (`/snippets`) : API JSON réservée aux comptes connectés (401 sinon), protégée par le jeton CSRF ; chaque requête est restreinte à `user_id` = utilisateur connecté (lecture, remplacement et suppression d'un texte d'autrui impossibles : 404). HTML filtré par `HtmlSanitizer` à la sauvegarde **et** à l'import ; 200 textes et 1 Mo maximum par texte.
- **Onglets d'informations** : titres échappés, textes filtrés par `HtmlSanitizer`, 16 onglets maximum contrôlés côté serveur ; clés de formulaire validées (`[a-z0-9]{1,24}`).

## Nouveautés 1.8.0
- **Réponses aux questions** : revalidées côté serveur (type, option existante et non masquée, nombre de choix, longueur, format, bornes) ; affichées toujours échappées ; texte de consentement filtré par `HtmlSanitizer`.
- **CSV** : les cellules de réponses passent par la même neutralisation des formules (`=`, `+`, `-`, `@`) que les autres colonnes.
- **Limites** : 20 questions par évènement, 20 options (50 pour une liste), libellés de 200 caractères, réponses de 2 000 caractères au plus.
- **Accès** : questions, aperçu et copie réservés aux Créateurs de l'évènement (copie : uniquement depuis un évènement dont l'utilisateur est aussi Créateur).
- **Données personnelles** : un rappel invite à ne demander que le nécessaire et à éviter les données sensibles.

## Nouveautés 1.7.4
- **Fichier ICS** : servi uniquement pour un évènement en ligne ; valeurs échappées selon la RFC 5545.
- **Cartes Google Maps** : clé API chiffrée en base (AES-256-GCM, comme les secrets Exchange), jamais réaffichée ni envoyée au navigateur ; appel sortant uniquement vers l'adresse fixe de la Maps Static API, sans redirection, réponse limitée à 5 Mo et vérifiée comme image avant enregistrement ; 60 cartes par heure et par compte ; l'adresse saisie est insérée par le DOM (jamais comme HTML) ; le filtre HTML n'autorise que les classes `te-map`, `te-map__img`, `te-map__btn`.
- **Connexion** : correction d'une erreur 500 aléatoire sur adresse inconnue (caractère nul dans l'empreinte factice).

## Secrets
- `config/config.php` (identifiants MySQL, `app_secret`) est créé avec les droits 0600.
- Les secrets du connecteur Exchange sont chiffrés en base en AES-256-GCM (OpenSSL, chiffrement authentifié), avec une clé dérivée de `app_secret`. L'extension sodium n'est plus utilisée, car elle est absente de RHEL 9 ; les secrets chiffrés par les versions ≤ 1.5 restent lisibles là où sodium est disponible.
- La vérification TLS est activée par défaut pour les connexions EWS, Graph et SMTP.

## Instance MySQL gérée (macOS)
- `skip-networking` et `mysqlx=OFF` : aucun port réseau, accès uniquement par le socket Unix local.
- Les mots de passe root et applicatif sont aléatoires (160 bits). Ils sont stockés dans `mysql/root.cnf` et `config/config.php` (0600), et les répertoires `mysql/` sont en 0700.
- Le compte applicatif n'a de droits que sur la base `thalesevents`. Le compte anonyme et la base `test` sont supprimés, et `local_infile` est désactivé.
- L'archive MySQL téléchargée est vérifiée par somme MD5 avant extraction. Le MD5 suffit contre une archive corrompue, pas contre une falsification délibérée : l'audit pourra exiger une vérification de signature GPG.

## Déploiement serveur RHEL 9 (`packaging/rhel9/`)
- PHP s'exécute sous un compte système dédié (`thalesevents`), sans shell. Le code appartient à root et PHP ne peut pas le modifier : seuls `public/uploads` et `storage` sont inscriptibles.
- MySQL n'est pas exposé au réseau (127.0.0.1) et l'application s'y connecte par le socket Unix. Le compte applicatif est limité à sa base ; le mot de passe root est aléatoire (`/root/.my.cnf`, 0600) ; les secrets sont en 0640/0600.
- SELinux en mode enforcing est pris en charge : contextes `httpd_sys_content_t` sur le code et `httpd_sys_rw_content_t` sur les dossiers inscriptibles. `httpd_can_network_connect` est activé, car le connecteur Exchange en a besoin.
- nginx n'accepte que TLS 1.2 et 1.3, redirige HTTP vers HTTPS et masque sa version (`server_tokens off`, `expose_php off`). Les en-têtes de sécurité viennent de l'application, sans doublon. Les fichiers déposés sont servis avec `CSP: sandbox`, et tout script ou fichier caché y est refusé. `router.php`, les fichiers SQL, les journaux et les `.eml` sont inaccessibles.
- Les sauvegardes quotidiennes (0600, root) excluent les fichiers de session. Copiez-les vers un stockage externe chiffré.
- L'audit devra vérifier sur un vrai RHEL 9 le comportement de SELinux en mode enforcing (`ausearch -m avc`) : il n'a pas pu être testé.

## Points d'attention pour l'audit
1. Le serveur `php -S` est imposé par l'exigence « sans sudo ». En production, il est recommandé de placer un reverse proxy TLS devant (nginx, Apache ou équilibreur d'entreprise) et d'écouter sur `127.0.0.1`.
2. Envois synchrones : un très gros lot mobilise un processus PHP pendant toute sa durée (`TE_WORKERS` processus disponibles).
3. La limitation de débit se fait par IP : derrière un proxy, `REMOTE_ADDR` est celle du proxy.
4. Le mode « Journal local » écrit les mails, données personnelles comprises, dans `storage/mail`. Il est réservé à la recette.
