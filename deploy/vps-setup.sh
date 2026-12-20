#!/usr/bin/env bash
# =============================================================================
# Loopix Client — one-command VPS setup for the license + update server.
#
# One command on a fresh Ubuntu / Debian VPS (run from the repo checkout):
#   sudo bash deploy/vps-setup.sh --domain loopixclient.site --email you@example.com
#
# What it does:
#   - installs nginx + PHP-FPM + PDO SQLite + sqlite3
#   - copies public/ to the web root (never copies storage/loopix.sqlite)
#   - seals runtime files (loopixClient.sh, netd_helper, msm_dma.ko) with
#     AES-256-GCM into storage/vault/*.lpv and removes any plaintext copy
#   - writes a hardened nginx site (denies storage/, lib/, admin/views/, *.lpv,
#     plaintext runtime paths, dotfiles, databases, logs, backups)
#   - creates the SQLite database, sets the admin password (generated + printed
#     if --admin-password is not supplied)
#   - raises PHP upload limits so the admin panel can publish 30+ MB binaries
#     and hardens PHP sessions (strict mode, HttpOnly, SameSite=Lax)
#   - installs a daily SQLite backup script + cron entry (keeps 14 snapshots)
#   - optionally requests a Let's Encrypt certificate (certbot webroot) and
#     switches nginx to hardened HTTPS: TLS 1.2/1.3 only, modern AEAD ciphers,
#     HSTS, OCSP stapling, security headers, HTTP -> HTTPS 301 redirect
#   - opens the firewall when ufw / firewalld is active
#
# Usage:
#   sudo bash vps-setup.sh [options]
#
# Options:
#   --domain DOMAIN          Domain served by nginx      (default: loopixclient.site)
#   --email EMAIL            Enable Let's Encrypt HTTPS (certbot webroot)
#   --www                    Include www.DOMAIN in the certificate as well
#   --admin-password PASS    Set/reset the admin password (min 8 chars);
#                            omit to generate one on first install
#   --root DIR               Path to the repo checkout containing public/
#                            (default: auto-detected from this script's path)
#   --webroot DIR            nginx docroot (default: /var/www/loopix)
#   --no-tls                 Skip certbot/HTTPS even if --email is given
#   --no-firewall            Do not touch ufw / firewalld
#   -h, --help               Show this help
#
# Re-running is safe and idempotent: existing database, keys and admin password
# are kept (unless --admin-password is passed explicitly).
# =============================================================================
set -euo pipefail

log()  { printf '[loopix] %s\n' "$*"; }
warn() { printf '[loopix] WARN: %s\n' "$*" >&2; }
die()  { printf '[loopix] ERROR: %s\n' "$*" >&2; exit 1; }

trap 'printf "[loopix] ERROR: setup failed on line %s\n" "$LINENO" >&2' ERR

usage() {
    sed -n '2,43p' "$0" | sed -E 's/^# ?//'
    exit 0
}

# ----------------------------------------------------------------------------- defaults
DOMAIN="loopixclient.site"
EMAIL=""
ADMIN_PW=""
ADMIN_PW_SET=0
INCLUDE_WWW=0
ROOT_SRC=""
WEBROOT="/var/www/loopix"
DO_TLS=1
DO_FIREWALL=1

while [ $# -gt 0 ]; do
    case "$1" in
        --domain) DOMAIN="${2:?--domain needs a value}"; shift 2 ;;
        --domain=*) DOMAIN="${1#*=}"; shift ;;
        --email) EMAIL="${2:?--email needs a value}"; shift 2 ;;
        --email=*) EMAIL="${1#*=}"; shift ;;
        --www) INCLUDE_WWW=1; shift ;;
        --admin-password) ADMIN_PW="${2:?--admin-password needs a value}"; ADMIN_PW_SET=1; shift 2 ;;
        --admin-password=*) ADMIN_PW="${1#*=}"; ADMIN_PW_SET=1; shift ;;
        --root) ROOT_SRC="${2:?--root needs a value}"; shift 2 ;;
        --root=*) ROOT_SRC="${1#*=}"; shift ;;
        --webroot) WEBROOT="${2:?--webroot needs a value}"; shift 2 ;;
        --webroot=*) WEBROOT="${1#*=}"; shift ;;
        --no-tls) DO_TLS=0; shift ;;
        --no-firewall) DO_FIREWALL=0; shift ;;
        -h|--help) usage ;;
        *) die "Unknown option: $1 (use --help)" ;;
    esac
done

