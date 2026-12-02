#!/bin/bash
# =============================================================================
#  ThalesEvents — construction du paquet RPM pour Red Hat Enterprise Linux 9
#
#  Produit, dans le dossier de sortie (dist/ par défaut) :
#    - thalesevents-<version>-<release>.el9.noarch.rpm
#    - thalesevents-<version>-rhel9.tar.gz           (RPM + install-rhel9.sh + README)
#    - thalesevents-<version>-rhel9-offline.tar.gz   (avec --offline : + dépôt local
#      contenant nginx, PHP-FPM ≥ 8.1, MySQL 8 et toutes leurs dépendances)
#
#  Usage : packaging/rhel9/build-rpm.sh [options]
#    -s, --source DIR       racine du code ThalesEvents (défaut : ../.. de ce script)
#    -v, --version X.Y.Z    version (défaut : APP_VERSION de src/bootstrap.php, fichier
#                           VERSION, git describe, sinon 1.0.0)
#    -r, --release N        release RPM (défaut : 1)
#    -o, --output DIR       dossier de sortie (défaut : <source>/dist)
#        --docroot REL      racine web relative (défaut : auto, « public » ou « . »)
#        --writable "A B"   dossiers inscriptibles relatifs (défaut : auto‑détection)
#        --config REL       fichier de configuration de l'application
#                           (défaut : config/config.php)
#        --schema "A B"     scripts SQL d'initialisation, dans l'ordre (défaut : auto)
#        --offline          construit aussi le bundle hors ligne (podman ou docker requis ;
#                           à lancer sur un hôte RHEL 9 enregistré pour obtenir les
#                           paquets Red Hat via l'image UBI 9)
#        --base-image IMG   image utilisée pour --offline / la construction en conteneur
#                           (défaut : registry.access.redhat.com/ubi9/ubi)
#        --php-stream X.Y   flux de module PHP à embarquer en hors ligne (défaut : 8.2)
#    -h, --help
# =============================================================================
set -Eeuo pipefail

SCRIPT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
SRC_DIR=$(cd "$SCRIPT_DIR/../.." && pwd)
VERSION=""
RELEASE="1"
OUT_DIR=""
DOCROOT_REL=""
WRITABLE_DIRS=""
WRITABLE_SET=0
CONFIG_REL="config/config.php"
SCHEMA_FILES=""
SCHEMA_SET=0
OFFLINE=0
BASE_IMAGE="registry.access.redhat.com/ubi9/ubi"
PHP_STREAM="8.2"

# Paquets requis sur la cible (source unique : Requires du .spec et bundle hors ligne).
# Extensions utilisées par ThalesEvents : pdo_mysql (php-mysqlnd), mbstring, dom (php-xml),
# openssl, curl, fileinfo, json, session (php-common). sodium n'est PAS requis : il est
# absent de RHEL 9 (les secrets sont chiffrés en AES-256-GCM via OpenSSL).
REQUIRES=(
  "nginx >= 1.20"
  "php-fpm >= 8.1" "php-cli >= 8.1" "php-common >= 8.1"
  "php-mysqlnd" "php-pdo" "php-mbstring" "php-xml" "php-opcache"
  "mysql-server >= 8.0" "mysql >= 8.0"
  "openssl" "curl" "policycoreutils" "policycoreutils-python-utils" "logrotate" "tar" "gzip"
)
RECOMMENDS=("firewalld")

msg()  { printf '\033[1;34m==>\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33m[!]\033[0m %s\n' "$*" >&2; }
die()  { printf '\033[1;31m[x]\033[0m %s\n' "$*" >&2; exit 1; }
usage(){ sed -n '2,28p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'; exit "${1:-0}"; }

while [[ $# -gt 0 ]]; do
  case "$1" in
    -s|--source)   SRC_DIR=$(cd "$2" && pwd); shift 2 ;;
    -v|--version)  VERSION=$2; shift 2 ;;
    -r|--release)  RELEASE=$2; shift 2 ;;
    -o|--output)   OUT_DIR=$2; shift 2 ;;
    --docroot)     DOCROOT_REL=$2; shift 2 ;;
    --writable)    WRITABLE_DIRS=$2; WRITABLE_SET=1; shift 2 ;;
    --config)      CONFIG_REL=$2; shift 2 ;;
    --schema)      SCHEMA_FILES=$2; SCHEMA_SET=1; shift 2 ;;
    --offline)     OFFLINE=1; shift ;;
    --base-image)  BASE_IMAGE=$2; shift 2 ;;
    --php-stream)  PHP_STREAM=$2; shift 2 ;;
    -h|--help)     usage 0 ;;
    *)             warn "Option inconnue : $1"; usage 1 ;;
  esac
