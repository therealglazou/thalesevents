# shellcheck shell=bash
# Fonctions communes aux scripts d'installation Linux et macOS de ThalesEvents.
# Compatible bash 3.2 (macOS). Aucune commande ne requiert sudo.

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PID_FILE="$APP_DIR/storage/server.pid"
LOG_FILE="$APP_DIR/storage/logs/server.log"
PHP_BIN="${PHP_BIN:-php}"

c_blue=$'\033[1;34m'; c_green=$'\033[32m'; c_red=$'\033[31m'; c_dim=$'\033[2m'; c_off=$'\033[0m'
info()  { printf '%s==>%s %s\n' "$c_blue" "$c_off" "$*"; }
ok()    { printf '%s✔%s %s\n' "$c_green" "$c_off" "$*"; }
die()   { printf '%sERREUR%s : %s\n' "$c_red" "$c_off" "$*" >&2; exit 1; }

banner() {
  printf '\n%s  T H A L E S   E V E N T S%s\n' "$c_blue" "$c_off"
  printf '%s  Installation et lancement (sans droits administrateur)%s\n\n' "$c_dim" "$c_off"
}

# ask VAR "Question" "défaut"  — n'interroge pas si VAR est déjà défini dans l'environnement
ask() {
  local __var="$1" __q="$2" __def="${3:-}" __ans=""
  if [ -n "${!__var:-}" ]; then return 0; fi
  if [ "${TE_NONINTERACTIVE:-0}" = "1" ]; then eval "$__var=\$__def"; return 0; fi
  if [ -n "$__def" ]; then read -r -p "  $__q [$__def] : " __ans; else read -r -p "  $__q : " __ans; fi
  [ -z "$__ans" ] && __ans="$__def"
  eval "$__var=\$__ans"
}

ask_secret() {
  local __var="$1" __q="$2" __ans=""
  if [ -n "${!__var+x}" ] && [ -n "${!__var}" ]; then return 0; fi
  if [ "${TE_NONINTERACTIVE:-0}" = "1" ]; then eval "$__var=''"; return 0; fi
  read -r -s -p "  $__q : " __ans; echo
  eval "$__var=\$__ans"
}

# cfg clé.sous_clé [défaut] : valeur de la configuration existante
cfg() {
  if [ -f "$APP_DIR/config/config.php" ]; then
    "$PHP_BIN" -r '$c=require $argv[1]; foreach(explode(".",$argv[2]) as $k){ $c=is_array($c)?($c[$k]??null):null; } echo ($c===null||$c==="") ? ($argv[3]??"") : $c;' "$APP_DIR/config/config.php" "$1" "${2:-}"
  else
    printf '%s' "${2:-}"
  fi
}

# has_hook nom : vrai si le script appelant définit cette fonction (ex. gestion MySQL sous macOS)
has_hook() { declare -F "$1" >/dev/null 2>&1; }

default_timezone() {
  local tz=""
  if [ -L /etc/localtime ]; then tz="$(readlink /etc/localtime | sed -n 's#.*zoneinfo/##p')"; fi
  printf '%s' "${tz:-Europe/Paris}"
}

check_php() {
  command -v "$PHP_BIN" >/dev/null 2>&1 || die "PHP est introuvable. $(php_install_hint)"
  "$PHP_BIN" "$APP_DIR/bin/install.php" check || die "Prérequis PHP non satisfaits. $(php_install_hint)"
}

is_running() {
  [ -f "$PID_FILE" ] && kill -0 "$(cat "$PID_FILE")" 2>/dev/null
}

port_in_use() {
  "$PHP_BIN" -r '$a=explode(":",$argv[1]);$p=array_pop($a);$h=implode(":",$a);if($h==="0.0.0.0"||$h==="")$h="127.0.0.1";$s=@fsockopen($h,(int)$p,$e,$m,1);exit($s?0:1);' "$1"
}

