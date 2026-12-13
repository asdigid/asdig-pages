# ASDIG Pages

## First-run browser setup

From a fresh checkout, run:

```bash
bash scripts/install.sh --web
```

The preparation command installs the PHP and frontend dependencies, builds the frontend, and prints a setup token. It requires PHP 8.2 or newer, Composer, Node.js, and npm. Enable PHP's PDO driver for SQLite or MySQL.

1. Point your HTTPS site's document root at the checkout's `public/` directory. PHP needs to read the setup token and temporarily write to the project directory to create `.env`. For SQLite, PHP also needs write access to `database/`. Keep `storage/` and `bootstrap/cache/` writable by PHP.
2. Open `https://yourdomain/` with your site's hostname. The homepage redirects to the setup wizard at `/setup`.
3. Paste the setup token. Choose SQLite, or supply the connection details for an empty MySQL database and a user with migration permissions.
4. Enter the first administrator's details and submit the form. The wizard runs migrations, creates the CMS owner, and closes setup. Sign in at `/admin/login`. The homepage serves the public site after setup.

The browser installer creates the environment file and new SQLite database at mode `600`. If you use a reverse proxy, configure Laravel to recognize the original request as HTTPS.

## Optional permission repair on Linux

If the setup wizard reports a file permission issue, or if the checkout came from a copied archive, add `--fix-permissions` when preparing web setup:

```bash
bash scripts/install.sh --web --fix-permissions
```

For permissions only, run `bash scripts/install.sh --fix-permissions` from the checkout as the file owner. It sets ordinary source files to `644` and directories and existing executables to `755`. It protects `.env`, the setup token, Laravel’s cached configuration, and SQLite files and their sidecars in `database/`. Ownership, symlinks, dependencies, and runtime directory permissions are preserved.

If PHP still cannot write to the project directory, `storage/`, `bootstrap/cache/`, or `database/` for SQLite, grant access to the PHP account through ownership or a restricted group. Keep the setup token readable only by its owner or that group.

## Manual terminal setup

For a fresh installation, install dependencies with `composer install --no-dev` and build with `npm ci --include=dev && npm run build`. Create a private `.env` from `.env.example`. Set `APP_NAME="ASDIG Pages"`, `APP_ENV=production`, `APP_DEBUG=false`, your HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, and the database settings. MySQL needs an existing empty database and a user with migration permissions.

```bash
php artisan key:generate --force
(umask 077; php artisan migrate --force)
php artisan pages:setup-owner
```

Open `/admin/login` to sign in. For an existing installation, keep its environment file and existing owner account.
