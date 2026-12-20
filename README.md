# Loopix Client — Admin Panel & License Server

Self-contained PHP admin panel and license/update backend for Loopix Client.
No Composer, no framework, no external assets, no build step.

- **Requirements:** PHP 7.4+ (tested on 8.3) with `pdo_sqlite`, `sqlite3`, `openssl`
- **Storage:** SQLite (created automatically on first request)
- **Runtime delivery:** AES-256-GCM sealed vault (`storage/vault/*.lpv`), never plaintext

## Features

- **Dashboard** — key stats, 14-day auth chart, maintenance/announcement status, quick actions
- **License Keys** — generate `LOOP-XXXX-XXXX-XXXX-XXXX` keys, plans, expiry, search/filter,
  ban/unban, HWID/IP unbind, extend, notes, CSV export
- **Online Updates** — publish loader version + supported Free Fire Max versions, upload and
  seal runtime artifacts into the encrypted vault, release history
- **Maintenance** — independent kill switches for loader/login and the in-game cheat menu
- **Social Links** — up to 12 links (icon, label, handle, URL, enabled, reorder)
- **Announcements** — global notice with style, expiry and live preview
- **Login Attempts** / **Activity Log** — auth attempts and admin audit trail
- **Backups & Health** — SQLite snapshots, integrity check, disk/PHP/TLS status
- **Settings** — strict IP binding, rate limit, change admin password, API reference
- **UI** — light theme by default with persistent dark toggle, responsive sidebar, works
  without JavaScript
- **Hardening** — bcrypt admin password, CSRF tokens, HttpOnly/SameSite session cookie,
  login throttling, `no-store` API responses

## Repository layout

```
.
├─ deploy/
│  ├─ vps-setup.sh        one-command VPS installer (nginx + PHP-FPM + hardened TLS)
│  └─ seal_cli.php        CLI sealer for runtime artifacts into the encrypted vault
└─ public/                <- web root contents (upload everything inside this folder)
   ├─ admin/              admin panel (index.php, views/, assets/)
   ├─ api/                auth.php, config.php, manifest.php, runtime.php
   ├─ lib/                core.php, vault.php (denied from the web)
   ├─ storage/            SQLite DB, backups, vault/ (denied from the web; writable by PHP)
   ├─ brand/logo.png
   ├─ index.php           landing / health page
   ├─ loopix.ffversions   default supported Free Fire Max versions
   └─ .htaccess
```

## One-command VPS setup

Fresh Ubuntu / Debian / Rocky / Alma / Fedora VPS, run as root (or via `sudo`):

```bash
git clone https://github.com/NgotraOfficial/adminclient.git && cd adminclient && sudo bash deploy/vps-setup.sh --domain loopixclient.site --email you@example.com
```

Point your domain's **A record** at the server before running (needed for the Let's Encrypt
certificate).

What the installer does:

1. Installs `nginx`, `php-fpm`, `php-cli`, `php-sqlite3`, `sqlite3`, `curl`, `ca-certificates`
2. Copies `public/` to `/var/www/loopix` (never copies existing DB, backups or vault)
3. Seals any runtime artifacts found in `runtime/` into `storage/vault/*.lpv` and removes
   plaintext copies (if `runtime/` is absent, upload artifacts in **Online Updates** instead)
4. Raises PHP upload limits (`40M` / `44M`) and hardens PHP sessions
5. Creates the SQLite database and generates a 16-char admin password, printed at the end and
   saved to `/root/loopix-admin-password.txt`
6. Writes a hardened nginx site: denies `storage/`, `lib/`, `admin/views/`, dotfiles,
   `*.sqlite|db|log|lpv|key|md|ini`, and the plaintext runtime paths
7. Installs a daily backup cron (`/etc/cron.d/loopix-backup`, 03:15, keeps 14 snapshots)
8. Requests a Let's Encrypt certificate with `certbot certonly --webroot` and switches nginx to
   hardened HTTPS: TLS 1.2/1.3 only, AEAD ciphers, HSTS preload, OCSP stapling, security
   headers, HTTP → HTTPS 301, renewal reload hook
