#!/usr/bin/env bash
set -euo pipefail
worker="$1"
data="$RUNNER_TEMP/eye-candy-$worker"
mkdir -p "$data/plugins"
cp "$VG_PHAR" "$data/plugins/VanillaGenerator.phar"
cp "$VG_SOURCE_ROOT/.github/scripts/EyeCandy.php" "$data/plugins/"
cat > "$data/server.properties" <<EOF
server-ip=127.0.0.1
server-port=$((20000 + worker))
enable-ipv6=off
enable-query=off
level-type=flat
level-name=eye-candy
auto-save=off
view-distance=2
EOF
cd "$data"
VG_SNAPSHOT_WORKER="$worker" "$PM_PHP" "$PM_PHAR" --no-wizard --disable-ansi --no-log-file --data="$data" --plugins="$data/plugins" --auto-report.enabled=0 --auto-updater.enabled=0 --anonymous-statistics.enabled=0