done

OUT_DIR=${OUT_DIR:-$SRC_DIR/dist}
mkdir -p "$OUT_DIR"
OUT_DIR=$(cd "$OUT_DIR" && pwd)

# --------------------------------------------------------------------------- version
if [[ -z $VERSION ]]; then
  if [[ -f $SRC_DIR/src/bootstrap.php ]] && grep -q "define('APP_VERSION'" "$SRC_DIR/src/bootstrap.php"; then
    VERSION=$(sed -n "s/^define('APP_VERSION', '\([^']*\)');.*/\1/p" "$SRC_DIR/src/bootstrap.php" | head -n1)
  elif [[ -f $SRC_DIR/VERSION ]]; then
    VERSION=$(tr -d ' \n\r' < "$SRC_DIR/VERSION")
  elif git -C "$SRC_DIR" describe --tags >/dev/null 2>&1; then
    VERSION=$(git -C "$SRC_DIR" describe --tags --abbrev=0 | sed 's/^v//')
  fi
  VERSION=${VERSION:-1.0.0}
fi
[[ $VERSION =~ ^[0-9A-Za-z._+~]+$ ]] || die "Version invalide pour RPM : $VERSION"
[[ $RELEASE =~ ^[0-9A-Za-z._+~]+$ ]] || die "Release invalide pour RPM : $RELEASE"

# --------------------------------------------------------------------------- détection
if [[ -z $DOCROOT_REL ]]; then
  if   [[ -f $SRC_DIR/public/index.php ]]; then DOCROOT_REL="public"
  elif [[ -f $SRC_DIR/index.php ]];        then DOCROOT_REL="."
  else die "Impossible de trouver index.php (ni public/index.php) dans $SRC_DIR — utilisez --docroot."
  fi
fi
[[ -d $SRC_DIR/$DOCROOT_REL ]] || die "Racine web introuvable : $SRC_DIR/$DOCROOT_REL"

if [[ $WRITABLE_SET -eq 0 ]]; then
  for d in uploads public/uploads storage data var logs log cache tmp journal mail-journal mails sessions; do
    [[ -d $SRC_DIR/$d ]] && WRITABLE_DIRS+="$d "
  done
  WRITABLE_DIRS=${WRITABLE_DIRS% }
  if [[ -z $WRITABLE_DIRS ]]; then
    if [[ $DOCROOT_REL == "." ]]; then WRITABLE_DIRS="uploads storage"; else WRITABLE_DIRS="$DOCROOT_REL/uploads storage"; fi
    warn "Aucun dossier inscriptible détecté : utilisation de « $WRITABLE_DIRS » (ajustez avec --writable)."
  fi
fi

if [[ $SCHEMA_SET -eq 0 ]]; then
  while IFS= read -r f; do SCHEMA_FILES+="${f#"$SRC_DIR"/} "; done < <(
    find "$SRC_DIR" -maxdepth 2 -type f -name '*.sql' \
      \( -path "$SRC_DIR/sql/*" -o -path "$SRC_DIR/database/*" -o -path "$SRC_DIR/db/*" \
         -o -path "$SRC_DIR/install/*" -o -path "$SRC_DIR/schema.sql" \) | LC_ALL=C sort)
  SCHEMA_FILES=${SCHEMA_FILES% }
fi

msg "ThalesEvents $VERSION-$RELEASE"
msg "  source        : $SRC_DIR"
msg "  racine web    : $DOCROOT_REL"
msg "  inscriptibles : $WRITABLE_DIRS"
msg "  configuration : $CONFIG_REL"
no_schema="<aucun : créé par l'application>"
msg "  schéma SQL    : ${SCHEMA_FILES:-$no_schema}"

# --------------------------------------------------------------------------- contrôles
if command -v php >/dev/null 2>&1; then
  msg "Contrôle de syntaxe PHP"
  errs=0
  while IFS= read -r -d '' f; do
    php -l "$f" >/dev/null 2>&1 || { warn "Erreur de syntaxe : ${f#"$SRC_DIR"/}"; errs=$((errs+1)); }
  done < <(find "$SRC_DIR" -name '*.php' -not -path '*/.git/*' -not -path '*/dist/*' -not -path '*/mysql/*' \
             -not -path '*/node_modules/*' -not -path '*/vendor/*' -print0)
  [[ $errs -eq 0 ]] || die "$errs fichier(s) PHP en erreur."
  if [[ -f $SRC_DIR/bin/i18n-check.php ]]; then
    php "$SRC_DIR/bin/i18n-check.php" >/dev/null || die "Traductions anglaises incomplètes : php bin/i18n-check.php"
  fi
