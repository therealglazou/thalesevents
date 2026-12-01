#!/bin/bash
# ThalesEvents – installation et lancement sous macOS (sans sudo, compatible bash 3.2)
#
# MySQL est installé et administré automatiquement, sans aucune question :
#   - binaires : MySQL ≥ 8.0 déjà présent, sinon archive officielle MySQL 8.4 LTS (Apple Silicon, macOS ≥ 15)
#     téléchargée et vérifiée (MD5), sinon Homebrew (mysql@8.4, Mac Intel ou macOS plus ancien) ;
#   - instance privée dans ./mysql (données, journaux), accessible uniquement par socket Unix (aucun port réseau) ;
#   - mots de passe root et applicatif générés aléatoirement, stockés en 0600 ;
#   - démarrage / arrêt avec l'application, sauvegarde par « ./install-macos.sh backup ».
# Pour utiliser un serveur MySQL existant à la place : TE_MYSQL=external ./install-macos.sh
set -eu
. "$(cd "$(dirname "$0")" && pwd)/scripts/lib.sh"

# PHP installé par Homebrew (Apple Silicon ou Intel), sans sudo
if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
  for p in /opt/homebrew/bin/php /usr/local/bin/php "$HOME/.local/bin/php"; do
    if [ -x "$p" ]; then PHP_BIN="$p"; break; fi
  done
fi

php_install_hint() {
  echo "Installez PHP ≥ 8.1 avec Homebrew (sans sudo) : « brew install php », puis relancez $0. Vous pouvez aussi indiquer un binaire via PHP_BIN=/chemin/vers/php $0"
}

# ----------------------------------------------------------------------------- MySQL géré

MYSQL_VERSION="8.4.13"
MYSQL_TARBALL="mysql-${MYSQL_VERSION}-macos15-arm64.tar.gz"
MYSQL_TARBALL_MD5="73926da59774274b5cdfe78cd2150840"
MYSQL_URLS="https://cdn.mysql.com/Downloads/MySQL-8.4/${MYSQL_TARBALL} https://cdn.mysql.com/archives/mysql-8.4/${MYSQL_TARBALL} https://downloads.mysql.com/archives/get/p/23/file/${MYSQL_TARBALL}"

MYSQL_DIR="$APP_DIR/mysql"
MYSQL_CNF="$MYSQL_DIR/my.cnf"
MYSQL_ROOT_CNF="$MYSQL_DIR/root.cnf"
MYSQL_DATA="$MYSQL_DIR/data"
MYSQL_PID="$MYSQL_DIR/run/mysqld.pid"
MYSQL_LOG="$MYSQL_DIR/logs/mysqld.log"
MYSQL_DB_NAME="thalesevents"
MYSQL_DB_USER="thalesevents"

# Base gérée par défaut ; une installation existante raccordée à un serveur externe le reste.
db_managed_enabled() {
  case "${TE_MYSQL:-}" in
    external) return 1 ;;
    managed) return 0 ;;
  esac
  [ -d "$MYSQL_DATA" ] && return 0
  [ -f "$APP_DIR/config/config.php" ] && return 1
  return 0
}

db_is_managed_install() { [ -f "$MYSQL_CNF" ] && [ -d "$MYSQL_DATA" ]; }

random_secret() { "$PHP_BIN" -r 'echo bin2hex(random_bytes(20));'; }

md5_of() {
  if command -v md5 >/dev/null 2>&1; then md5 -q "$1"; else md5sum "$1" | cut -d' ' -f1; fi
}

# Vrai si $1 est un mysqld MySQL (pas MariaDB) en version ≥ 8.0
mysqld_usable() {
  local v major
  [ -x "$1" ] || return 1
  v="$("$1" --version 2>/dev/null || true)"
  case "$v" in *MariaDB*|"") return 1 ;; esac
  major="$(printf '%s' "$v" | sed -nE 's/.*Ver ([0-9]+)\..*/\1/p')"
  [ -n "$major" ] && [ "$major" -ge 8 ]
}

# Répertoire contenant mysqld, mysql, mysqladmin et mysqldump
mysql_bindir() { cat "$MYSQL_DIR/bindir"; }