# ----------------------------------------------------------------------------- sanity checks
if [ "${EUID:-$(id -u)}" -ne 0 ]; then
    if command -v sudo >/dev/null 2>&1 && [ -f "$0" ]; then
        log "Root required — re-running with sudo..."
        exec sudo -E bash "$0" "$@"
    fi
    die "Run this script as root (sudo)."
fi

[ -f /etc/os-release ] && . /etc/os-release || true

if command -v apt-get >/dev/null 2>&1; then
    FAMILY="deb"
elif command -v dnf >/dev/null 2>&1; then
    FAMILY="rpm"
else
    die "Unsupported OS: need apt-get (Ubuntu/Debian) or dnf (Rocky/Alma/Fedora)."
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
if [ -z "$ROOT_SRC" ]; then
    for cand in "$SCRIPT_DIR/.." "$SCRIPT_DIR/../.."; do
        [ -d "$cand" ] || continue
        cand="$(cd "$cand" && pwd)"
        if [ -f "$cand/public/lib/core.php" ] || [ -f "$cand/server/public/lib/core.php" ]; then
            ROOT_SRC="$cand"
            break
        fi
    done
fi
[ -n "$ROOT_SRC" ] || ROOT_SRC="$(cd "$SCRIPT_DIR/.." && pwd)"
ROOT_SRC="$(cd "$ROOT_SRC" && pwd)" || die "--root path not found"
if [ -f "$ROOT_SRC/public/lib/core.php" ]; then
    SRC_PUBLIC="$ROOT_SRC/public"
else
    SRC_PUBLIC="$ROOT_SRC/server/public"
fi
SRC_RUNTIME=""
for cand in "$ROOT_SRC/runtime" "$ROOT_SRC/loopix-online/runtime"; do
    if [ -d "$cand" ]; then SRC_RUNTIME="$cand"; break; fi
done
SEAL_CLI="$SCRIPT_DIR/seal_cli.php"
[ -f "$SRC_PUBLIC/lib/core.php" ] || die "Cannot find $SRC_PUBLIC/lib/core.php — run from the repository checkout or pass --root."
[ -f "$SRC_PUBLIC/lib/vault.php" ] || die "Cannot find $SRC_PUBLIC/lib/vault.php — update the repository checkout."
[ -f "$SEAL_CLI" ] || die "Cannot find $SEAL_CLI — update the repository checkout."

DOMAIN="$(printf '%s' "$DOMAIN" | tr '[:upper:]' '[:lower:]')"
printf '%s' "$DOMAIN" | grep -Eq '^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$' \
    || die "Invalid --domain '$DOMAIN'"
if [ -n "$EMAIL" ]; then
    printf '%s' "$EMAIL" | grep -Eq '^[^[:space:];&|]+@[^[:space:];&|]+$' || die "Invalid --email '$EMAIL'"
