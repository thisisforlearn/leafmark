#!/data/data/com.termux/files/usr/bin/bash
set -euo pipefail

# Leafmark Termux bootstrap installer
# Author: Vaibhav (https://github.com/thisisforlearn)
# License: GPL-3.0

REPO_URL="${LEAFMARK_REPO:-https://github.com/thisisforlearn/Leafmark.git}"
BRANCH="${LEAFMARK_BRANCH:-main}"
INSTALL_DIR="${LEAFMARK_DIR:-$HOME/leafmark}"
PORT="${LEAFMARK_PORT:-8080}"

printf '\n\033[1;38;5;214mLeafmark\033[0m — Termux installer\n'
printf 'This script will install dependencies, clone/update Leafmark, initialize data dirs, and start the server.\n\n'

if [ "$(uname -o 2>/dev/null || true)" != "Android" ]; then
  printf 'Warning: this installer is optimized for Termux on Android. Continuing anyway.\n'
fi

printf 'Install dir: %s\n' "$INSTALL_DIR"
printf 'Port: %s\n' "$PORT"
printf 'Repo: %s (%s)\n\n' "$REPO_URL" "$BRANCH"
read -r -p "Continue? [y/N] " ans
case "$ans" in y|Y|yes|YES) ;; *) echo "Aborted."; exit 1 ;; esac

echo "==> Updating packages (pkg)..."
pkg update -y >/dev/null || true
echo "==> Installing dependencies..."
pkg install -y php php-sqlite git curl openssl-tool >/dev/null

if ! command -v php >/dev/null 2>&1; then echo "PHP not found after install."; exit 1; fi

if [ -d "$INSTALL_DIR/.git" ]; then
  echo "==> Existing install found, pulling updates..."
  git -C "$INSTALL_DIR" fetch --all --prune
  git -C "$INSTALL_DIR" checkout "$BRANCH"
  git -C "$INSTALL_DIR" pull --ff-only origin "$BRANCH" || true
else
  echo "==> Cloning Leafmark..."
  git clone --depth 1 --branch "$BRANCH" "$REPO_URL" "$INSTALL_DIR"
fi

cd "$INSTALL_DIR"
mkdir -p data/uploads data/covers data/cache data/sessions database
chmod -R 775 data database || true

if [ ! -f config.php ]; then
  echo "==> config.php missing; creating default config.php"
  cat > config.php <<'PHP'
<?php
declare(strict_types=1);
return [
    'app_name' => 'Leafmark',
    'base_url' => '',
    'db_path' => __DIR__ . '/data/leafmark.sqlite',
    'upload_dir' => __DIR__ . '/data/uploads',
    'cover_dir' => __DIR__ . '/data/covers',
    'cache_dir' => __DIR__ . '/data/cache',
    'session_dir' => __DIR__ . '/data/sessions',
    'max_upload_mb' => 100,
    'allowed_formats' => ['pdf','epub','txt','html','htm','cbz'],
    'items_per_page' => 24,
    'trusted_proxies' => [],
    'app_env' => 'production',
];
PHP
fi

echo "==> Initializing database..."
php -r "require 'src/bootstrap.php'; echo 'DB OK\n';"

echo ""
echo "Leafmark is ready."
echo "Start server:"
echo "  cd \"$INSTALL_DIR\" && php -S 0.0.0.0:$PORT -t public server.php"
echo ""
echo "Then open: http://127.0.0.1:$PORT"
echo "Admin login: vaibhav / thisisforbooks1234db (change it after first login)"
echo ""
read -r -p "Start Leafmark now on port $PORT? [Y/n] " start_ans
case "$start_ans" in n|N|no|NO) echo "Skipped start."; exit 0 ;; esac
echo "==> Starting Leafmark at http://0.0.0.0:$PORT (Ctrl+C to stop)"
exec php -S 0.0.0.0:"$PORT" -t public server.php
