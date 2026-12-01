# ThalesEvents

Outil SaaS de création et de gestion de séminaires et webinars : comptes Administrateur / Créateur, évènements bilingues FR/EN, invitations, page publique d'inscription, validation des demandes, communications et connecteur Exchange intégré.

PHP 8.1+ · MySQL 5.7+ / MariaDB 10.4+ · aucune dépendance externe (ni Composer, ni CDN).

## Installation

Prérequis : PHP ≥ 8.1 avec les extensions `pdo_mysql`, `mbstring`, `dom`/`xml`, `sodium`, `openssl` et `curl`, ainsi qu'un serveur MySQL accessible. Les scripts ne demandent **jamais** sudo : tout reste dans le répertoire du produit.

| Système | Commande | MySQL |
|---------|----------|-------|
| Linux   | `./install.sh` | serveur existant, paramètres demandés |
| macOS   | `./install-macos.sh` (PHP via Homebrew : `brew install php`) | **installé et géré automatiquement, aucune question** |

### macOS : MySQL entièrement géré
Le script macOS installe et administre une instance MySQL privée dans `mysql/`, sans sudo ni question :
- **Binaires**, par ordre de préférence :
  1. un MySQL ≥ 8.0 déjà présent (Homebrew ou paquet officiel) ;
  2. l'archive officielle **MySQL 8.4.13 LTS** pour Apple Silicon (macOS ≥ 15), téléchargée une seule fois et vérifiée par somme MD5 ;
  3. `brew install mysql@8.4` (Mac Intel, ou macOS antérieur à 15).
- **Sécurité** : aucune connexion réseau, socket Unix uniquement. Les mots de passe root et applicatif sont aléatoires (`mysql/root.cnf`, `config/config.php`, droits 0600). Le compte anonyme et la base `test` sont supprimés.
- **Cycle de vie** : `start`, `stop`, `restart` et `autostart` pilotent MySQL avec l'application. `./install-macos.sh backup` produit une sauvegarde compressée dans `storage/backups/`.
- Relancer le script met à jour l'installation en conservant les données et les mots de passe.
- Pour utiliser un serveur MySQL existant à la place : `TE_MYSQL=external ./install-macos.sh`. Les questions MySQL sont alors posées.

Sous Linux, le script demande :
- l'**URL de base** du service ;
- l'adresse d'écoute (port ≥ 1024) ;
- les informations **MySQL** : serveur, port, base, utilisateur, mot de passe ;
- le fuseau horaire.

Les deux scripts demandent l'URL de base, l'adresse d'écoute et le fuseau horaire (pré-rempli avec celui du système). Le script crée ensuite la base si les droits le permettent, applique le schéma, écrit `config/config.php` et démarre le serveur.

Au premier accès, l'application demande de créer le **compte Administrateur** initial. Ensuite, toute personne sans compte peut **demander un compte Créateur** depuis la page de connexion. Les Administrateurs acceptent ou refusent ces demandes depuis leur page d'accueil.

Après le remplacement des fichiers par une nouvelle version, le schéma de la base est mis à jour automatiquement au premier accès. Relancer le script d'installation n'est pas nécessaire. Configurez ensuite le connecteur dans **Connecteur Exchange**.

```
./install.sh            # installer ou mettre à jour, puis démarrer
./install.sh start|stop|restart|status|logs
./install.sh autostart  # démarrage automatique (crontab @reboot ; LaunchAgent sous macOS)
```

Pour une installation non interactive, utilisez `TE_NONINTERACTIVE=1 TE_BASE_URL=… TE_DB_HOST=… TE_DB_USER=… TE_DB_PASS=… ./install.sh`.

Relancer le script met à jour une installation existante. Les données et les secrets sont conservés et les réponses précédentes sont proposées par défaut.

### Production
Le serveur intégré `php -S` tourne en multi‑processus (`TE_WORKERS`, 8 par défaut). Placez un reverse proxy HTTPS devant lui et déclarez l'URL publique `https://…` comme URL de base. Un déploiement Apache classique est aussi possible : DocumentRoot `public/`, `.htaccess` fourni.

## Connecteur Exchange
| Mode | Usage |
|------|-------|
| Exchange Web Services | Exchange Server on‑premise (NTLM ou Basic), ou Exchange Online |
| Microsoft Graph | Exchange Online : application Entra ID avec la permission `Mail.Send` |
| SMTP | `smtp.office365.com:587` STARTTLS ou connecteur de réception Exchange |
| Journal local | Recette : les messages sont écrits en `.eml` dans `storage/mail` |

Un bouton permet d'envoyer un message de test et l'historique des derniers envois est affiché.

## Tests
`php tests/e2e.php http://localhost:8080` exécute 77 vérifications de bout en bout sur une instance **vierge** en mode « Journal local ».

## Interface bilingue français / anglais
Chaque page (back-office, connexion, premier lancement, page publique d'inscription, pages d'erreur) affiche en haut à droite un sélecteur **FR | EN**. Le choix est mémorisé en session et par un cookie d'un an.

Sans choix explicite, la langue suit celle du navigateur. Pour la page publique d'un évènement, c'est la langue de l'évènement qui s'applique.

Les textes sont écrits en français dans le code (`__('Texte')`) et traduits dans `lang/en.php`. `php bin/i18n-check.php` signale tout texte non traduit. Les mails envoyés aux invités restent dans la langue de l'évènement.

## Documentation
- `docs/ANALYSE.md` : analyse de la spécification, traçabilité des exigences, décisions sur les points ambigus, modèle de données.
- `docs/SECURITE.md` : mesures de sécurité intégrées et points d'attention pour l'étude de cybersécurité.

## Arborescence
```
install.sh, install-macos.sh, scripts/lib.sh   installation et lancement
bin/install.php                                 création du schéma et de la configuration
database/schema.sql                             schéma MySQL
public/                                         racine web (index.php, router.php, assets, uploads)
src/                                            code applicatif
templates/                                      vues (back-office, page publique, mails)
storage/                                        journaux, sessions, mails (mode journal), sauvegardes
mysql/                                          (macOS) instance MySQL privée : binaires, données, journaux
```