download_mysql() {
  local dist="$MYSQL_DIR/dist" tmp url
  mkdir -p "$dist"
  tmp="$dist/${MYSQL_TARBALL}.part"
  info "Téléchargement de MySQL ${MYSQL_VERSION} LTS (≈160 Mo, une seule fois)…" >&2
  for url in $MYSQL_URLS; do
    if curl -fL --retry 3 --connect-timeout 20 -o "$tmp" "$url" 2>/dev/null; then
      if [ "$(md5_of "$tmp")" = "$MYSQL_TARBALL_MD5" ]; then
        info "Archive vérifiée (MD5). Extraction…" >&2
        tar -xzf "$tmp" -C "$dist"
        rm -f "$tmp"
        printf '%s\n' "$dist/mysql-${MYSQL_VERSION}-macos15-arm64/bin"
        return 0
      fi
      info "Somme de contrôle incorrecte pour $url, archive ignorée." >&2
    fi
  done
  rm -f "$tmp"
  return 1
}

# Trouve ou installe des binaires MySQL utilisables, et les mémorise dans mysql/bindir
db_find_or_install_mysql() {
  local d os_major arch brew_bin
  if [ -f "$MYSQL_DIR/bindir" ] && mysqld_usable "$(mysql_bindir)/mysqld"; then return 0; fi
  for d in ${TE_MYSQL_BINDIR:-} \
           "$MYSQL_DIR/dist/mysql-${MYSQL_VERSION}-macos15-arm64/bin" \
           /opt/homebrew/opt/mysql@8.4/bin /opt/homebrew/opt/mysql/bin \
           /usr/local/opt/mysql@8.4/bin /usr/local/opt/mysql/bin /usr/local/mysql/bin \
           "$(dirname "$(command -v mysqld 2>/dev/null || echo /nonexistent/x)")"; do
    if mysqld_usable "$d/mysqld" && [ -x "$d/mysql" ] && [ -x "$d/mysqladmin" ]; then
      printf '%s\n' "$d" >"$MYSQL_DIR/bindir"
      ok "MySQL trouvé : $d ($("$d/mysqld" --version | sed -nE 's/.*Ver ([^ ]+).*/\1/p'))"
      return 0
    fi
  done
  arch="$(uname -m)"
  os_major="$(sw_vers -productVersion 2>/dev/null | cut -d. -f1 || echo 0)"
  if [ "$arch" = "arm64" ] && [ "${os_major:-0}" -ge 15 ] 2>/dev/null; then
    if d="$(download_mysql)"; then
      printf '%s\n' "$d" >"$MYSQL_DIR/bindir"
      ok "MySQL ${MYSQL_VERSION} installé dans $MYSQL_DIR/dist"
      return 0
    fi
    info "Téléchargement direct impossible, tentative via Homebrew…"
  fi
  brew_bin="$(command -v brew 2>/dev/null || true)"
  [ -z "$brew_bin" ] && for d in /opt/homebrew/bin/brew /usr/local/bin/brew; do [ -x "$d" ] && brew_bin="$d"; done
  if [ -n "$brew_bin" ]; then
    info "Installation de MySQL 8.4 LTS via Homebrew (sans sudo)…"
    HOMEBREW_NO_AUTO_UPDATE=1 HOMEBREW_NO_INSTALL_CLEANUP=1 "$brew_bin" install mysql@8.4 >>"$MYSQL_DIR/logs/install.log" 2>&1 \
      || die "« brew install mysql@8.4 » a échoué (voir $MYSQL_DIR/logs/install.log)."
    d="$("$brew_bin" --prefix mysql@8.4)/bin"
    mysqld_usable "$d/mysqld" || die "Binaire MySQL Homebrew inutilisable : $d/mysqld"
    printf '%s\n' "$d" >"$MYSQL_DIR/bindir"
    ok "MySQL installé via Homebrew : $d"
    return 0
  fi
  die "Impossible d'installer MySQL automatiquement : ce Mac n'est ni Apple Silicon sous macOS ≥ 15, ni équipé de Homebrew. Installez Homebrew (https://brew.sh) puis relancez $0, ou utilisez un serveur existant avec TE_MYSQL=external $0"
}

# Chemin de socket court (limite macOS : 104 caractères)
db_socket_path() {
  if [ -f "$MYSQL_DIR/socket" ]; then cat "$MYSQL_DIR/socket"; return 0; fi
  local s="$MYSQL_DIR/run/mysqld.sock"
  if [ "${#s}" -gt 100 ]; then
    s="${TMPDIR:-/tmp}"; s="${s%/}/thalesevents-$(printf '%s' "$APP_DIR" | md5_stdin | cut -c1-8).sock"
  fi
  printf '%s\n' "$s" >"$MYSQL_DIR/socket"
  printf '%s\n' "$s"
}

