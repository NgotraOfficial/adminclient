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
- **Online Updates** — release manager (add, edit, pause/resume, delete, make live; pausing or
  deleting the live release promotes the newest active release, or pauses updates offline),
  publish loader version + supported Free Fire Max versions, upload and seal runtime artifacts
  (`lpxctl`, `netd_helper`, `msm_dma.ko`, legacy `loopixClient.sh`) into the encrypted vault,
  sealed-file list with sizes/hashes, release snapshots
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
├─ setup.sh               curl|bash bootstrap: clones repo -> runs deploy/vps-setup.sh
├─ deploy/
│  ├─ vps-setup.sh        one-command VPS installer (server + TLS + Cloudflare automation)
│  └─ seal_cli.php        CLI sealer for runtime artifacts into the encrypted vault
└─ public/                <- web root contents (upload everything inside this folder)
   ├─ admin/              admin panel (index.php, views/, assets/)
   ├─ api/                auth.php, config.php, manifest.php, runtime.php
   ├─ lib/                core.php, vault.php (denied from the web)
   ├─ storage/            SQLite DB, backups, vault/ (denied from the web; writable by PHP)
   ├─ brand/logo.png
   ├─ index.php           promo landing page (intro, cheats, team, socials — no runtime/status data)
   ├─ loopix.ffversions   default supported Free Fire Max versions
   └─ .htaccess
```

## Full-auto VPS setup (server + HTTPS + Cloudflare)

Fresh Ubuntu / Debian / Rocky / Alma / Fedora VPS. One command does everything:

```bash
curl -fsSL https://raw.githubusercontent.com/NgotraOfficial/adminclient/main/setup.sh \
  | sudo bash -s -- --domain loopixclient.site --email you@example.com \
        --cf-token <cloudflare-api-token>