fi
case "$WEBROOT" in
    /*) ;;
    *) die "--webroot must be an absolute path" ;;
esac
printf '%s' "$WEBROOT" | grep -q '[[:space:]]' && die "--webroot must not contain spaces"
if [ "$ADMIN_PW_SET" -eq 1 ] && [ "${#ADMIN_PW}" -lt 8 ]; then
    die "--admin-password must be at least 8 characters"
fi

if [[ "$DOMAIN" == www.* ]]; then
    DOMAIN_ALT="${DOMAIN#www.}"
else
    DOMAIN_ALT="www.$DOMAIN"
fi

log "OS: ${PRETTY_NAME:-unknown} (${FAMILY}) | domain: $DOMAIN | webroot: $WEBROOT"

# ----------------------------------------------------------------------------- packages
log "Installing nginx, PHP-FPM and SQLite..."
if [ "$FAMILY" = "deb" ]; then
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -y
    apt-get install -y --no-install-recommends \
        nginx php-fpm php-cli php-sqlite3 sqlite3 curl ca-certificates
else
    dnf install -y nginx php-fpm php-cli php-pdo php-sqlite3 sqlite curl ca-certificates \
        || dnf install -y nginx php-fpm php-cli php-pdo sqlite curl ca-certificates
fi

command -v php >/dev/null 2>&1 || die "php CLI not found after install"
php -m | grep -qi '^pdo_sqlite$' || die "PHP CLI is missing pdo_sqlite. Install php-sqlite3 (Debian/Ubuntu) or the PHP SQLite driver, then re-run."
php -m | grep -qi '^openssl$' || die "PHP CLI is missing openssl (needed for AES-256-GCM vault sealing). Install php-openssl / php-cli, then re-run."
command -v nginx >/dev/null 2>&1 || die "nginx not found after install"

# ----------------------------------------------------------------------------- PHP-FPM detection
PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
if [ "$FAMILY" = "deb" ]; then
    FPM_SERVICE="php${PHP_VER}-fpm"
    POOL_CONF="/etc/php/${PHP_VER}/fpm/pool.d/www.conf"
    INI_DIR="/etc/php/${PHP_VER}/fpm/conf.d"
else
    FPM_UNIT="$(systemctl list-unit-files --type=service --no-legend 2>/dev/null | awk '{print $1}' | grep -E '^php-fpm' | head -1 || true)"
    FPM_SERVICE="${FPM_UNIT:-php-fpm}"
    FPM_SERVICE="${FPM_SERVICE%.service}"
    POOL_CONF="/etc/php-fpm.d/www.conf"
    INI_DIR="/etc/php.d"
fi

log "PHP $PHP_VER | FPM service: $FPM_SERVICE"
systemctl enable --now "$FPM_SERVICE"

FPM_LISTEN=""
if [ -f "$POOL_CONF" ]; then
    FPM_LISTEN="$(grep -E '^[[:space:]]*listen[[:space:]]*=' "$POOL_CONF" | head -1 | sed -E 's/^[^=]*=[[:space:]]*//; s/[[:space:]]*$//' || true)"
    FPM_USER="$(grep -E '^[[:space:]]*user[[:space:]]*=' "$POOL_CONF" | head -1 | sed -E 's/^[^=]*=[[:space:]]*//; s/[[:space:]]*$//' || true)"
    FPM_GROUP="$(grep -E '^[[:space:]]*group[[:space:]]*=' "$POOL_CONF" | head -1 | sed -E 's/^[^=]*=[[:space:]]*//; s/[[:space:]]*$//' || true)"
else
    FPM_USER=""
    FPM_GROUP=""
fi
if [ -z "$FPM_LISTEN" ]; then
    if [ "$FAMILY" = "deb" ]; then FPM_LISTEN="/run/php/php${PHP_VER}-fpm.sock"; else FPM_LISTEN="/run/php-fpm/www.sock"; fi
