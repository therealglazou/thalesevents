# ThalesEvents — paquet Red Hat Enterprise Linux 9

Ce paquet installe ThalesEvents en production sur RHEL 9 avec **nginx**, **PHP-FPM ≥ 8.1**
et **MySQL 8**. Il configure aussi SELinux, TLS, le pare-feu et une sauvegarde quotidienne.

Contrairement à `install.sh` et `install-macos.sh` (mode poste de travail, sans `sudo`,
serveur `php -S`), ce paquet vise un serveur : services systemd, compte système dédié et
SELinux en mode enforcing.

## 1. Construire le paquet

Depuis la racine du code ThalesEvents :

```bash
packaging/rhel9/build-rpm.sh                 # RPM + bundle en ligne
packaging/rhel9/build-rpm.sh --offline       # + bundle hors ligne (toutes dépendances)
packaging/rhel9/build-rpm.sh -v 1.7.4 -r 2   # version / release explicites
```

Le script a besoin de `rpmbuild` (`dnf install rpm-build`), ou à défaut de podman ou docker :
la construction se fait alors dans une image UBI 9.
`--offline` doit être lancé sur un **hôte RHEL 9 enregistré** avec podman. L'image UBI 9
y hérite de l'abonnement et télécharge nginx, PHP, MySQL et toutes leurs dépendances
depuis les dépôts Red Hat.

Fichiers produits dans `dist/` :

| Fichier | Contenu |
|---|---|
| `thalesevents-<v>-<r>.el9.noarch.rpm` | le paquet |
| `thalesevents-<v>-rhel9.tar.gz` | RPM + `install-rhel9.sh` + ce README + `SHA256SUMS` |
| `thalesevents-<v>-rhel9-offline.tar.gz` | idem + dossier `repo/` (dépôt dnf local complet) |

La **version** est lue dans `src/bootstrap.php` (`APP_VERSION`). Les autres valeurs sont
détectées et affichées au début de la construction. Pour ThalesEvents :

| Valeur | Détectée | Option pour la remplacer |
|---|---|---|
| racine web | `public` | `--docroot` |
| dossiers inscriptibles | `public/uploads storage` | `--writable "a b"` |
| configuration | `config/config.php` | `--config` |
| schéma SQL | `database/schema.sql` | `--schema "a.sql b.sql"` |

Avant de construire, le script contrôle la syntaxe PHP, la complétude des traductions anglaises
(`bin/i18n-check.php`) et l'absence d'appel non protégé à l'extension sodium, qui n'existe pas
sous RHEL 9.

Ne sont **jamais** embarqués : la configuration locale (`config/config.php`), le contenu des
dossiers inscriptibles, `.git`, `tests/`, `dist/`, `packaging/`, les scripts d'installation
poste de travail (`install.sh`, `install-macos.sh`, `scripts/`), l'instance MySQL privée macOS
(`mysql/`) et les sauvegardes locales.

## 2. Installer

```bash
tar xzf thalesevents-1.7.4-rhel9.tar.gz && cd thalesevents-1.7.4-rhel9
sudo ./install-rhel9.sh --url https://evenements.example.com \
     --cert /chemin/fullchain.pem --key /chemin/privkey.pem
```

`install-rhel9.sh` vérifie l'intégrité du bundle, puis il active le flux de module PHP ≥ 8.1.
Le PHP par défaut de RHEL 9 est en 8.0 : le script choisit le flux le plus récent disponible,
ou celui donné par `PHP_STREAM=8.2`. Il installe ensuite le RPM et ses dépendances, puis
lance `thalesevents-setup`.
Avec le bundle hors ligne, aucun accès réseau n'est nécessaire.

Sans `--cert` / `--key`, un certificat **auto-signé** est généré : remplacez-le avant la
mise en production. Pour cela, relancez `thalesevents-setup --cert … --key …`.

Une fois l'installation finie, ouvrez **`https://…/setup`** pour créer le premier
Administrateur, puis configurez le connecteur Exchange depuis l'administration.

### Options de `thalesevents-setup`

| Option | Rôle |
|---|---|
| `--url URL` | URL publique (HTTP ou HTTPS, port facultatif, pas de sous-chemin) |
| `--cert F --key F` | certificat TLS (chaîne complète) et clé privée |
| `--timezone TZ` | fuseau horaire de l'application (défaut : celui du système, ou Europe/Paris s'il est en UTC) |
| `--db-host H --db-port P --db-password M` | utiliser un MySQL externe au lieu du MySQL local |
| `--db-name`, `--db-user` | noms de la base et du compte (défaut : `thalesevents`) |
| `--no-firewall` | ne pas toucher à firewalld |
| `-y` | aucune question |
| `--refresh` | réappliquer droits, SELinux et nginx (fait automatiquement à chaque mise à jour) |

Le script est **idempotent** : on peut le relancer pour changer l'URL, le fuseau horaire ou le
certificat. Le mot de passe MySQL et la clé `app_secret` existants sont alors réutilisés.

## 3. Ce que fait l'installation

