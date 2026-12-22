#!/bin/sh
# Brings an installation up to date with its git branch:
#   sh bin/update.sh
# Back to an older version: git checkout <commit>, afterwards git checkout main
set -e
cd "$(dirname "$0")/.."

if [ -n "$(git status --porcelain)" ]; then
    echo "There are local changes, nothing updated:"
    git status --short
    exit 1
fi

before=$(git rev-parse HEAD)
git pull --ff-only --quiet
composer install --no-dev --optimize-autoloader --no-interaction --quiet

# .env and the database are not part of git, so keep a copy before the tables change
if [ -n "$(git diff --name-only "$before" HEAD -- db/migrations)" ]; then
    umask 077
    login=$(mktemp)
    trap 'rm -f "$login"' EXIT
    php -r 'require "vendor/autoload.php"; printf("[client]\nhost=\"%s\"\nuser=\"%s\"\npassword=\"%s\"\n", $_ENV["DB_Host"], $_ENV["DB_User"], addcslashes($_ENV["DB_Password"], "\"\\"));' > "$login"
    name=$(php -r 'require "vendor/autoload.php"; echo $_ENV["DB_Name"];')
    copy="$HOME/$name-$(date +%Y%m%d-%H%M%S).sql"
    mysqldump --defaults-extra-file="$login" --single-transaction --no-tablespaces "$name" > "$copy"
    gzip "$copy"
    echo "Database saved: $copy.gz"
    vendor/bin/phinx migrate -e "$(php -r 'require "vendor/autoload.php"; echo $_ENV["PHINX_ENVIRONMENT"];')"
fi

git log --oneline "$before..HEAD"
echo "Up to date: $(git log -1 --format='%h %s')"