fi
case "$FPM_LISTEN" in
    /*) FPM_PASS="unix:$FPM_LISTEN" ;;
    *)  FPM_PASS="$FPM_LISTEN" ;;
esac
if [ -z "${FPM_USER:-}" ]; then
    if id www-data >/dev/null 2>&1; then FPM_USER="www-data"
    elif id apache >/dev/null 2>&1; then FPM_USER="apache"
    elif id nginx >/dev/null 2>&1; then FPM_USER="nginx"
    else FPM_USER="www-data"
    fi
fi
if [ -z "${FPM_GROUP:-}" ]; then
    FPM_GROUP="$(id -gn "$FPM_USER" 2>/dev/null || printf '%s' "$FPM_USER")"
fi
log "PHP-FPM user: $FPM_USER:$FPM_GROUP | fastcgi_pass: $FPM_PASS"

# ----------------------------------------------------------------------------- copy files
log "Deploying files to $WEBROOT"
install -d -m 0755 "$WEBROOT"

# Copy the public web root but never overwrite the production storage/ (DB, backups, vault).
shopt -s dotglob nullglob
for item in "$SRC_PUBLIC"/*; do
    name="$(basename "$item")"
    [ "$name" = "storage" ] && continue
    case "$name" in
        loopixClient.sh|netd_helper|msm_dma.ko) continue ;; # never copy plaintext runtime files
    esac
    cp -a "$item" "$WEBROOT/"
done
shopt -u dotglob nullglob

install -d -m 0750 "$WEBROOT/storage" "$WEBROOT/storage/backups"
if [ -f "$SRC_PUBLIC/storage/.htaccess" ]; then
    cp -a "$SRC_PUBLIC/storage/.htaccess" "$WEBROOT/storage/.htaccess"
elif [ ! -f "$WEBROOT/storage/.htaccess" ]; then
    printf 'Require all denied\n' > "$WEBROOT/storage/.htaccess"
fi

# Seed loopix.version from the loader build if nothing is published yet.
if [ ! -s "$WEBROOT/loopix.version" ]; then
    DEF_VER="1.0.0"
    for GRADLE_FILE in "$ROOT_SRC/loopix-loader/app/build.gradle" "$ROOT_SRC/../loopix-loader/app/build.gradle"; do
        if [ -f "$GRADLE_FILE" ]; then
            GVER="$(grep -Eo 'versionName[[:space:]]+"[^"]+"' "$GRADLE_FILE" | head -1 | sed -E 's/.*"([^"]+)"/\1/' || true)"
            if [ -n "$GVER" ]; then DEF_VER="$GVER"; break; fi
        fi
    done
    printf '%s\n' "$DEF_VER" > "$WEBROOT/loopix.version"
    log "Seeded loopix.version = $DEF_VER"
fi

# ----------------------------------------------------------------------------- seal runtime (AES-256-GCM)
# Runtime artifacts are NEVER stored or served in plaintext: they are sealed into
# storage/vault/<name>.lpv (LPX1 envelope, AES-256-GCM) and only delivered through
# /api/runtime.php with a license session (or driver client header).
log "Sealing runtime artifacts into the AES-256-GCM vault..."
if [ -f "$SRC_RUNTIME/script/loopixClient.sh" ]; then
    php "$SEAL_CLI" seal "$WEBROOT" loopixClient.sh "$SRC_RUNTIME/script/loopixClient.sh" \
        || die "Failed to seal loopixClient.sh"
else
    warn "runtime/script/loopixClient.sh not found in the checkout (upload it via Admin -> Online Updates)"
fi
if [ -f "$SRC_RUNTIME/dist/netd_helper" ]; then
    php "$SEAL_CLI" seal "$WEBROOT" netd_helper "$SRC_RUNTIME/dist/netd_helper" \
        || die "Failed to seal netd_helper"
else
    warn "runtime/dist/netd_helper not found in the checkout (upload it via Admin -> Online Updates)"
fi
if [ -f "$SRC_RUNTIME/dist/msm_dma.ko" ]; then
    php "$SEAL_CLI" seal "$WEBROOT" msm_dma.ko "$SRC_RUNTIME/dist/msm_dma.ko" \
        || die "Failed to seal msm_dma.ko"
else
    warn "runtime/dist/msm_dma.ko not found in the checkout (upload it via Admin -> Online Updates)"
fi
# Upgrade path: seal + remove any legacy plaintext runtime files left in the web root.
php "$SEAL_CLI" migrate "$WEBROOT" || true
rm -f "$WEBROOT/loopixClient.sh" "$WEBROOT/netd_helper" "$WEBROOT/msm_dma.ko"

# Permissions: storage (DB, backups, vault) owned by PHP-FPM; webroot directory writable
# so the admin panel can publish loopix.version / loopix.ffversions via rename.
chown "$FPM_USER:$FPM_GROUP" "$WEBROOT"
chmod 0755 "$WEBROOT"
chown -R "$FPM_USER:$FPM_GROUP" "$WEBROOT/storage"
find "$WEBROOT/storage" -type d -exec chmod 0750 {} +
find "$WEBROOT/storage" -type f -exec chmod 0640 {} +

# ----------------------------------------------------------------------------- PHP limits + hardening
install -d -m 0755 "$INI_DIR"
cat > "$INI_DIR/99-loopix.ini" <<'INI'
; Loopix Client panel requirements (admin uploads up to 32 MB binaries)
upload_max_filesize = 40M
post_max_size = 44M
memory_limit = 128M
max_execution_time = 60
max_input_time = 60
expose_php = Off
; Hardened sessions for the admin panel
session.use_strict_mode = 1
session.use_only_cookies = 1
session.cookie_httponly = 1
session.cookie_samesite = "Lax"
INI
log "PHP upload limits + session hardening written to $INI_DIR/99-loopix.ini"

# ----------------------------------------------------------------------------- init DB + admin password
run_web() {
    if command -v runuser >/dev/null 2>&1; then
        runuser -u "$FPM_USER" -- "$@"
    elif command -v sudo >/dev/null 2>&1; then
        sudo -u "$FPM_USER" -- "$@"
    else
        su -s /bin/sh "$FPM_USER" -c "$(printf '%q ' "$@")"
    fi
}

gen_password() {
    local pw=""
    if command -v openssl >/dev/null 2>&1; then
        pw="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | cut -c1-16)"
    fi
    if [ "${#pw}" -lt 12 ]; then
        pw="$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 16 || true)"
    fi
    printf '%s' "$pw"
}

PW_NOTE=""
PW_TO_USE="$ADMIN_PW"
if [ "$ADMIN_PW_SET" -eq 0 ]; then
    PW_TO_USE="$(gen_password)"
    [ -n "$PW_TO_USE" ] || die "Could not generate an admin password"
fi

INIT_PHP="$(mktemp)"
trap 'rm -f "$INIT_PHP"' EXIT
cat > "$INIT_PHP" <<'PHP'
<?php
// Loopix Client — initialize DB + admin password from the VPS setup script.
define('LOOPIX', 1);
$root = rtrim((string)getenv('LOOPIX_ROOT'), '/');
require $root . '/lib/core.php';
db();
$pw = (string)getenv('LOOPIX_PW');
$force = getenv('LOOPIX_FORCE_PW') === '1';
$has = setting_get('admin_hash', '') !== '';
if (!$has || $force) {
    setting_set('admin_hash', password_hash($pw, PASSWORD_DEFAULT));
    if (setting_get('installed_at', '') === '') setting_set('installed_at', (string)time());
    audit_log($has ? 'admin_password_reset' : 'admin_setup', 'vps-setup.sh');
    echo $has ? "UPDATED\n" : "CREATED\n";
} else {
    echo "EXISTS\n";
}
PHP
chmod 0644 "$INIT_PHP"

log "Initializing SQLite database + admin credentials..."
set +e
INIT_RESULT="$(run_web env LOOPIX_ROOT="$WEBROOT" LOOPIX_PW="$PW_TO_USE" LOOPIX_FORCE_PW="$ADMIN_PW_SET" php "$INIT_PHP" 2>&1)"
INIT_RC=$?
set -e
if [ "$INIT_RC" -ne 0 ]; then
    printf '%s\n' "$INIT_RESULT" >&2
    die "Database initialization failed (see PHP error above)."
fi
INIT_RESULT="$(printf '%s' "$INIT_RESULT" | tr -d '\r' | tail -n 1)"
case "$INIT_RESULT" in
    CREATED)
        log "Database created, admin password set."
        if [ "$ADMIN_PW_SET" -eq 0 ]; then
            (umask 077; printf '%s\n' "$PW_TO_USE" > /root/loopix-admin-password.txt)
            chmod 0600 /root/loopix-admin-password.txt
            PW_NOTE="$PW_TO_USE"
        fi
        ;;
    UPDATED)
        log "Admin password reset from --admin-password."
        ;;
    EXISTS)
        log "Existing admin password kept."
        ;;
    *)
        printf '%s\n' "$INIT_RESULT" >&2
        die "Unexpected output from database init."
        ;;
esac

# ----------------------------------------------------------------------------- nginx configs
# Shared deny rules: vault/DB/backups/lib/admin views/dotfiles and plaintext runtime paths.
read -r -d '' NGINX_HTTP_TMPL <<'NGINX' || true
# Loopix Client — managed by vps-setup.sh (HTTP only; TLS not enabled yet)
server {
    listen 80;
    listen [::]:80;
    server_name __DOMAIN__ __DOMAIN_ALT__;

    root __WEBROOT__;
    index index.php index.html;
    charset utf-8;
    client_max_body_size 40m;
    autoindex off;
    server_tokens off;

    access_log /var/log/nginx/loopix.access.log;
    error_log /var/log/nginx/loopix.error.log;

    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "DENY" always;
    add_header Referrer-Policy "no-referrer" always;
    add_header Permissions-Policy "geolocation=(), microphone=(), camera=()" always;

    # Let's Encrypt HTTP-01 challenges
    location ^~ /.well-known/ {
        default_type text/plain;
        try_files $uri =404;
    }

    # Plaintext runtime artifacts are never served (sealed in storage/vault, see /api/runtime.php)
    location = /loopixClient.sh { return 404; }
    location = /netd_helper { return 404; }
    location = /msm_dma.ko { return 404; }
    location ~* \.lpv$ { return 404; }

    # Vault, database, backups, PHP library, admin views and dotfiles are never exposed
    location ~ /\.(?!well-known) { deny all; }
    location ~* ^/(?:storage|lib|admin/views)(?:/|$) { deny all; }
    location ~* \.(?:sqlite|sqlite-wal|sqlite-shm|db|log|md|bak|old|swp|ini|key)$ { deny all; }

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTP_PROXY "";
        fastcgi_param HTTPS off;
        fastcgi_pass __FPM_PASS__;
        fastcgi_read_timeout 60s;
    }
}
NGINX

read -r -d '' NGINX_TLS_TMPL <<'NGINX' || true
# Loopix Client — managed by vps-setup.sh (hardened HTTPS + HTTP -> HTTPS redirect)
server {
    listen 80;
    listen [::]:80;
    server_name __DOMAIN__ __DOMAIN_ALT__;

    access_log /var/log/nginx/loopix.access.log;
    error_log /var/log/nginx/loopix.error.log;

    # Let's Encrypt HTTP-01 challenges, everything else goes to HTTPS
    location ^~ /.well-known/ {
        root __WEBROOT__;
        default_type text/plain;
        try_files $uri =404;
    }
    location / {
        return 301 https://$host$request_uri;
    }
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name __DOMAIN__ __DOMAIN_ALT__;

    root __WEBROOT__;
    index index.php index.html;
    charset utf-8;
    client_max_body_size 40m;
    autoindex off;
    server_tokens off;

    access_log /var/log/nginx/loopix.access.log;
    error_log /var/log/nginx/loopix.error.log;

    ssl_certificate __CERT_DIR__/fullchain.pem;
    ssl_certificate_key __CERT_DIR__/privkey.pem;
    ssl_trusted_certificate __CERT_DIR__/chain.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers 'ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384:ECDHE-ECDSA-CHACHA20-POLY1305:ECDHE-RSA-CHACHA20-POLY1305';
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:LOOPIX_SSL:10m;
    ssl_session_timeout 1d;
    ssl_session_tickets off;
    ssl_stapling on;
    ssl_stapling_verify on;
    resolver __RESOLVER__ valid=300s;
    resolver_timeout 5s;

    add_header Strict-Transport-Security "max-age=63072000; includeSubDomains; preload" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "DENY" always;
    add_header Referrer-Policy "no-referrer" always;
    add_header Permissions-Policy "geolocation=(), microphone=(), camera=()" always;

    # Plaintext runtime artifacts are never served (sealed in storage/vault, see /api/runtime.php)
    location = /loopixClient.sh { return 404; }
    location = /netd_helper { return 404; }
    location = /msm_dma.ko { return 404; }
    location ~* \.lpv$ { return 404; }

    # Vault, database, backups, PHP library, admin views and dotfiles are never exposed
    location ~ /\.(?!well-known) { deny all; }
    location ~* ^/(?:storage|lib|admin/views)(?:/|$) { deny all; }
    location ~* \.(?:sqlite|sqlite-wal|sqlite-shm|db|log|md|bak|old|swp|ini|key)$ { deny all; }

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTP_PROXY "";
        fastcgi_param HTTPS on;
        fastcgi_pass __FPM_PASS__;
        fastcgi_read_timeout 60s;
    }
}
NGINX

RESOLVERS="$(awk '/^nameserver[[:space:]]+/ { print $2; }' /etc/resolv.conf 2>/dev/null | grep -E '^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$' | head -3 | tr '\n' ' ' | sed 's/[[:space:]]*$//' || true)"
[ -n "$RESOLVERS" ] || RESOLVERS="1.1.1.1 8.8.8.8"
CERT_DIR="/etc/letsencrypt/live/$DOMAIN"

write_nginx() {
    local tmpl="$1"
    local conf
    conf="${tmpl//__DOMAIN__/$DOMAIN}"
    conf="${conf//__DOMAIN_ALT__/$DOMAIN_ALT}"
    conf="${conf//__WEBROOT__/$WEBROOT}"
    conf="${conf//__FPM_PASS__/$FPM_PASS}"
    conf="${conf//__CERT_DIR__/$CERT_DIR}"
    conf="${conf//__RESOLVER__/$RESOLVERS}"
    if [ "$FAMILY" = "deb" ]; then
        install -d -m 0755 /etc/nginx/sites-available /etc/nginx/sites-enabled
        printf '%s\n' "$conf" > /etc/nginx/sites-available/loopix
        ln -sf /etc/nginx/sites-available/loopix /etc/nginx/sites-enabled/loopix
        rm -f /etc/nginx/sites-enabled/default
        log "nginx site: /etc/nginx/sites-available/loopix"
    else
        install -d -m 0755 /etc/nginx/conf.d
        printf '%s\n' "$conf" > /etc/nginx/conf.d/loopix.conf
        log "nginx site: /etc/nginx/conf.d/loopix.conf"
    fi
    nginx -t || die "nginx configuration test failed"
    systemctl enable --now nginx >/dev/null 2>&1 || true
    systemctl reload nginx || systemctl restart nginx
}

# Start with the HTTP-only site so ACME HTTP-01 challenges can be served.
write_nginx "$NGINX_HTTP_TMPL"

# Restart PHP-FPM to pick up the INI changes.
systemctl restart "$FPM_SERVICE"

# Best-effort SELinux context fixes on RHEL-family systems.
if command -v getenforce >/dev/null 2>&1 && [ "$(getenforce 2>/dev/null || true)" = "Enforcing" ]; then
    setsebool -P httpd_can_network_connect 1 >/dev/null 2>&1 || true
    if command -v chcon >/dev/null 2>&1; then
        chcon -R -t httpd_sys_content_t "$WEBROOT" >/dev/null 2>&1 || true
        chcon -R -t httpd_sys_rw_content_t "$WEBROOT/storage" >/dev/null 2>&1 || true
    fi
fi

# ----------------------------------------------------------------------------- firewall
if [ "$DO_FIREWALL" -eq 1 ]; then
    if command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -q 'Status: active'; then
        ufw allow 'Nginx Full' >/dev/null 2>&1 || { ufw allow 80/tcp >/dev/null 2>&1 || true; ufw allow 443/tcp >/dev/null 2>&1 || true; }
        log "ufw: allowed Nginx Full (80/443)"
    fi
    if command -v firewall-cmd >/dev/null 2>&1 && firewall-cmd --state >/dev/null 2>&1; then
        firewall-cmd --permanent --add-service=http >/dev/null 2>&1 || true
        firewall-cmd --permanent --add-service=https >/dev/null 2>&1 || true
        firewall-cmd --reload >/dev/null 2>&1 || true
        log "firewalld: allowed http/https"
    fi
fi

# ----------------------------------------------------------------------------- daily backup script + cron
BACKUP_SCRIPT="/usr/local/bin/loopix-backup.sh"
read -r -d '' BACKUP_TMPL <<'BACKUP' || true
#!/bin/sh
# Loopix Client — daily SQLite snapshot, keeps the newest 14 files.
set -eu
DB="__WEBROOT__/storage/loopix.sqlite"
DIR="__WEBROOT__/storage/backups"
[ -f "$DB" ] || exit 0
mkdir -p "$DIR"
chown __FPM_USER__:__FPM_GROUP__ "$DIR" 2>/dev/null || true
chmod 0750 "$DIR" 2>/dev/null || true
NAME="loopix-$(date +%Y%m%d-%H%M%S).sqlite"
DEST="$DIR/$NAME"
if command -v sqlite3 >/dev/null 2>&1; then
    sqlite3 "$DB" ".backup '$DEST'"
else
    echo "loopix-backup: sqlite3 not found" >&2
    exit 1
fi
chmod 0640 "$DEST" 2>/dev/null || true
chown __FPM_USER__:__FPM_GROUP__ "$DEST" 2>/dev/null || true
ls -1t "$DIR"/loopix-*.sqlite 2>/dev/null | tail -n +15 | while IFS= read -r old; do
    rm -f "$old"
done
BACKUP
BACKUP_TXT="${BACKUP_TMPL//__WEBROOT__/$WEBROOT}"
BACKUP_TXT="${BACKUP_TXT//__FPM_USER__/$FPM_USER}"
BACKUP_TXT="${BACKUP_TXT//__FPM_GROUP__/$FPM_GROUP}"
printf '%s\n' "$BACKUP_TXT" > "$BACKUP_SCRIPT"
chmod 0755 "$BACKUP_SCRIPT"
cat > /etc/cron.d/loopix-backup <<CRON
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
15 3 * * * root $BACKUP_SCRIPT >/dev/null 2>&1
CRON
chmod 0644 /etc/cron.d/loopix-backup
log "Daily backup: /etc/cron.d/loopix-backup -> $BACKUP_SCRIPT (03:15 server time, keeps 14 copies)"

# ----------------------------------------------------------------------------- optional hardened HTTPS
TLS_ON=0
if [ "$DO_TLS" -eq 1 ]; then
    if [ -f "$CERT_DIR/fullchain.pem" ] && [ -f "$CERT_DIR/privkey.pem" ]; then
        TLS_ON=1
        log "Existing Let's Encrypt certificate found for $DOMAIN"
    elif [ -n "$EMAIL" ]; then
        log "Requesting Let's Encrypt certificate for $DOMAIN (certbot webroot)..."
        if ! command -v certbot >/dev/null 2>&1; then
            if [ "$FAMILY" = "deb" ]; then
                apt-get install -y --no-install-recommends certbot || true
            else
                dnf install -y certbot || true
            fi
        fi
        if command -v certbot >/dev/null 2>&1; then
            CERT_ARGS=(certonly --webroot -w "$WEBROOT" --non-interactive --agree-tos --keep-until-expiring -m "$EMAIL" -d "$DOMAIN")
            if [ "$INCLUDE_WWW" -eq 1 ]; then
                CERT_ARGS+=(-d "$DOMAIN_ALT")
            fi
            if certbot "${CERT_ARGS[@]}"; then
                if [ -f "$CERT_DIR/fullchain.pem" ]; then
                    TLS_ON=1
                    install -d -m 0755 /etc/letsencrypt/renewal-hooks/deploy
                    printf '#!/bin/sh\nsystemctl reload nginx >/dev/null 2>&1 || true\n' > /etc/letsencrypt/renewal-hooks/deploy/loopix-nginx.sh
                    chmod 0755 /etc/letsencrypt/renewal-hooks/deploy/loopix-nginx.sh
                    log "Let's Encrypt certificate issued for $DOMAIN"
                fi
            else
                warn "certbot failed — make sure $DOMAIN points to this server and port 80 is reachable, then re-run with --email"
            fi
        else
            warn "certbot is not available — skipping HTTPS. Install certbot or use your own reverse proxy/TLS."
        fi
    fi
fi

if [ "$TLS_ON" -eq 1 ]; then
    write_nginx "$NGINX_TLS_TMPL"
    log "Hardened HTTPS enabled: TLS 1.2/1.3 only, AEAD ciphers, HSTS, OCSP stapling, HTTP->HTTPS 301"
fi

# ----------------------------------------------------------------------------- health check
HEALTH_OK=0
for _ in 1 2 3 4 5; do
    if [ "$TLS_ON" -eq 1 ]; then
        if curl -fsS -m 8 --resolve "$DOMAIN:443:127.0.0.1" "https://$DOMAIN/api/config.php" 2>/dev/null | grep -q '"ok":true'; then
            HEALTH_OK=1
            break
        fi
    else
        if curl -fsS -m 8 -H "Host: $DOMAIN" http://127.0.0.1/api/config.php 2>/dev/null | grep -q '"ok":true'; then
            HEALTH_OK=1
            break
        fi
    fi
    sleep 1
done

# ----------------------------------------------------------------------------- summary
SCHEME="http"
[ "$TLS_ON" -eq 1 ] && SCHEME="https"
cat <<SUMMARY

================================================================================
 Loopix Client server is deployed
================================================================================
 Admin panel : $SCHEME://$DOMAIN/admin/
 Landing     : $SCHEME://$DOMAIN/
 Remote cfg  : $SCHEME://$DOMAIN/api/config.php
 Manifest    : $SCHEME://$DOMAIN/api/manifest.php
 Runtime     : $SCHEME://$DOMAIN/api/runtime.php?f=<loopixClient.sh|netd_helper|msm_dma.ko>
 Transport   : $([ "$TLS_ON" -eq 1 ] && echo "HTTPS hardened (TLS 1.2/1.3, HSTS, OCSP)" || echo "HTTP only — re-run with --email to enable hardened HTTPS")
 Runtime     : AES-256-GCM sealed vault (storage/vault/*.lpv); never served in plaintext
 Web root    : $WEBROOT
 Database    : $WEBROOT/storage/loopix.sqlite
 Health check: $([ "$HEALTH_OK" -eq 1 ] && echo "OK (local /api/config.php responded)" || echo "FAILED — check: journalctl -u nginx -u $FPM_SERVICE --no-pager -n 50")
 Backup cron : /etc/cron.d/loopix-backup (daily 03:15, keeps 14 snapshots)
SUMMARY
if [ -n "$PW_NOTE" ]; then
cat <<SUMMARY
 Admin password (generated): $PW_NOTE
   (also saved to /root/loopix-admin-password.txt — change it in Settings after login)
SUMMARY
elif [ "$INIT_RESULT" = "UPDATED" ]; then
    cat <<SUMMARY
 Admin password was reset to the value passed with --admin-password.
SUMMARY
else
    cat <<SUMMARY
 Admin password: unchanged (existing password kept).
SUMMARY
fi
cat <<SUMMARY
--------------------------------------------------------------------------------
Next steps
  1. Point an A record for $DOMAIN (and $DOMAIN_ALT) at this server's public IP.
  2. Open $SCHEME://$DOMAIN/admin/ and log in.
  3. Online Updates -> publish version / upload loopixClient.sh, netd_helper,
     msm_dma.ko (uploads are validated and sealed into storage/vault automatically).
  4. Optional hardened HTTPS: sudo bash $0 --domain $DOMAIN --email you@example.com
================================================================================
SUMMARY