| Élément | Détail |
|---|---|
| Application | `/opt/thalesevents`. Code en lecture seule (root) ; `public/uploads` et `storage` appartiennent au compte `thalesevents` |
| PHP-FPM | pool dédié `/etc/php-fpm.d/thalesevents.conf`, socket `/run/php-fpm/thalesevents.sock`, compte `thalesevents`. Délai de 300 s pour les envois d'invitations synchrones. Journal d'erreurs imposé dans `/var/log/thalesevents/php-error.log` |
| nginx | `/etc/nginx/conf.d/thalesevents.conf` + `/etc/thalesevents/nginx-app.conf`. Redirection HTTP → HTTPS, TLS 1.2/1.3, contrôleur frontal (`/e/{jeton}`, `/lang/en`…). Les en-têtes de sécurité des pages viennent de l'application (CSP stricte, `X-Frame-Options: DENY`, HSTS) : nginx ne les duplique pas et ne les pose que sur les fichiers statiques. Images déposées servies avec `CSP: sandbox`, sans aucune exécution de script. `router.php`, SQL, journaux et `.eml` inaccessibles. Configuration validée par `nginx -t` avant remplacement |
| MySQL 8 | `mysqld` activé, écoute sur 127.0.0.1 uniquement, utf8mb4. Mot de passe root aléatoire (`/root/.my.cnf`), compte anonyme et base `test` supprimés. Base et compte applicatif dédiés, mot de passe aléatoire (`/etc/thalesevents/db.cnf`, 0640). **L'application se connecte par le socket Unix** `/var/lib/mysql/mysql.sock`. Schéma importé si la base est vide, puis tenu à jour par l'application elle-même |
| Configuration | `config/config.php` généré au format de ThalesEvents (voir § 5), paramètres dans `/etc/thalesevents/thalesevents.env` |
| SELinux | `httpd_sys_content_t` sur le code, `httpd_sys_rw_content_t` sur `public/uploads`, `storage` et les sessions. `httpd_can_network_connect` activé pour Exchange (EWS, Graph, SMTP), `httpd_can_network_connect_db` pour un MySQL externe |
| Pare-feu | ouvre http/https (ou le port de l'URL) ; MySQL reste fermé |
| Sauvegarde | `thalesevents-backup.timer` chaque nuit vers 2 h 30 : dump MySQL, fichiers déposés, `storage` (hors sessions actives) et configuration, dans `/var/lib/thalesevents/backups`, conservés 14 jours |
| Journaux | `/var/log/nginx/thalesevents.*.log`, `/var/log/thalesevents/php-error.log` (logrotate) |

## 4. Exploitation

```bash
thalesevents-backup                       # sauvegarde immédiate
thalesevents-backup --list                # sauvegardes disponibles
thalesevents-backup --restore 20261202-023015
dnf upgrade ./thalesevents-1.7.5-1.el9.noarch.rpm   # mise à jour (données et config conservées)
dnf remove thalesevents                   # désinstallation (base MySQL et sauvegardes conservées)
systemctl status php-fpm nginx mysqld thalesevents-backup.timer
```

Après une mise à jour du RPM, le schéma de la base est complété automatiquement au premier
accès à l'application. Il n'y a pas de script de migration à lancer.

## 5. Compatibilité avec le code de ThalesEvents (vérifiée sur la version 1.7.0)

1. **Format de configuration** : `thalesevents-setup` écrit exactement le format lu par
   `src/Config.php` et écrit par `bin/install.php` :
   `base_url`, `listen` (vide sous nginx), `timezone`, `debug`, `app_secret`, et
   `db` = `host`, `port`, `name`, `user`, `pass`, `socket`.
   La clé `app_secret` chiffre les secrets du connecteur Exchange stockés en base. Elle est
   **toujours conservée**, même si un `config/config.php` d'une autre origine est remplacé ;
   sinon, ces secrets deviendraient illisibles.
2. **Dossiers inscriptibles** : `public/uploads` (images de l'éditeur riche) et `storage`
   (journaux, sessions, mails du mode « journal local », marqueur de version du schéma).
3. **Schéma SQL** : `database/schema.sql`, idempotent. Il est importé par `thalesevents-setup`
   si la base est vide, puis réappliqué par l'application après chaque mise à jour. Le compte
   applicatif a donc tous les droits sur sa base (et seulement sur elle).
4. **Fuseau horaire** : l'application applique celui de `config/config.php`, et le passage
   d'un évènement en « passé » en dépend. La valeur `date.timezone` du pool PHP-FPM ne sert
   que de secours.
5. **Extension sodium** : absente de RHEL 9. Depuis la version 1.6.0, ThalesEvents chiffre ses
   secrets en AES-256-GCM via OpenSSL et n'en a plus besoin.
6. **Langues** : `lang/en.php` (interface anglaise) est embarqué.

## 6. Sécurité (reporté dans `docs/SECURITE.md`)

- Exécution PHP sous un compte dédié, sans shell ; code non modifiable par PHP.
- MySQL sans exposition réseau, accès par socket, compte applicatif limité à sa base,
  secrets en 0640/0600.
- SELinux enforcing pris en charge ; aucune exécution de code dans les dossiers de téléversement.
- TLS 1.2+ uniquement, HSTS, `server_tokens off`, `expose_php off`, cookies de session `HttpOnly`.
- Sauvegardes sans les fichiers de session (jetons de connexion actifs). Chiffrables en aval :
  copiez `/var/lib/thalesevents/backups` vers un stockage externe.
