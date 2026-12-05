# ThalesEvents

A SaaS tool to create and manage seminars and webinars. It covers:
- Administrator and Creator accounts;
- bilingual French/English events;
- invitations and a public registration page;
- registration approval and communications to attendees;
- a built-in Exchange mail connector.

PHP 8.1+ · MySQL 5.7+ / MariaDB 10.4+ · no external dependencies (no Composer, no CDN).

![ThalesEvents event page: key figures, tabs and event form](docs/images/event-page.png)

*An event page in the back office (French interface): remaining capacity and key figures at the top, then tabs for details, invitations, communication, registrations, invitees without response and creators.*

## Features

- **Accounts**:
  - two roles, Administrator and Creator;
  - the initial Administrator account is created on first launch;
  - Administrators create, edit and delete accounts;
  - anyone without an account can **request a Creator account** from the sign-in page. Administrators accept the request (the account is created and an email is sent) or decline it (the request is deleted), from their home page.
- **Events**:
  - Seminars, on-site or on-site and online, with a mandatory seat capacity;
  - Webinars, always online, with an optional capacity;
  - French and English content (English is optional), rich-text descriptions with images and links;
  - one or more dates, an optional location and inviting authority, and a registration deadline;
  - open or restricted invitations, with or without approval by a Creator;
  - several Creators per event;
  - an optional **banner image**, used as the background of the title banner on the registration page, and an **Include the event title in the banner** option (unchecked by default: the title then appears just below the banner);
  - up to 16 **information tabs** (title and rich text, in French and English). Creators add them in both languages at once, reorder them by long-press and drag, and edit them in an accordion. They appear as tabs on the registration page, after the description.
- **Custom registration questions**: each event can add up to 20 questions to its registration form — single choice, drop-down list, multiple choice, yes/no, short and long text, number, date, consent and section headings — in French and English, reordered by drag and drop, with a live preview and copy from another event. Answers appear in the registration list (expandable rows, optional columns, per-option counts), the CSV export and the confirmation emails, and can filter the recipients of a message. The Unit field can be turned off per event.
- **Registration dialog**: the registration page shows a **Register** button that opens the whole form in a centered, scrollable dialog with a close button.
- **Add to calendar**: the registration page has an **Add to my calendar** button next to the dates, which downloads an iCalendar (.ics) file with the whole event.
- **Google Maps in rich texts**: a red map-marker button in every rich-text toolbar asks for an address and inserts a small static map plus an **Open in Google Maps** button. The server fetches the map with a Maps Static API key set by an Administrator (Administration › Google Maps), so the key stays private.
- **Saved rich texts**: every rich-text area has a **⇄** menu to save its whole content, with its formatting, to your account, and to insert a saved text at the cursor later.
- **Event lists**:
  - an **Active / Past** selector shows one list at a time, active events by default;
  - Administrators can also switch between **All / Mine**;
  - every column can be sorted.
- **Invitations and communication**:
  - invitation emails go to addresses typed in or loaded from a text file;
  - free-form rich-text messages can be sent to attendees, pending requests, invitees without response or any other address;
  - one email is sent per recipient.
- **Registrations**:
  - a stable public registration URL that any Creator of the event can publish or take offline;
  - remaining seats are shown and enforced;
  - Creators confirm, unconfirm or delete registrations, and confirming emails the registrant;
  - CSV export;
  - a list of invitees who have not responded.
- **Bilingual interface**: every page shows an **FR | EN** language switch at the top.
- **Product logo and About box**: a dedicated logo (a checked calendar page) is used as the browser favicon, with a dark-theme variant. The footer of every administration page has an **About** link that opens a centered dialog with the logo, the copyright and the author; it closes with its × button or the Escape key.

## Installation

Requirements:
- PHP ≥ 8.1 with the `pdo_mysql`, `mbstring`, `dom`/`xml`, `openssl` and `curl` extensions;
- on Linux, a reachable MySQL server.

The scripts **never** require sudo: everything stays inside the product directory.

| System | Command | MySQL |
|--------|---------|-------|
| Linux  | `./install.sh` | existing server; connection settings are asked for |
| macOS  | `./install-macos.sh` (PHP via Homebrew: `brew install php`) | **installed and managed automatically, no questions asked** |

