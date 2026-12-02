#!/usr/bin/env bash
# ThalesEvents – installation et lancement sous Linux (sans sudo)
set -euo pipefail
. "$(cd "$(dirname "$0")" && pwd)/scripts/lib.sh"

php_install_hint() {
  echo "Installez PHP ≥ 8.1 avec les extensions pdo_mysql, mbstring, xml, curl, openssl (paquets php-cli php-mysql php-mbstring php-xml php-curl), demandez-le à votre administrateur système, ou indiquez un binaire PHP via PHP_BIN=/chemin/vers/php $0"
}

# Démarrage automatique au redémarrage de la machine via la crontab de l'utilisateur (sans sudo)
do_autostart() {
  command -v crontab >/dev/null 2>&1 || die "crontab indisponible sur ce système."
  local line="@reboot cd '$APP_DIR' && PHP_BIN='$(command -v "$PHP_BIN")' ./install.sh start >/dev/null 2>&1"
  ( crontab -l 2>/dev/null | grep -v "ThalesEvents-autostart" || true; echo "$line # ThalesEvents-autostart" ) | crontab -
  ok "Démarrage automatique configuré dans votre crontab (@reboot)."
}

main "$@"
