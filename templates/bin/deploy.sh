#!/bin/bash
# Deploy this TYPO3 web on the server: pull, install dependencies, build assets,
# set up extensions (DB schema), flush and warm up caches.
# Run as the web's Unix user; ~/build.sh only calls this script.
set -euo pipefail

# pnpm is a per-user install; non-interactive SSH shells don't get it from ~/.bashrc
export PATH="$HOME/.local/share/pnpm:$HOME/.local/share/pnpm/bin:$PATH"

SELF="$(readlink -f "$0")"
cd "$(dirname "$SELF")/.."

step() { echo; echo "==> $*"; }

if [ -z "${DEPLOY_PULLED:-}" ]; then
    # Only one deploy of this web at a time (fd 9 stays open across the exec below)
    exec 9>"$HOME/.deploy.lock"
    flock -n 9 || { echo "Another deploy is already running" >&2; exit 1; }

    step "git: $(git rev-parse --short HEAD) on $(git branch --show-current)"
    if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
        echo "Local changes in tracked files, refusing to deploy:" >&2
        git status --short --untracked-files=no >&2
        exit 1
    fi
    git pull --ff-only
    echo "now at $(git log -1 --format='%h %s')"

    # Continue with the version of this script that was just pulled
    DEPLOY_PULLED=1 exec "$SELF" "$@"
fi

step "composer install"
composer install --no-dev --no-interaction --no-progress --classmap-authoritative

step "pnpm install + build"
pnpm install --frozen-lockfile
pnpm build

step "TYPO3: extension setup (DB schema), caches"
vendor/bin/typo3 extension:setup
vendor/bin/typo3 cache:flush
vendor/bin/typo3 cache:warmup

step "Done"