fi
# Garde-fou : RHEL 9 ne fournit pas l'extension sodium
if grep -rqE '\bsodium_[a-z_]+\(' --include='*.php' "$SRC_DIR/src" "$SRC_DIR/public" 2>/dev/null \
   && ! grep -rq "function_exists('sodium_" "$SRC_DIR/src"; then
  die "Le code appelle sodium sans repli : cette extension n'existe pas sous RHEL 9."
fi

# --------------------------------------------------------------------------- préparation
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT
TOP="$WORK/rpmbuild"
mkdir -p "$TOP"/{SOURCES,SPECS,BUILD,RPMS,SRPMS} "$WORK/app/app" "$WORK/pkg/pkg"

msg "Préparation de l'arborescence applicative"
# Exclus : outillage de développement, scripts d'installation poste de travail (php -S),
# instance MySQL privée macOS (mysql/), sauvegardes et fichiers d'exécution locaux.
tar -C "$SRC_DIR" \
  --exclude=./.git --exclude=./.github --exclude=./.gitlab-ci.yml --exclude=./.idea --exclude=./.vscode \
  --exclude=./node_modules --exclude=./tests --exclude=./dist --exclude=./packaging \
  --exclude=./install.sh --exclude=./install-macos.sh --exclude=./scripts --exclude=./mysql \
  --exclude=./storage/backups --exclude=./storage/server.pid --exclude=./storage/schema-version \
  --exclude='*.log' --exclude='*.pid' --exclude='*.sock' --exclude=./.env --exclude='.DS_Store' \
  -cf - . | tar -C "$WORK/app/app" -xf -

# Ne jamais embarquer la configuration ni les données de développement
rm -f "$WORK/app/app/$CONFIG_REL" "$WORK/app/app/$CONFIG_REL".bak-*
for d in $WRITABLE_DIRS; do
  if [[ -d $WORK/app/app/$d ]]; then
    find "$WORK/app/app/$d" -mindepth 1 -type f -not -name '.gitkeep' -not -name '.htaccess' -delete 2>/dev/null || true
    find "$WORK/app/app/$d" -mindepth 1 -depth -type d -empty -not -path "*/storage/*" -delete 2>/dev/null || true
  fi
  mkdir -p "$WORK/app/app/$d"
done
mkdir -p "$WORK/app/app/$(dirname "$CONFIG_REL")"
printf '%s\n' "$VERSION" > "$WORK/app/app/VERSION"