Both scripts ask for:
- the service **base URL**, as seen by users;
- the local listening address (port ≥ 1024);
- the time zone (defaults to the system's).

The Linux script also asks for the **MySQL** server, port, database, user and password.

The script then:
1. creates the database if permissions allow;
2. applies the schema;
3. writes `config/config.php`;
4. starts the server.

On first access, the application asks you to create the initial **Administrator account**. Then configure mail sending under **Exchange connector**.

```
./install.sh            # install or update, then start
./install.sh start|stop|restart|status|logs
./install.sh autostart  # start automatically (crontab @reboot; LaunchAgent on macOS)
./install-macos.sh backup   # macOS: compressed backup of the managed database
```

For an unattended installation:

```
TE_NONINTERACTIVE=1 TE_BASE_URL=… TE_DB_HOST=… TE_DB_USER=… TE_DB_PASS=… ./install.sh
```

### Updating

Running the script again updates an existing installation. Data and secrets are kept, and previous answers are offered as defaults.

Replacing the product files with a new version is also enough: the database schema is updated automatically on first access.

`stop` shuts down the web server and all its worker processes, including orphaned ones, and checks that the port has been released.

### macOS: fully managed MySQL

The macOS script installs and runs a private MySQL instance in `mysql/`, without sudo and without asking anything.

- **Binaries**, in order of preference:
  1. an existing MySQL ≥ 8.0 (Homebrew or official package);
  2. the official **MySQL 8.4.13 LTS** archive for Apple Silicon (macOS ≥ 15), downloaded once and checked against its MD5 checksum;
  3. `brew install mysql@8.4` (Intel Macs, or macOS earlier than 15).
- **Security**:
  - no network access: the instance is reachable only through a Unix socket;
  - random root and application passwords, stored in `mysql/root.cnf` and `config/config.php` (mode 0600);
  - the anonymous account and the `test` database are removed.
- **Lifecycle**: `start`, `stop`, `restart` and `autostart` control MySQL together with the application, and `backup` writes a compressed dump to `storage/backups/`.
- To use an existing MySQL server instead, run `TE_MYSQL=external ./install-macos.sh`; the MySQL questions are then asked.

### Production on Red Hat Enterprise Linux 9

`packaging/rhel9/` builds an RPM and an installation bundle for RHEL 9. The bundle installs nginx, PHP-FPM ≥ 8.1 and MySQL 8, and configures TLS, SELinux, the firewall and nightly backups. With `--offline`, it embeds every dependency for servers without Internet access.

```
packaging/rhel9/build-rpm.sh            # builds dist/thalesevents-<version>-1.el9.noarch.rpm and a bundle
sudo ./install-rhel9.sh --url https://events.example.com --cert fullchain.pem --key privkey.pem
```

See `packaging/rhel9/README.md` (in French) for details.

### Other production setups

The built-in `php -S` server runs with several worker processes (`TE_WORKERS`, 8 by default). Put an HTTPS reverse proxy in front of it and use the public `https://…` URL as the base URL.

A standard Apache deployment also works: set the DocumentRoot to `public/`; an `.htaccess` file is provided.

## Exchange connector

| Mode | Use |
|------|-----|
| Exchange Web Services | Exchange Server on-premises (NTLM or Basic), or Exchange Online |
| Microsoft Graph | Exchange Online: Entra ID application with the `Mail.Send` permission |
| SMTP | `smtp.office365.com:587` with STARTTLS, or an Exchange receive connector |
| Local log | Testing: messages are written as `.eml` files in `storage/mail` |

Connector secrets are encrypted in the database. The connector page also has a button to send a test message and lists recent messages.

## French / English interface

Every page shows an **FR | EN** switch in the top-right corner. This covers the back office, sign-in, account requests, first launch, the public registration page and error pages.

The choice is remembered in the session and in a one-year cookie. Without an explicit choice:
- the language follows the browser;
- the public page of an event uses the event's language.

Interface texts are written in French in the code (`__('Texte')`) and translated in `lang/en.php`. Run `php bin/i18n-check.php` to list any text that is missing from the dictionary.

Emails to invitees always use the event's language.

## Tests

`php tests/e2e.php http://localhost:8080` runs 164 end-to-end checks (the Google Maps fetch is checked against a local stand-in when `TE_FAKE_MAPS=1`). It needs a **fresh** instance with the connector in "Local log" mode.

## Documentation

These documents are in French:
- `docs/FONCTIONNEL.md`: functional specification of the product, up to date with the current version.
- `docs/ANALYSE.md`: analysis of the functional specification, requirement traceability, decisions on ambiguous points and data model.
- `docs/SECURITE.md`: built-in security measures and points of attention for the cybersecurity review.

## Project layout

```
install.sh, install-macos.sh, scripts/lib.sh   installation and lifecycle scripts
bin/install.php                                 schema and configuration setup
bin/i18n-check.php                              English dictionary coverage check
database/schema.sql                             MySQL schema (idempotent)
lang/en.php                                     English translations of the interface
public/                                         web root (index.php, router.php, assets, uploads)
src/                                            application code
templates/                                      views (back office, public pages, emails)
storage/                                        logs, sessions, emails (log mode), backups
mysql/                                          (macOS) private MySQL instance: binaries, data, logs
docs/                                           analysis, security notes, screenshots
packaging/rhel9/                                RPM packaging for Red Hat Enterprise Linux 9 (nginx, PHP-FPM, MySQL)
tests/e2e.php                                   end-to-end test suite
```
