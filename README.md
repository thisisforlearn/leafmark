# Leafmark

Leafmark is a self-hosted, PHP + SQLite book library built for Android/Termux first. It lets you upload, organize, search, read, and download books from a clean modern dark web UI, with rich reading gamification (points, levels, streaks, badges, leaderboard, challenges).

> **Author:** Vaibhav (legal name)  
> **GitHub:** https://github.com/thisisforlearn  
> **Hugging Face:** https://huggingface.co/neko-i-am-a-cat  
> **GitLab:** https://gitlab.com/neko-meow

## Highlights

- **Self-hosted on Android/Termux**: optimized for low-power devices (phones, Raspberry Pi, small VPS).
- **Single copy-paste install**: interactive, safe bootstrap script for Termux.
- **Library-first experience**: upload, browse, search, download, and manage books.
- **In-browser reader**: PDF, EPUB, TXT, HTML/HTM, CBZ (download available for all supported formats).
- **Rich gamification**: points, levels, streaks, badges, leaderboard, challenges, reading progress.
- **Accounts & admin**: registration, login, admin panel, role management, password change.
- **Safe defaults**: SQLite, CSRF protection, password hashing, prepared statements, file type/size validation.
- **Progress bars**: upload progress and reading progress tracking.

## Default admin account

Created automatically on first run:

- **Username:** `vaibhav`
- **Password:** `thisisforbooks1234db`

**Change the password immediately after first login** from Profile → Change password. You can also promote/demote users from the Admin panel.

## Single copy-paste install (Termux)

Run this in Termux:

```bash
curl -fsSL https://raw.githubusercontent.com/thisisforlearn/leafmark/main/scripts/install-termux.sh | bash
```

What it does (interactive/safe):
1. Checks environment and asks before continuing.
2. Installs dependencies via `pkg`: `php`, `php-sqlite`, `git`, `curl`, `openssl-tool`.
3. Clones/updates Leafmark.
4. Creates required data directories.
5. Initializes SQLite database.
6. Offers to start the server.

After install/start:

```bash
cd ~/leafmark
php -S 0.0.0.0:8080 -t public server.php
```

Open: `http://127.0.0.1:8080` (on the same device) or `http://<phone-ip>:8080` on your LAN.

## Manual Termux setup

```bash
pkg update -y
pkg install -y php php-sqlite git curl openssl-tool
git clone https://github.com/thisisforlearn/leafmark.git leafmark
cd leafmark
mkdir -p data/uploads data/covers data/cache data/sessions
php -r "require 'src/bootstrap.php'; echo \"DB OK\n\";"
php -S 0.0.0.0:8080 -t public server.php
```

## Exposing Leafmark to the internet (tunneling)

Leafmark is optimized for **Termux + Cloudflare Tunnel** on Android, but it works with other tunneling/reverse-proxy options too. For the average person, **Cloudflare Tunnel** is the easiest recommended option; community/FOSS options are great if you prefer self-hosting/control.

### Top 10 options (5 FOSS, 2 community-hosted, 3 wildcard)

| # | Option | Type | Notes |
|---|--------|------|-------|
| 1 | **Cloudflare Tunnel** (`cloudflared`) | Wildcard (free tier, proprietary service) | **Best for most people**. Stable, easy, HTTPS, works well on Termux. Quick tunnel: `cloudflared tunnel --url http://localhost:8080`. |
| 2 | **Tailscale** | Wildcard (FOSS client, hosted control plane; self-hostable Headscale) | Great private access/VPN-style mesh. Excellent if you don't want public exposure. |
| 3 | **frp (Fast Reverse Proxy)** | FOSS | Self-hosted, powerful, good for VPS. Requires your own server. |
| 4 | **bore** | FOSS | Simple TCP tunnel, lightweight. Needs a bore server (self-host or community). |
| 5 | **rathole** | FOSS | High-performance Rust tunnel, good for unstable networks. Self-host server. |
| 6 | **Ngrok** | Wildcard (proprietary service) | Popular, easy, but limits on free tier. |
| 7 | **zrok** | FOSS | Open-source sharing platform built on OpenZiti; can self-host. |
| 8 | **PageKite** | FOSS | Older but reliable; can self-host or use service. |
| 9 | **localhost.run** | Community-hosted | Simple SSH-based tunnel; quick for testing. |
| 10 | **Serveo** | Community-hosted | SSH-based tunnel; convenient but availability varies. |