md5_stdin() {
  if command -v md5 >/dev/null 2>&1; then md5 -q; else md5sum | cut -d' ' -f1; fi
}

write_mysql_cnf() {
  local sock; sock="$(db_socket_path)"
  cat >"$MYSQL_CNF" <<EOF
# Généré par install-macos.sh – instance MySQL privée de ThalesEvents
[mysqld]
datadir=$MYSQL_DATA
socket=$sock
pid-file=$MYSQL_PID
log-error=$MYSQL_LOG
tmpdir=$MYSQL_DIR/tmp
secure-file-priv=$MYSQL_DIR/files
# Aucun accès réseau : connexions uniquement par socket Unix local
skip-networking=ON
mysqlx=OFF
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
default-time-zone=SYSTEM
skip-name-resolve=ON
innodb_buffer_pool_size=256M
max_connections=200
local_infile=OFF
EOF
  chmod 600 "$MYSQL_CNF"
}

mysql_root() { "$(mysql_bindir)/mysql" --defaults-file="$MYSQL_ROOT_CNF" "$@"; }

db_mysqld_running() { [ -f "$MYSQL_PID" ] && kill -0 "$(cat "$MYSQL_PID")" 2>/dev/null; }

db_managed_start() {
  db_is_managed_install || return 0
  if db_mysqld_running; then return 0; fi
  local bindir sock i=0; bindir="$(mysql_bindir)"; sock="$(db_socket_path)"
  write_mysql_cnf
  info "Démarrage de MySQL…"
  nohup "$bindir/mysqld" --defaults-file="$MYSQL_CNF" >>"$MYSQL_LOG" 2>&1 &
  while [ $i -lt 120 ]; do
    if [ -S "$sock" ] && "$bindir/mysqladmin" --no-defaults --socket="$sock" -uping ping >/dev/null 2>&1; then
      ok "MySQL est démarré (socket $sock)."
      return 0
    fi
    sleep 0.5; i=$((i + 1))
  done
  tail -n 20 "$MYSQL_LOG" >&2 || true
  die "MySQL n'a pas démarré (journal : $MYSQL_LOG)."
}

db_managed_stop() {
  db_is_managed_install || return 0
  if ! db_mysqld_running; then return 0; fi
  local pid i=0; pid="$(cat "$MYSQL_PID")"
  "$(mysql_bindir)/mysqladmin" --defaults-file="$MYSQL_ROOT_CNF" shutdown >/dev/null 2>&1 || kill "$pid" 2>/dev/null || true
  while kill -0 "$pid" 2>/dev/null && [ $i -lt 120 ]; do sleep 0.5; i=$((i + 1)); done
  kill -0 "$pid" 2>/dev/null && kill -9 "$pid" 2>/dev/null || true
  ok "MySQL est arrêté."
}

db_managed_status() {
  db_is_managed_install || return 0
  if db_mysqld_running; then ok "MySQL fonctionne (PID $(cat "$MYSQL_PID"), données dans $MYSQL_DATA)."
  else info "MySQL est arrêté."; fi
}

