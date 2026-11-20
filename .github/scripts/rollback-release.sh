#!/usr/bin/env bash
# DEP-CD-01: runs ON THE HOST (the rollback workflow pipes it through ssh). Points `current` at an older
# release: the one named in TARGET_RELEASE, or the newest release older than the live one.
# Database migrations are NOT reversed; every migration of this project must stay compatible with the
# previous release (add columns and tables first, remove them one release later).
#
# Environment: DEPLOY_PATH (required); TARGET_RELEASE (optional folder name); PHP_BIN (default php).
set -euo pipefail

: "${DEPLOY_PATH:?DEPLOY_PATH is not set}"
PHP_BIN="${PHP_BIN:-php}"
TARGET_RELEASE="${TARGET_RELEASE:-}"

cd "$DEPLOY_PATH/releases"
LIVE="$(basename "$(readlink -f "$DEPLOY_PATH/current")")"

if [ -z "$TARGET_RELEASE" ]; then
  # Folder names are UTC timestamps (YYYYmmddHHMMSS), so a plain sort is chronological.
  TARGET_RELEASE="$(ls -1d -- */ | sed 's#/$##' | sort | awk -v live="$LIVE" '$0 < live { previous = $0 } END { print previous }')"
fi

if [ -z "$TARGET_RELEASE" ]; then
  echo "There is no release older than $LIVE to roll back to" >&2
  exit 1
fi

if [ ! -d "$DEPLOY_PATH/releases/$TARGET_RELEASE" ]; then
  echo "Release $TARGET_RELEASE does not exist. Available:" >&2
  ls -1 "$DEPLOY_PATH/releases" >&2
  exit 1
fi

if [ "$TARGET_RELEASE" = "$LIVE" ]; then
  echo "Release $TARGET_RELEASE is already live" >&2
  exit 1
fi

cd "$DEPLOY_PATH"
ln -sfn "releases/$TARGET_RELEASE" current.next
mv -Tf current.next current
echo "Rolled back: current -> releases/$TARGET_RELEASE (was $LIVE)"

cd "$DEPLOY_PATH/current"
# shared/.env may have changed since that release was cached.
"$PHP_BIN" artisan optimize:clear --no-interaction
"$PHP_BIN" artisan optimize --no-interaction
"$PHP_BIN" artisan queue:restart --no-interaction
"$PHP_BIN" artisan cdn:purge --no-interaction || echo "Cloudflare purge failed (not fatal)"