cp "$SCRIPT_DIR"/files/* "$WORK/pkg/pkg/"
{
  echo "# Valeurs figées à la construction du paquet — ne pas modifier"
  printf 'TE_VERSION=%q\n'        "$VERSION-$RELEASE"
  printf 'TE_DOCROOT_REL=%q\n'    "$DOCROOT_REL"
  printf 'TE_WRITABLE_DIRS=%q\n'  "$WRITABLE_DIRS"
  printf 'TE_CONFIG_REL=%q\n'     "$CONFIG_REL"
  printf 'TE_SCHEMA_FILES=%q\n'   "$SCHEMA_FILES"
} > "$WORK/pkg/pkg/build.env"

tar -C "$WORK/app" -czf "$TOP/SOURCES/thalesevents-app-$VERSION.tar.gz" app
tar -C "$WORK/pkg" -czf "$TOP/SOURCES/thalesevents-packaging-$VERSION.tar.gz" pkg

req_lines=""; for r in "${REQUIRES[@]}"; do req_lines+="Requires:       $r"$'\n'; done
rec_lines=""; for r in "${RECOMMENDS[@]}"; do rec_lines+="Recommends:     $r"$'\n'; done
awk -v ver="$VERSION" -v rel="$RELEASE" -v req="$req_lines" -v rec="$rec_lines" \
    -v date="$(LC_ALL=C date '+%a %b %d %Y')" '
  { gsub(/@VERSION@/, ver); gsub(/@RELEASE@/, rel); gsub(/@CHANGELOG_DATE@/, date) }
  /^@REQUIRES@$/   { printf "%s", req; next }
  /^@RECOMMENDS@$/ { printf "%s", rec; next }
  { print }' "$SCRIPT_DIR/thalesevents.spec.in" > "$TOP/SPECS/thalesevents.spec"

# --------------------------------------------------------------------------- rpmbuild
RPM_NAME="thalesevents-$VERSION-$RELEASE.el9.noarch.rpm"
ENGINE=""
command -v podman >/dev/null 2>&1 && ENGINE=podman
[[ -z $ENGINE ]] && command -v docker >/dev/null 2>&1 && ENGINE=docker

if command -v rpmbuild >/dev/null 2>&1; then
  msg "Construction du RPM (rpmbuild local)"
  rpmbuild --quiet --define "_topdir $TOP" --define "dist .el9" -bb "$TOP/SPECS/thalesevents.spec"
elif [[ -n $ENGINE ]]; then
  msg "Construction du RPM dans un conteneur $BASE_IMAGE ($ENGINE)"
  "$ENGINE" run --rm -v "$TOP:/rpmbuild:Z" "$BASE_IMAGE" bash -ec \
    'dnf -q -y install rpm-build >/dev/null && rpmbuild --quiet --define "_topdir /rpmbuild" --define "dist .el9" -bb /rpmbuild/SPECS/thalesevents.spec'
else
  die "rpmbuild introuvable (dnf install rpm-build) et aucun moteur de conteneur disponible."
fi
cp "$TOP/RPMS/noarch/$RPM_NAME" "$OUT_DIR/"
msg "RPM : $OUT_DIR/$RPM_NAME"

# --------------------------------------------------------------------------- bundles
make_bundle() { # $1 = nom du dossier, $2 = 1 si hors ligne
  local name=$1 b="$WORK/bundle/$1"
  mkdir -p "$b"
  cp "$OUT_DIR/$RPM_NAME" "$b/"
  install -m 0755 "$SCRIPT_DIR/install-rhel9.sh" "$b/install-rhel9.sh"
  cp "$SCRIPT_DIR/README.md" "$b/README.md"
  if [[ ${2:-0} -eq 1 ]]; then cp -a "$WORK/repo" "$b/repo"; fi
  # shellcheck disable=SC2094  # SHA256SUMS est exclu de la liste lue par find
  (cd "$b" && find . -type f ! -name SHA256SUMS -print0 | LC_ALL=C sort -z | xargs -0 sha256sum > SHA256SUMS)
  tar -C "$WORK/bundle" -czf "$OUT_DIR/$name.tar.gz" "$name"
  msg "Bundle : $OUT_DIR/$name.tar.gz"
}
make_bundle "thalesevents-$VERSION-rhel9" 0

if [[ $OFFLINE -eq 1 ]]; then
  [[ -n $ENGINE ]] || die "--offline nécessite podman ou docker."
  [[ $BASE_IMAGE == *ubi9* ]] || warn "Image $BASE_IMAGE : les paquets ne proviendront pas de Red Hat (support RHEL non garanti)."
  msg "Téléchargement de nginx, PHP $PHP_STREAM, MySQL et de toutes leurs dépendances"
  mkdir -p "$WORK/repo"
  cp "$OUT_DIR/$RPM_NAME" "$WORK/repo/"
  pkgs=""; for r in "${REQUIRES[@]}" "${RECOMMENDS[@]}"; do pkgs+="${r%% *} "; done
  # shellcheck disable=SC2016  # script exécuté dans le conteneur (variables du conteneur)
  "$ENGINE" run --rm -v "$WORK/repo:/repo:Z" -e PKGS="$pkgs" -e STREAM="$PHP_STREAM" "$BASE_IMAGE" bash -ec '
    dnf -q -y module reset php >/dev/null
    dnf -q -y module enable "php:$STREAM"
    dnf -q -y install dnf-plugins-core createrepo_c >/dev/null
    # shellcheck disable=SC2086
    dnf -q -y download --resolve --alldeps --destdir /repo $PKGS
    createrepo_c -q /repo'
  n=$(find "$WORK/repo" -name '*.rpm' | wc -l)
  [[ $n -gt 20 ]] || die "Dépôt hors ligne incomplet ($n paquets) : l'hôte a‑t‑il accès aux dépôts RHEL 9 ?"
  msg "Dépôt hors ligne : $n paquets"
  make_bundle "thalesevents-$VERSION-rhel9-offline" 1
fi

msg "Terminé."