# Installation / mise à jour de l'instance MySQL privée, puis export des paramètres TE_DB_*
db_managed_setup() {
  mkdir -p "$MYSQL_DIR/run" "$MYSQL_DIR/logs" "$MYSQL_DIR/tmp" "$MYSQL_DIR/files"
  chmod 700 "$MYSQL_DIR" "$MYSQL_DIR/run" "$MYSQL_DIR/logs" "$MYSQL_DIR/tmp" "$MYSQL_DIR/files"
  db_find_or_install_mysql
  local bindir sock app_pass
  bindir="$(mysql_bindir)"
  sock="$(db_socket_path)"
  write_mysql_cnf

  if [ ! -d "$MYSQL_DATA/mysql" ]; then
    info "Initialisation de l'instance MySQL…"
    rm -rf "$MYSQL_DATA"
    "$bindir/mysqld" --defaults-file="$MYSQL_CNF" --initialize-insecure >>"$MYSQL_LOG" 2>&1 \
      || { tail -n 20 "$MYSQL_LOG" >&2; die "Échec de l'initialisation de MySQL (journal : $MYSQL_LOG)."; }
    chmod 700 "$MYSQL_DATA"
  fi
  db_managed_start

  # Mot de passe root aléatoire, défini une seule fois
  if [ ! -f "$MYSQL_ROOT_CNF" ]; then
    local root_pass; root_pass="$(random_secret)"
    "$bindir/mysql" --no-defaults --socket="$sock" -uroot \
      -e "ALTER USER 'root'@'localhost' IDENTIFIED BY '$root_pass';" \
      || die "Impossible de sécuriser le compte root MySQL."
    ( umask 077; printf '[client]\nuser=root\npassword=%s\nsocket=%s\n' "$root_pass" "$sock" >"$MYSQL_ROOT_CNF" )
    chmod 600 "$MYSQL_ROOT_CNF"
    ok "Compte root MySQL sécurisé (mot de passe aléatoire dans mysql/root.cnf)."
  else
    # Le socket peut avoir changé : on garde root.cnf cohérent
    "$PHP_BIN" -r '$f=$argv[1];$c=file_get_contents($f);$c=preg_replace("/^socket=.*$/m","socket=".$argv[2],$c);file_put_contents($f,$c);' "$MYSQL_ROOT_CNF" "$sock"
  fi

  # Compte applicatif : mot de passe conservé d'une mise à jour à l'autre
  app_pass=""
  if [ -f "$APP_DIR/config/config.php" ] && [ "$(cfg db.socket)" = "$sock" ]; then app_pass="$(cfg db.pass)"; fi
  [ -z "$app_pass" ] && app_pass="$(random_secret)"
  mysql_root -e "
    CREATE DATABASE IF NOT EXISTS \`$MYSQL_DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS '$MYSQL_DB_USER'@'localhost' IDENTIFIED BY '$app_pass';
    ALTER USER '$MYSQL_DB_USER'@'localhost' IDENTIFIED BY '$app_pass';
    GRANT ALL PRIVILEGES ON \`$MYSQL_DB_NAME\`.* TO '$MYSQL_DB_USER'@'localhost';
    DROP USER IF EXISTS ''@'localhost';
    DROP DATABASE IF EXISTS test;
    FLUSH PRIVILEGES;" || die "Impossible de créer la base et le compte applicatif MySQL."
  ok "Base « $MYSQL_DB_NAME » et compte applicatif prêts."

  TE_DB_SOCKET="$sock"; TE_DB_HOST="localhost"; TE_DB_PORT="3306"
  TE_DB_NAME="$MYSQL_DB_NAME"; TE_DB_USER="$MYSQL_DB_USER"; TE_DB_PASS="$app_pass"
}

do_backup() {
  db_is_managed_install || die "La sauvegarde automatique ne concerne que la base MySQL gérée par ce script."
  db_managed_start
  local dir="$APP_DIR/storage/backups" file
  mkdir -p "$dir"; chmod 700 "$dir"
  file="$dir/thalesevents-$(date +%Y%m%d-%H%M%S).sql.gz"
  "$(mysql_bindir)/mysqldump" --defaults-file="$MYSQL_ROOT_CNF" --single-transaction --routines --triggers \
    --default-character-set=utf8mb4 "$MYSQL_DB_NAME" | gzip >"$file"
  chmod 600 "$file"
  ok "Sauvegarde : $file"
}

# ----------------------------------------------------------------------------- démarrage automatique

# Démarrage automatique à l'ouverture de session via un LaunchAgent utilisateur (sans sudo)
do_autostart() {
  local agent_dir="$HOME/Library/LaunchAgents"
  local plist="$agent_dir/com.thalesevents.server.plist"
  mkdir -p "$agent_dir"
  cat >"$plist" <<EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
  <key>Label</key><string>com.thalesevents.server</string>
  <key>ProgramArguments</key>
  <array><string>/bin/bash</string><string>$APP_DIR/install-macos.sh</string><string>start</string></array>
  <key>EnvironmentVariables</key><dict><key>PHP_BIN</key><string>$(command -v "$PHP_BIN")</string></dict>
  <key>WorkingDirectory</key><string>$APP_DIR</string>
  <key>RunAtLoad</key><true/>
  <key>AbandonProcessGroup</key><true/>
  <key>StandardOutPath</key><string>$APP_DIR/storage/logs/launchd.log</string>
  <key>StandardErrorPath</key><string>$APP_DIR/storage/logs/launchd.log</string>
</dict>
</plist>
EOF
  launchctl unload "$plist" 2>/dev/null || true
  launchctl load "$plist"
  ok "Démarrage automatique de ThalesEvents et de MySQL configuré (LaunchAgent $plist)."
}

main "$@"
