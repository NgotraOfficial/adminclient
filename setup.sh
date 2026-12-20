#!/usr/bin/env bash
# =============================================================================
# Loopix Client — full-auto installer bootstrap.
#
# One command on a fresh Ubuntu / Debian / Rocky / Alma / Fedora VPS:
#
#   curl -fsSL https://raw.githubusercontent.com/NgotraOfficial/adminclient/main/setup.sh \
#     | sudo bash -s -- --domain loopixclient.site --email you@example.com \
#           --cf-token <cloudflare-api-token>
#
# Clones/updates the repo to /opt/adminclient and runs deploy/vps-setup.sh with
# the same arguments (server stack, vault, admin password, backups, Let's
# Encrypt, Cloudflare DNS + proxy + SSL Full strict, health checks).
#
# Environment overrides:
#   LOOPIX_DIR   install path (default /opt/adminclient)
#   LOOPIX_REPO  git remote (default https://github.com/NgotraOfficial/adminclient.git)
# =============================================================================
set -euo pipefail

REPO_URL="${LOOPIX_REPO:-https://github.com/NgotraOfficial/adminclient.git}"
DEST="${LOOPIX_DIR:-/opt/adminclient}"

log() { printf '[loopix-bootstrap] %s\n' "$*"; }

# Run from an existing checkout: delegate straight to the setup script.
if [ -n "${BASH_SOURCE[0]:-}" ] && [ -f "$(dirname "${BASH_SOURCE[0]}")/deploy/vps-setup.sh" ]; then
    exec bash "$(dirname "${BASH_SOURCE[0]}")/deploy/vps-setup.sh" "$@"
fi

if [ "${EUID:-$(id -u)}" -ne 0 ]; then
    echo "Run as root: curl -fsSL .../setup.sh | sudo bash -s -- --domain ... --email ... --cf-token ..." >&2
    exit 1
fi

if ! command -v git >/dev/null 2>&1; then
    log "Installing git..."
    if command -v apt-get >/dev/null 2>&1; then
        export DEBIAN_FRONTEND=noninteractive
        apt-get update -y
        apt-get install -y --no-install-recommends git ca-certificates curl
    elif command -v dnf >/dev/null 2>&1; then
        dnf install -y git ca-certificates curl
    else
        echo "git is required (apt-get or dnf not found)" >&2
        exit 1
    fi
fi

if [ -d "$DEST/.git" ]; then
    log "Updating $DEST..."
    if git -C "$DEST" fetch --quiet origin main; then
        git -C "$DEST" reset --hard --quiet origin/main
    else
        git -C "$DEST" pull --ff-only || true
    fi
else
    log "Cloning $REPO_URL -> $DEST..."
    mkdir -p "$(dirname "$DEST")"
    git clone --depth 1 "$REPO_URL" "$DEST"
fi

exec bash "$DEST/deploy/vps-setup.sh" "$@"
