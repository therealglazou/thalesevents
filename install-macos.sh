#!/bin/bash
# ThalesEvents – installation et lancement sous macOS (sans sudo, compatible bash 3.2)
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
  ok "Démarrage automatique configuré (LaunchAgent $plist)."
}

main "$@"
