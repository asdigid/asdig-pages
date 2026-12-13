#!/usr/bin/env bash
set -euo pipefail

web_setup=0
fix_permissions=0
for option in "$@"; do
    case "$option" in
        --web) web_setup=1 ;;
        --fix-permissions) fix_permissions=1 ;;
        *)
            printf 'Usage: bash scripts/install.sh [--web] [--fix-permissions]\n' >&2
            exit 2
            ;;
    esac
done

if ((! web_setup && ! fix_permissions)); then
    printf 'Usage: bash scripts/install.sh [--web] [--fix-permissions]\n' >&2
    exit 2
fi

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

fix_private_file() {
    local path="$1" group_mode="$2" current_mode
    if [[ -L "$path" ]]; then
        printf 'Skipped symlink %s. Manage its target permissions separately.\n' "$path" >&2
        return 0
    fi
    [[ -f "$path" ]] || return 0

    current_mode=$(stat -c '%a' -- "$path")
    case "$current_mode:$group_mode" in
        440:*|640:*) chmod 640 -- "$path" ;;
        660:write) chmod 660 -- "$path" ;;
        *) chmod 600 -- "$path" ;;
    esac
}

fix_private_permissions() {
    local path
    for path in .env storage/app/pages-setup.key bootstrap/cache/config.php; do
        fix_private_file "$path" read
    done
    for path in database/*.sqlite database/*.sqlite-journal database/*.sqlite-wal database/*.sqlite-shm; do
        fix_private_file "$path" write
    done
}

fix_project_permissions() {
    local path
    fix_private_permissions
    for path in app bootstrap config database/{factories,migrations,seeders} public resources routes scripts tests; do
        [[ -d "$path" && ! -L "$path" ]] || continue
        find -P "$path" -xdev \( -path public/storage -o -path bootstrap/cache \) -prune -o \
            \( -type d -o \( -type f ! -name '*.sqlite*' \) \) -exec chmod u=rwX,go=rX -- {} +
    done
    for path in .editorconfig .env.example .gitattributes .gitignore .npmrc README.md artisan \
        composer.json composer.lock package.json package-lock.json \
        phpunit.xml tsconfig.json vite.config.ts vite.config.js; do
        [[ -f "$path" && ! -L "$path" ]] || continue
        chmod u=rwX,go=rX -- "$path"
    done
    printf 'ASDIG Pages file permissions checked and updated.\n'
}

if ((! web_setup)); then
    fix_project_permissions
    exit 0
fi

if [[ -e .env || -L .env ]]; then
    printf 'Web setup requires a fresh checkout without an existing .env.\n' >&2
    exit 1
fi

if ! command -v node >/dev/null || ! command -v npm >/dev/null; then
    if [[ -x /opt/asdig/node/bin/node && -x /opt/asdig/node/bin/npm ]]; then
        export PATH="/opt/asdig/node/bin:$PATH"
    fi
fi

for executable in php composer node npm; do
    if ! command -v "$executable" >/dev/null; then
        printf '%s must be available on PATH.\n' "$executable" >&2
        exit 1
    fi
done

mkdir -p bootstrap/cache storage/app/{private,public} \
    storage/framework/{cache/data,sessions,testing,views} storage/logs

composer install --no-dev --optimize-autoloader --no-interaction
npm ci --include=dev
npm run build

if ((fix_permissions)); then
    fix_project_permissions
fi

php artisan config:clear
php artisan route:clear

key=storage/app/pages-setup.key
if [[ -L "$key" || ( -e "$key" && ! -f "$key" ) ]]; then
    printf 'The setup token must be a regular file at %s.\n' "$key" >&2
    exit 1
fi
if [[ ! -e "$key" ]]; then
    (
        umask 077
        set -o noclobber
        php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;' > "$key"
    )
fi
if ! php -r 'exit(in_array(fileperms($argv[1]) & 07777, [0400, 0440, 0600, 0640], true) ? 0 : 1);' "$key"; then
    printf 'Set %s to mode 600 or 640 and rerun web preparation.\n' "$key" >&2
    exit 1
fi

printf 'Open https://yourdomain (replace yourdomain with your hostname). The homepage redirects to the setup wizard.\n'
printf 'Enter this setup token in the wizard:\n'
cat -- "$key"