```

### Cloudflare API token

1. Cloudflare dashboard → **My Profile → API Tokens → Create Token → Custom token**
2. Permissions:
   - **Zone → Zone → Read**
   - **Zone → DNS → Edit**
   - **Zone → Zone Settings → Edit**
   - **Zone → Bot Management → Edit** (optional, disables Bot Fight Mode for the mobile APIs)
3. Zone Resources: **Include → Specific zone → loopixclient.site**
4. Create, copy the token, pass it as `--cf-token`.

What the command does end-to-end:

1. Installs `git`, clones/updates the repo to `/opt/adminclient`
2. Installs `nginx`, `php-fpm`, `php-cli`, `php-sqlite3`, `sqlite3`, `curl`, `ca-certificates`
3. Copies `public/` to `/var/www/loopix` (never copies existing DB, backups or vault)
4. Seals any runtime artifacts found in `runtime/` into `storage/vault/*.lpv` (AES-256-GCM)
   and removes plaintext copies
5. Creates the SQLite database + generates a 16-char admin password (printed and saved to
   `/root/loopix-admin-password.txt`), raises PHP limits and hardens PHP sessions
6. Writes the hardened nginx site, hardened TLS config, daily backup cron and opens the firewall
7. **Cloudflare automation** (with `--cf-token`):
   - detects this server's public IPv4
   - creates/updates the `A` records for the domain (and `www` if it exists or `--www` was given)
     to that IP
   - switches DNS to DNS-only for the Let's Encrypt HTTP-01 challenge, waits for propagation
   - issues the cert with `certbot certonly --webroot`
   - switches the proxy back on, sets **SSL/TLS mode Full (strict)**, **Always Use HTTPS**,
     **Minimum TLS 1.2**, **TLS 1.3 on**, and disables Bot Fight Mode
   - verifies the full public path `https://<domain>/api/config.php` returns `"ok":true`

Re-running is safe and idempotent: existing database, keys, password and certificate are kept;
re-running with `--cf-token` repairs DNS/proxy/SSL settings.

Without a token (manual): point the DNS `A` records at the server, set them to **DNS only**
(grey cloud) for the first run, then re-enable the orange cloud with **Full (strict)** after the
cert is issued.

Options:

| Flag | Meaning |
|---|---|
| `--domain DOMAIN` | Domain served by nginx (default `loopixclient.site`) |
| `--email EMAIL` | Let's Encrypt certificate email (defaults to `admin@DOMAIN` with `--cf-token`) |
| `--cf-token TOKEN` | Cloudflare API token → automatic DNS records + proxy + SSL settings |
| `--cf-zone ID` | Cloudflare zone ID (optional, auto-detected from the domain) |
| `--www` | Include `www.DOMAIN` in DNS/certificate (auto when a www record exists) |
| `--admin-password PASS` | Set/reset the admin password (min 8 chars) |
| `--webroot DIR` | nginx docroot (default `/var/www/loopix`) |
| `--root DIR` | Repo checkout containing `public/` (auto-detected) |
| `--no-tls` | Skip certbot / HTTPS |
| `--no-firewall` | Do not touch ufw / firewalld |
| `-h`, `--help` | Show help |

After install, open `https://<domain>/admin/` and log in with the printed password.
Environment overrides for `setup.sh`: `LOOPIX_DIR` (default `/opt/adminclient`),
`LOOPIX_REPO` (git URL), `CF_API_TOKEN` (alternative to `--cf-token`).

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

Runtime files (`lpxctl`, `netd_helper`, `msm_dma.ko`; legacy `loopixClient.sh`) are only stored
sealed in `storage/vault/<name>.lpv` and delivered through `/api/runtime.php`.

- **Admin panel:** **Online Updates** has a **Release manager** (New release, Make live, Pause /
  Resume, Edit, Delete) plus **Publish new release + upload files**. Uploads are validated then
  sealed server-side, release snapshots record `encrypted: true`. Pausing or deleting the live
  release promotes the newest active release; if none remains, `loopix.version` / `loopix.ffversions`
  are cleared so loader update checks pause until a release is resumed or added live. Deleting
  history never touches `storage/vault/`. Upgrading an older DB adds `status`, `updated_at` and
  `live` columns automatically and marks the newest release matching `loopix.version` as live.

### Admin panel upload guide (current build: loader v2.0.3, driver v1.1.1)

1. Open `https://<domain>/admin/` -> **Online Updates**.
2. Under **Publish new release + upload files**:
   - **Loader version:** `2.0.3`
   - **Supported Free Fire versions:** `2.135.1` (one per line; add more only if tested)
   - **Changelog / release notes:** e.g. `native lpxctl per-session port, hardened daemon, live driver unload`
3. Select these three files (exact local paths):
   - **Fast path:** use **Upload all runtime files at once (multi-select)** and select all three files
     in one dialog (matched by filename: `lpxctl`, `netd_helper`, `msm_dma.ko`).
   - **Or use the individual boxes:**
   - **lpxctl** <- `loopix-online/runtime/dist/lpxctl` (85,384 B, ELF, `sha256 bfbb301eaa450fd0...`)
   - **netd_helper** <- `loopix-online/runtime/dist/netd_helper` (294,912 B, ELF, `sha256 2bd8bbfd5ce97b25...`)
   - **msm_dma.ko** <- `loopix-online/runtime/dist/msm_dma.ko` (40,440 B, ELF relocatable, `sha256 9ed99206b75411aa...`) — rebuilt with NDK clang so it has zero GOT/PIC relocations (the phone's arm64 module loader rejects `R_AARCH64_ADR_GOT_PAGE`/`LD64_GOT_LO12_NC`). If an older `msm_dma.ko` is already sealed, select only this file and click **Publish live release**; version/FF fields stay prefilled.
   - Leave **loopixClient.sh (legacy)** empty (only for old loaders).
4. Click **Publish live release**. The panel validates each ELF, seals it with AES-256-GCM, writes
   `storage/vault/<name>.lpv`, updates `loopix.version` / `loopix.ffversions`, records the
   release snapshot and creates a new live release in the Release manager. The Runtime files
   list should show all three as `LPX1 sealed` and no plaintext "open" links. It displays the
   **sealed** blob sizes (upload size + 32 B LPX1 envelope): `lpxctl` 85,416 B, `netd_helper`
   294,944 B, `msm_dma.ko` 40,472 B.
5. Install/update the matching APKs on the phone: `loopix-loader/dist/loopix-loader.apk` (v2.0.3,
   versionCode 5) and `loopix-driver/dist/loopix-driver.apk` (v1.1.1, versionCode 3, 627,770 B,
   `sha256 6eb278466ee229a8...`). The loader carries a sealed embedded `lpxctl` fallback and the
   driver a sealed embedded `msm_dma.ko` fallback, so both work even before the online files are
   re-published; publishing keeps fresh installs in sync.
6. Re-sealing is automatic on upload. If sealing from CLI instead, use the `deploy/seal_cli.php`
   commands below with the same three files (`lpxctl`, `netd_helper`, `msm_dma.ko`).
- **CLI** (`deploy/seal_cli.php`):

```bash
php deploy/seal_cli.php seal <webroot> lpxctl loopix-online/runtime/dist/lpxctl
php deploy/seal_cli.php seal <webroot> netd_helper loopix-online/runtime/dist/netd_helper
php deploy/seal_cli.php seal <webroot> msm_dma.ko loopix-online/runtime/dist/msm_dma.ko
php deploy/seal_cli.php seal <webroot> loopixClient.sh runtime/script/loopixClient.sh   # legacy
php deploy/seal_cli.php migrate <webroot>   # seal + remove legacy plaintext files
php deploy/seal_cli.php list <webroot>      # sealed size + sha256
```

`lpxctl` is the native loader controller (static ARM64 ELF, built from
`loopix-online/runtime/script/lpxctl.c` with `build_lpxctl.sh`). The current loader ships the
same controller as a sealed in-APK asset (`assets/lpxctl.lpv`) and decrypts it in memory, so it
works even before the hub publishes `lpxctl`; publishing it here enables fresh online updates.
`loopixClient.sh` remains accepted only for older installed loaders.

## API

| Endpoint | Auth | Purpose |
|---|---|---|
| `GET /api/config.php` | public | Remote config: version, supported game versions, maintenance, announcements, socials |
| `POST /api/auth.php` | key + HWID | License login → plan, expiry, 8-hex session token (30 min TTL) |
| `GET /api/manifest.php` | public | Version + sealed vault metadata + required auth per file |
| `GET /api/runtime.php?f=<name>` | session or driver header | Sealed AES-256-GCM blob (`X-Loopix-Envelope: LPX1-AES-256-GCM`) |

- `lpxctl`, `loopixClient.sh`, `netd_helper`: require `X-Loopix-Key`, `X-Loopix-Hwid`, `X-Loopix-Session`
- `msm_dma.ko`: requires `X-Loopix-Client: loopix-driver/1`
- Errors: `401` invalid/expired session, `403` missing driver header, `404` unknown/unpublished

## Runtime vault

- Envelope: `"LPX1"` (4) | nonce (12, random per seal) | ciphertext | GCM tag (16), AES-256-GCM
- Key is shared with the loader/driver APKs (`CryptoBox.java`); rotate in `lib/vault.php` and
  both APKs, then re-seal and re-upload.
- `vault_files()` allow-list: `lpxctl`, `loopixClient.sh` (legacy), `netd_helper`, `msm_dma.ko`.
  Plaintext copies of any of these are skipped while copying `public/`, denied with 404 by nginx
  and ignored by git.
- Metadata (`sealed_size`, sealed `sha256`, `updated_at`) is stored in the `settings` table.
- Legacy plaintext files left in the web root are sealed and unlinked automatically on admin
  load, manifest and runtime requests.
