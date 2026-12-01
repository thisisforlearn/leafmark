#!/data/data/com.termux/files/usr/bin/bash
set -euo pipefail
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${LEAFMARK_PORT:-8080}"
cd "$DIR"
mkdir -p data/uploads data/covers data/cache data/sessions
php -r "require 'src/bootstrap.php'; echo \"Leafmark DB ready\n\";"
echo "Starting Leafmark on http://0.0.0.0:${PORT}"
exec php -S 0.0.0.0:"$PORT" -t public server.php
