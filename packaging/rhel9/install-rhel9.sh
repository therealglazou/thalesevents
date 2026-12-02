#!/bin/bash
# =============================================================================
#  ThalesEvents — installation sur Red Hat Enterprise Linux 9
#
#  Installe nginx, PHP-FPM ≥ 8.1, MySQL 8 et le paquet ThalesEvents, puis lance
#  thalesevents-setup avec les options reçues.
#
#    sudo ./install-rhel9.sh --url https://evenements.example.com \
#         [--cert fullchain.pem --key privkey.pem] [autres options de thalesevents-setup]
#
#  - Bundle en ligne : les paquets viennent des dépôts RHEL (BaseOS / AppStream).
#  - Bundle hors ligne (dossier repo/ présent) : aucun accès réseau nécessaire.
#  Variable PHP_STREAM : force le flux de module PHP (8.1, 8.2, 8.3…).
# =============================================================================
set -Eeuo pipefail
HERE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)

msg()  { printf '\033[1;34m==>\033[0m %s\n' "$*"; }
die()  { printf '\033[1;31m[x]\033[0m %s\n' "$*" >&2; exit 1; }

[[ $EUID -eq 0 ]] || die "À lancer en root : sudo $0 $*"
. /etc/os-release
[[ ${VERSION_ID%%.*} == 9 ]] || die "Ce bundle est prévu pour RHEL 9 (détecté : ${PRETTY_NAME:-?})."

RPM=$(find "$HERE" -maxdepth 1 -name 'thalesevents-*.el9.noarch.rpm' | sort -V | tail -n1)
[[ -n $RPM ]] || die "RPM thalesevents introuvable dans $HERE"
if [[ -f $HERE/SHA256SUMS ]]; then
  msg "Contrôle d'intégrité"
  (cd "$HERE" && sha256sum --quiet -c SHA256SUMS) || die "Bundle corrompu (SHA256SUMS)."
fi

php_installed=$(rpm -q --qf '%{VERSION}' php-common 2>/dev/null || true)
php_too_old=0
if [[ $php_installed =~ ^[0-9] ]] && [[ $(printf '%s\n8.1\n' "$php_installed" | sort -V | head -n1) != 8.1 ]]; then
  php_too_old=1
fi

if [[ -d $HERE/repo ]]; then
  # ------------------------------------------------------------------ hors ligne
  msg "Dépôt local hors ligne"
  cat > /etc/yum.repos.d/thalesevents-offline.repo <<REPO
[thalesevents-offline]
name=ThalesEvents - dépôt hors ligne
baseurl=file://$HERE/repo
enabled=1
gpgcheck=0
module_hotfixes=1
REPO
  DNF=(dnf -y --disablerepo='*' --enablerepo=thalesevents-offline)
  [[ $php_too_old -eq 1 ]] && "${DNF[@]}" upgrade 'php*'
  "${DNF[@]}" install "$RPM" firewalld
else
  # ------------------------------------------------------------------ en ligne
  if command -v subscription-manager >/dev/null 2>&1; then
    subscription-manager status >/dev/null 2>&1 || echo "Avertissement : système non enregistré auprès de Red Hat." >&2
  fi
  if [[ -z $php_installed || $php_too_old -eq 1 ]]; then
    stream=${PHP_STREAM:-}
    if [[ -z $stream ]]; then
      stream=$(dnf -q module list php 2>/dev/null | awk '$1=="php"{print $2}' \
               | grep -E '^8\.[1-9]$' | sort -V | tail -n1 || true)
    fi
    if [[ -n $stream ]]; then
      msg "PHP : activation du flux de module php:$stream"
      dnf -y -q module reset php
      dnf -y -q module enable "php:$stream"
      [[ $php_too_old -eq 1 ]] && dnf -y distro-sync 'php*'
    else
      die "Aucun flux PHP ≥ 8.1 disponible (RHEL 9.1 minimum, dépôt AppStream requis)."
    fi
  fi
  msg "Installation de nginx, PHP-FPM, MySQL et ThalesEvents"
  dnf -y install "$RPM"
fi

msg "Configuration"
exec /usr/sbin/thalesevents-setup "$@"