do_install() {
  banner
  check_php
  local existing_url="" has_cfg=0
  if [ -f "$APP_DIR/config/config.php" ]; then
    has_cfg=1
    existing_url="$(cfg base_url)"
    info "Installation existante détectée : mise à jour (les données sont conservées)."
  fi
  echo
  info "Adresse du service"
  ask TE_BASE_URL "URL de base du service (telle que vue par les utilisateurs)" "${existing_url:-http://localhost:8080}"
  local url_port def_listen_host
  url_port="$(printf '%s' "$TE_BASE_URL" | sed -nE 's#^https?://[^/:]+:([0-9]+).*#\1#p')"
  case "$TE_BASE_URL" in
    http://localhost*|http://127.0.0.1*) def_listen_host="127.0.0.1" ;;
    *) def_listen_host="0.0.0.0" ;;
  esac
  local def_listen="${def_listen_host}:${url_port:-8080}"
  [ "$has_cfg" = 1 ] && [ "$(cfg base_url)" = "$TE_BASE_URL" ] && def_listen="$(cfg listen)"
  ask TE_LISTEN "Adresse d'écoute locale du serveur (hôte:port, port ≥ 1024)" "$def_listen"
  case "$TE_LISTEN" in *:[0-9]*) ;; *) die "Adresse d'écoute invalide : $TE_LISTEN" ;; esac
  local lport="${TE_LISTEN##*:}"
  [ "$lport" -ge 1024 ] 2>/dev/null || die "Sans droits administrateur, le port doit être ≥ 1024 (placez un reverse proxy devant pour 80/443)."
  echo
  if has_hook db_managed_enabled && db_managed_enabled; then
    # Base MySQL installée et administrée par le script : aucune question posée
    info "Base de données MySQL (installée et gérée automatiquement)"
    db_managed_setup
  else
    info "Base de données MySQL"
    ask TE_DB_HOST "Serveur MySQL" "$(cfg db.host 127.0.0.1)"
    ask TE_DB_PORT "Port MySQL" "$(cfg db.port 3306)"
    ask TE_DB_NAME "Nom de la base" "$(cfg db.name thalesevents)"
    ask TE_DB_USER "Utilisateur MySQL" "$(cfg db.user thalesevents)"
    if [ "$has_cfg" = 1 ]; then
      ask_secret TE_DB_PASS "Mot de passe MySQL (laisser vide pour conserver l'actuel)"
      [ -z "${TE_DB_PASS:-}" ] && TE_DB_PASS="$(cfg db.pass)"
    else
      ask_secret TE_DB_PASS "Mot de passe MySQL"
    fi
    TE_DB_SOCKET="${TE_DB_SOCKET:-$(cfg db.socket)}"
  fi
  ask TE_TIMEZONE "Fuseau horaire" "$(cfg timezone "$(default_timezone)")"
  export TE_BASE_URL TE_LISTEN TE_DB_HOST TE_DB_PORT TE_DB_NAME TE_DB_USER TE_DB_PASS TE_TIMEZONE TE_DB_SOCKET
  echo
  mkdir -p "$APP_DIR/storage/logs" "$APP_DIR/storage/sessions" "$APP_DIR/storage/mail" "$APP_DIR/public/uploads"
  chmod 700 "$APP_DIR/storage/sessions" "$APP_DIR/storage/mail" 2>/dev/null || true
  "$PHP_BIN" "$APP_DIR/bin/install.php" install || die "L'installation a échoué."
  ok "Installation terminée."
  echo
  if is_running; then stop_app; fi
  do_start
}