> Recommendation: use **Cloudflare Tunnel** for public sharing, or **Tailscale** for private access. Leafmark works behind any reverse proxy that forwards HTTP to `php -S`/your PHP server.

### Cloudflare Quick Tunnel (Termux)

```bash
pkg install -y cloudflared
cloudflared tunnel --url http://localhost:8080
```

This prints a temporary `trycloudflare.com` URL. For production/stable hostname, create a named Cloudflare Tunnel in your Cloudflare account.

## Running on Linux / VPS / Raspberry Pi

Leafmark is Termux-optimized but runs on any PHP 8.1+ environment with SQLite:

```bash
git clone https://github.com/thisisforlearn/leafmark.git
cd Leafmark
php -r "require 'src/bootstrap.php'; echo \"DB OK\n\";"
php -S 0.0.0.0:8080 -t public server.php
```

For production, use Nginx/Apache + PHP-FPM. Point document root to `public/`.

## Supported formats

| Format | In-browser reading | Download |
|--------|--------------------|----------|
| PDF | Yes (PDF.js) | Yes |
| EPUB | Yes (epub.js) | Yes |
| TXT | Yes (native) | Yes |
| HTML/HTM | Yes (sandboxed iframe) | Yes |
| CBZ | Yes (JSZip image viewer) | Yes |

## Gamification

Rich gamification includes:
- **Points & levels** for reading, uploading, finishing books, notes.
- **Badges** for milestones (first steps, streaks, uploads, finished books, night owl, etc.).
- **Streaks** based on reading sessions.
- **Leaderboard** for readers.
- **Challenges** (weekly/distinct books/minutes).
- **Reading progress** saved automatically with a progress bar.

## Security notes

- Change the default admin password immediately.
- Passwords are hashed with `password_hash`.
- CSRF tokens protect state-changing forms/API.
- Prepared statements are used for database queries.
- Uploads are validated by extension, MIME, and size limit.
- HTML books are rendered in a sandboxed iframe.
- Do **not** commit API keys, `.env`, or database files.

## Project structure

```text
Leafmark/
  public/            # web root (index.php, assets)
  src/               # PHP app code (controllers, services, views)
  database/          # schema.sql
  data/              # sqlite/uploads/covers/cache (gitignored contents)
  scripts/           # Termux install/start scripts
  tests/             # smoke tests
  README.md
  LICENSE
```

## Testing / smoke checks

Run from project root:

```bash
php -l public/index.php
find src -name '*.php' -print0 | xargs -0 -n1 php -l   # Linux/macOS
php tests/smoke.php
```

On Windows PowerShell:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
php tests/smoke.php
```

## The official places where the code is available

1. GitHub: https://github.com/thisisforlearn/leafmark
2. GitLab: https://gitlab.com/neko-meow/leafmark  
   [note the most updated one will be GitHub]
3. Email request at the following email (sorted by priority)
   - a. nekomeowpurr@proton.me
   - b. nekosite@proton.me (backup)

## Commit rules

"the code can be committed by using the official project link that are in this readme:

through:

1. GitHub.com

2. by e-mail

priority (are given)

a. nekomeowpurr@proton.me

b. nekosite@proton.me (backup)

 and if u want to give some suggestion for the project then u can email by suggestion"

## License

GNU GENERAL PUBLIC LICENSE  
Version 3, 29 June 2007

Copyright © 2026 Vaibhav (Leafmark)

This project is licensed under GPL-3.0. See [LICENSE](./LICENSE) and https://www.gnu.org/licenses/gpl-3.0.en.html.