9. Opens the firewall (ufw / firewalld when active) and health-checks `/api/config.php`

Re-running is safe and idempotent: existing database, keys and admin password are kept.

Options:

| Flag | Meaning |
|---|---|
| `--domain DOMAIN` | Domain served by nginx (default `loopixclient.site`) |
| `--email EMAIL` | Enable Let's Encrypt HTTPS (certbot webroot) |
| `--www` | Include `www.DOMAIN` in the certificate |
| `--admin-password PASS` | Set/reset the admin password (min 8 chars) |
| `--webroot DIR` | nginx docroot (default `/var/www/loopix`) |
| `--root DIR` | Repo checkout containing `public/` (auto-detected) |
| `--no-tls` | Skip certbot / HTTPS |
| `--no-firewall` | Do not touch ufw / firewalld |
| `-h`, `--help` | Show help |

After install, open `https://<domain>/admin/` and log in with the printed password.
Without `--email`, the site runs over HTTP and can be switched to hardened HTTPS later by
re-running the script with `--email`.

## Manual / shared-hosting deploy

1. Upload the **contents** of `public/` to your web root (`public_html/`).
2. Make `storage/` writable by PHP (`chmod 750 storage`); the database and vault are created
   automatically on first use.
3. Apache: the bundled `.htaccess` files deny `storage/`, `lib/`, `admin/views/`, `*.lpv`,
   plaintext runtime paths and database/log files. nginx: use the deny rules from
   `deploy/vps-setup.sh`.
4. Open `https://<domain>/admin/` and create the admin password on first run
   (no default password).

## Publishing runtime artifacts

Runtime files (`loopixClient.sh`, `netd_helper`, `msm_dma.ko`) are only stored sealed in
`storage/vault/<name>.lpv` and delivered through `/api/runtime.php`.

-**Admin panel:** **Online Updates** → publish a version and upload the files; uploads are
validated then sealed server-side, and release snapshots record `encrypted: true`.
- **CLI** (`deploy/seal_cli.php`):

```bash
php deploy/seal_cli.php seal <webroot> loopixClient.sh runtime/script/loopixClient.sh
php deploy/seal_cli.php seal <webroot> netd_helper runtime/dist/netd_helper
php deploy/seal_cli.php seal <webroot> msm_dma.ko runtime/dist/msm_dma.ko
php deploy/seal_cli.php migrate <webroot>   # seal + remove legacy plaintext files
php deploy/seal_cli.php list <webroot>      # sealed size + sha256
```

## API

| Endpoint | Auth | Purpose |
|---|---|---|
| `GET /api/config.php` | public | Remote config: version, supported game versions, maintenance, announcements, socials |
| `POST /api/auth.php` | key + HWID | License login → plan, expiry, 8-hex session token (30 min TTL) |
| `GET /api/manifest.php` | public | Version + sealed vault metadata + required auth per file |
| `GET /api/runtime.php?f=<name>` | session or driver header | Sealed AES-256-GCM blob (`X-Loopix-Envelope: LPX1-AES-256-GCM`) |

- `loopixClient.sh`, `netd_helper`: require `X-Loopix-Key`, `X-Loopix-Hwid`, `X-Loopix-Session`
- `msm_dma.ko`: requires `X-Loopix-Client: loopix-driver/1`
- Errors: `401` invalid/expired session, `403` missing driver header, `404` unknown/unpublished

## Runtime vault

- Envelope: `"LPX1"` (4) | nonce (12, random per seal) | ciphertext | GCM tag (16), AES-256-GCM
- Key is shared with the loader/driver APKs (`CryptoBox.java`); rotate in `lib/vault.php` and
  both APKs, then re-seal and re-upload.
- Metadata (`sealed_size`, sealed `sha256`, `updated_at`) is stored in the `settings` table.
- Legacy plaintext files left in the web root are sealed and unlinked automatically on admin
  load, manifest and runtime requests.