do_start() {
  [ -f "$APP_DIR/config/config.php" ] || die "ThalesEvents n'est pas installé : lancez d'abord ce script sans argument."
  check_php
  if has_hook db_managed_start; then db_managed_start; fi
  if is_running; then ok "ThalesEvents est déjà démarré (PID $(cat "$PID_FILE"))."; return 0; fi
  local listen url
  listen="$("$PHP_BIN" "$APP_DIR/bin/install.php" listen)"
  url="$("$PHP_BIN" -r '$c=require $argv[1]; echo $c["base_url"];' "$APP_DIR/config/config.php")"
  if port_in_use "$listen"; then die "Le port de $listen est déjà utilisé. Modifiez l'adresse d'écoute en relançant l'installation."; fi
  mkdir -p "$(dirname "$LOG_FILE")"
  info "Démarrage du serveur sur ${listen}…"
  (
    cd "$APP_DIR" || exit 1
    PHP_CLI_SERVER_WORKERS="${TE_WORKERS:-8}" nohup "$PHP_BIN" \
      -d upload_max_filesize=8M -d post_max_size=12M -d memory_limit=256M \
      -d max_execution_time=0 -d expose_php=0 -d session.cookie_httponly=1 \
      -S "$listen" -t public public/router.php >>"$LOG_FILE" 2>&1 &
    echo $! >"$PID_FILE"
  )
  local i=0
  while [ $i -lt 20 ]; do
    if port_in_use "$listen"; then break; fi
    sleep 0.3; i=$((i + 1))
  done
  if is_running && port_in_use "$listen"; then
    ok "ThalesEvents est démarré (PID $(cat "$PID_FILE"))."
    printf '\n   Accès : %s%s%s\n   Journal : %s\n   Arrêt : %s stop\n\n' "$c_green" "$url" "$c_off" "$LOG_FILE" "$0"
  else
    rm -f "$PID_FILE"
    tail -n 20 "$LOG_FILE" >&2 || true
    die "Le serveur n'a pas pu démarrer (voir ci-dessus)."
  fi
}

do_stop() {
  stop_app
  if has_hook db_managed_stop; then db_managed_stop; fi
}

stop_app() {
  if is_running; then
    local pid; pid="$(cat "$PID_FILE")"
    # Arrête le serveur et ses processus de travail
    pkill -TERM -P "$pid" 2>/dev/null || true
    kill "$pid" 2>/dev/null || true
    sleep 0.5
    kill -0 "$pid" 2>/dev/null && kill -9 "$pid" 2>/dev/null || true
    rm -f "$PID_FILE"
    ok "ThalesEvents est arrêté."
  else
    rm -f "$PID_FILE"
    info "ThalesEvents n'est pas démarré."
  fi
}

do_status() {
  if has_hook db_managed_status; then db_managed_status || true; fi
  if is_running; then ok "ThalesEvents fonctionne (PID $(cat "$PID_FILE")) sur $("$PHP_BIN" "$APP_DIR/bin/install.php" listen)."
  else info "ThalesEvents est arrêté."; return 3; fi
}

usage() {
  cat <<EOF
Usage : $0 [commande]

  (aucune)     Installe ou met à jour ThalesEvents puis le démarre
  start        Démarre le serveur
  stop         Arrête le serveur
  restart      Redémarre le serveur
  status       Indique si le serveur fonctionne
  autostart    Démarre automatiquement ThalesEvents à l'ouverture de session / au redémarrage
  logs         Affiche le journal du serveur
$(has_hook do_backup && echo "  backup       Sauvegarde la base MySQL gérée dans storage/backups")

Variables d'environnement facultatives (installation non interactive avec TE_NONINTERACTIVE=1) :
  TE_BASE_URL TE_LISTEN TE_DB_HOST TE_DB_PORT TE_DB_NAME TE_DB_USER TE_DB_PASS TE_DB_SOCKET TE_TIMEZONE
  TE_WORKERS (processus PHP, défaut 8)  PHP_BIN (chemin de php)
  macOS : TE_MYSQL=external (serveur MySQL existant)  TE_MYSQL_BINDIR (binaires MySQL à utiliser)
EOF
}

main() {
  case "${1:-install}" in
    install|"") do_install ;;
    start) do_start ;;
    stop) do_stop ;;
    restart) do_stop; do_start ;;
    status) do_status ;;
    autostart) do_autostart ;;
    logs) tail -n 100 -f "$LOG_FILE" ;;
    backup) has_hook do_backup || die "Commande indisponible sur ce système."; do_backup ;;
    -h|--help|help) usage ;;
    *) usage; exit 1 ;;
  esac
}
