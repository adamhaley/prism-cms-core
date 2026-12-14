#!/usr/bin/env bash
# Pulls the site's content from where it's edited into the repo as a fresh snapshot
# (database/seeders/content/), which seeds fresh databases. Run from the repo root, then
# review with `git status` and commit. The source must run Prism CMS 0.11 or later.
#
# Set the source in .scripts/pull-content.env (commit it: it holds no secrets) or the environment:
#   Production on a DirectAdmin server:
#     PULL_FROM=server  PULL_HOST=root@host  PULL_USER=siteuser
#     PULL_APP_DIR=/home/siteuser/domains/example.com/public_html  PULL_PHP=/usr/local/php85/bin/php
#   An agent preview, while the owner edits there before launch:
#     PULL_FROM=preview  PULL_HOST=root@worker  PULL_PREVIEW=example  (pod example-preview)
set -euo pipefail

cd "$(dirname "$0")/.."
[ -f .scripts/pull-content.env ] && . .scripts/pull-content.env
: "${PULL_FROM:?set PULL_FROM to server or preview}" "${PULL_HOST:?set PULL_HOST}"
dest=database/seeders/content

tmp=$(ssh "$PULL_HOST" 'mktemp -d')
trap 'ssh "$PULL_HOST" "rm -rf $tmp"' EXIT

case "$PULL_FROM" in
  server)
    : "${PULL_USER:?}" "${PULL_APP_DIR:?}" "${PULL_PHP:=php}"
    ssh "$PULL_HOST" "chown $PULL_USER $tmp && su -s /bin/bash $PULL_USER -c 'cd $PULL_APP_DIR && $PULL_PHP artisan prism:content-export --path=$tmp'"
    ;;
  preview)
    : "${PULL_PREVIEW:?}"
    container="$PULL_PREVIEW-preview-php"
    ssh "$PULL_HOST" "chown agent $tmp && cd / && sudo -iu agent bash -c 'export XDG_RUNTIME_DIR=/run/user/\$(id -u) && podman exec $container rm -rf /tmp/prism-content && podman exec -w /app $container php artisan prism:content-export --path=/tmp/prism-content && podman cp $container:/tmp/prism-content/. $tmp/'"
    ;;
  *) echo "PULL_FROM must be server or preview" >&2; exit 2 ;;
esac

mkdir -p "$dest"
rsync -az "$PULL_HOST:$tmp/snapshot.json" "$dest/snapshot.json"

# Mirror each folder of files, removing local files the snapshot no longer uses.
for dir in $(ssh "$PULL_HOST" "cd $tmp && find . -mindepth 1 -maxdepth 1 -type d -printf '%f\n'"); do
  mkdir -p "$dest/$dir"
  rsync -az --delete "$PULL_HOST:$tmp/$dir/" "$dest/$dir/"
done

echo "Snapshot refreshed in $dest. Review with git status, then commit."
