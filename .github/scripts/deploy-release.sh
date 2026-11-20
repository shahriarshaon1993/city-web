#!/usr/bin/env bash
# DEP-CD-01: runs ON THE HOST (the deploy workflow pipes it through ssh). The release archive is already
# unpacked in $DEPLOY_PATH/releases/$RELEASE. This script wires it to the shared files, migrates, caches and
# only then switches the `current` symlink, so a failed migration leaves the live site untouched.
#
# Host layout (created once, see the notes of phase 20.1):
#   $DEPLOY_PATH/releases/{timestamp}/   one folder per release
#   $DEPLOY_PATH/current                 symlink to the live release; public_html -> current/public
#   $DEPLOY_PATH/shared/.env             the environment file (DEP-VAR-01)
#   $DEPLOY_PATH/shared/storage/         uploads, backups, logs, framework caches (never inside a release)
#   $DEPLOY_PATH/shared/sitemaps/ and shared/sitemap.xml   written by the application (phase 19.2)
#
# Environment: DEPLOY_PATH, RELEASE (required); PHP_BIN (default php), KEEP_RELEASES (default 5).
set -euo pipefail

: "${DEPLOY_PATH:?DEPLOY_PATH is not set}"
: "${RELEASE:?RELEASE is not set}"
PHP_BIN="${PHP_BIN:-php}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"

cd "$DEPLOY_PATH"
RELEASE_DIR="$DEPLOY_PATH/releases/$RELEASE"

if [ ! -d "$RELEASE_DIR" ]; then
  echo "Release folder $RELEASE_DIR does not exist" >&2
  exit 1
fi

if [ ! -f shared/.env ]; then
  echo "shared/.env is missing: create it from .env.example (DEP-VAR-01) before the first deploy" >&2
  exit 1
fi

# Shared state that must survive every release.
mkdir -p shared/storage/app/public shared/storage/app/private shared/storage/backups shared/storage/logs \
  shared/storage/framework/cache/data shared/storage/framework/sessions shared/storage/framework/views \
  shared/sitemaps
[ -f shared/sitemap.xml ] || : > shared/sitemap.xml

cd "$RELEASE_DIR"
rm -rf storage public/sitemaps public/sitemap.xml
ln -sfn "$DEPLOY_PATH/shared/.env" .env
ln -sfn "$DEPLOY_PATH/shared/storage" storage
ln -sfn "$DEPLOY_PATH/shared/sitemaps" public/sitemaps
ln -sfn "$DEPLOY_PATH/shared/sitemap.xml" public/sitemap.xml
mkdir -p bootstrap/cache

# The first deploy creates public/storage; later ones recreate it for the new release folder.
"$PHP_BIN" artisan storage:link --force --no-interaction

# Forward-compatible migrations only (the old code keeps serving while they run).
"$PHP_BIN" artisan migrate --force --no-interaction

# ARC-013: config, route, view and event caches.
"$PHP_BIN" artisan optimize --no-interaction

# Atomic switch: build the new link beside the old one, then rename over it.
cd "$DEPLOY_PATH"
ln -sfn "releases/$RELEASE" current.next
mv -Tf current.next current
echo "Switched current -> releases/$RELEASE"

cd "$DEPLOY_PATH/current"
"$PHP_BIN" artisan queue:restart --no-interaction

# Pages cached at the edge belong to the old release (no-op until Settings -> Cloudflare is filled in).
"$PHP_BIN" artisan cdn:purge --no-interaction || echo "Cloudflare purge failed (not fatal)"

# SEO-REN-04: ask GitHub for a full snapshot render (no-op until the snapshot pipeline is configured).
"$PHP_BIN" artisan snapshots:render --no-interaction || echo "Snapshot render request failed (not fatal)"

# Keep the newest releases; never remove the one that is live.
cd "$DEPLOY_PATH/releases"
LIVE="$(basename "$(readlink -f "$DEPLOY_PATH/current")")"
ls -1dt -- */ 2>/dev/null | sed 's#/$##' | tail -n +"$((KEEP_RELEASES + 1))" | while read -r OLD; do
  if [ "$OLD" != "$LIVE" ]; then
    rm -rf -- "$OLD"
    echo "Removed old release $OLD"
  fi
done

echo "Deployed $RELEASE"
