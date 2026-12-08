# VillaOps Deploy

## What deploy does

Each GitHub Actions workflow (`workflow_dispatch`) rsyncs the repo source to the server, then runs `deploy/release.sh` over SSH. The script: creates a timestamped release directory, installs Composer dependencies, builds the PWA on the server, caches config and routes, takes the site into maintenance, dumps the database, runs migrations, flips the symlink atomically, reloads PHP-FPM, and lifts maintenance. It keeps the three most recent releases and five most recent database dumps.

## One-time server setup

**Directory layout and ownership:**

```bash
mkdir -p /var/www/villaops/{staging,production}/{releases,backups}
mkdir -p /var/www/villaops/{staging,production}/shared/storage/{app/public,framework/{cache/data,sessions,testing,views},logs}
chown -R reinder:www-data /var/www/villaops
chmod -R 775 /var/www/villaops
```

The `current` symlink is created by the first deploy. `shared/.env` and `shared/storage/` must exist before the first deploy.

**shared/.env — staging:**

```dotenv
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://staging.example.com
APP_KEY=                        # php8.4 artisan key:generate --show

LOG_CHANNEL=single

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=villaops_staging
DB_USERNAME=villaops
DB_PASSWORD=...

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

SENTRY_LARAVEL_DSN=

# Add for seeding only; remove VILLAOPS_*_PASSWORD afterwards (see Seeding).
VILLAOPS_ACCOUNT_NAME=
VILLAOPS_PROPERTY_NAME=
VILLAOPS_SUPERUSER_NAME=
VILLAOPS_SUPERUSER_EMAIL=
VILLAOPS_SUPERUSER_PASSWORD=
VILLAOPS_MANAGER_NAME=
VILLAOPS_MANAGER_EMAIL=
VILLAOPS_MANAGER_PASSWORD=
VILLAOPS_STAFF_NAME=
VILLAOPS_STAFF_EMAIL=
VILLAOPS_STAFF_PASSWORD=
VILLAOPS_OWNER_NAME=
VILLAOPS_OWNER_EMAIL=
VILLAOPS_OWNER_PASSWORD=
```

**Production** uses `APP_ENV=production`, the production `APP_URL`, and `DB_DATABASE=villaops`.

## The extractor key

The private Composer package (`reindernu/laravel-data-extractor`) is fetched over SSH during each deploy.

```bash
ssh-keygen -t ed25519 -C "villaops-extractor" -f ~/.ssh/villaops_extractor
# Add the public key (~/.ssh/villaops_extractor.pub) as a read-only deploy key
# on the reindernu/laravel-data-extractor GitHub repo.
```

The release script passes `GIT_SSH_COMMAND` only for the Composer step; nothing else uses this key.

## ~/.pgpass

```
127.0.0.1:5432:villaops_staging:villaops:...
127.0.0.1:5432:villaops:villaops:...
```

```bash
chmod 600 ~/.pgpass
```

The preflight check aborts if `DB_HOST` is not `127.0.0.1`.

## Scheduler

Add one line per environment to the **www-data** crontab (`sudo crontab -u www-data -e`):

```
* * * * * cd /var/www/villaops/staging/current/api && php8.4 artisan schedule:run >> /dev/null 2>&1
* * * * * cd /var/www/villaops/production/current/api && php8.4 artisan schedule:run >> /dev/null 2>&1
```

## Backups

**1. Add keys to shared/.env**

Add these six keys to `shared/.env` for the environment. Mail keys (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`) must also be set so failure notifications reach the inbox.

```dotenv
B2_KEY_ID=
B2_APPLICATION_KEY=
B2_BUCKET=
B2_ENDPOINT=                    # no https:// (example: s3.eu-central-003.backblazeb2.com)
B2_REGION=
MAIL_TO=
```

Then clear and re-cache config. Run these as `reinder` (not www-data): the `bootstrap/cache` folder of a release is owned by `reinder`, and running `config:cache` as www-data fails with a tempnam notice.

```bash
cd /var/www/villaops/<env>/current/api
php8.4 artisan config:clear && php8.4 artisan config:cache
```

**2. Check pg_dump is reachable as www-data**

```bash
sudo -u www-data which pg_dump
```

If the command is not found, add `dump_binary_path` to the pgsql connection's `dump` key in `config/database.php`. This step is only needed if the check fails.

**3. First run**

Run the backup in the foreground and watch it complete:

```bash
sudo -u www-data php8.4 artisan backup:run
```

Confirm the schedule is registered:

```bash
php8.4 artisan schedule:list
```

Expected: `backup:run`, `backup:clean`, and `backup:monitor` appear in the list.

Then open the Backblaze console and confirm that a zip with the folder name `villaops-<env>` landed in the bucket. A clean exit with an empty bucket means the disk configuration is wrong.

**4. Restore test (once per environment, before real data)**

Download the zip from Backblaze and unzip it. The dump file name inside the zip is whatever the package wrote — check it after unzipping.

```bash
# Create scratch database
psql -h 127.0.0.1 -U villaops -c "CREATE DATABASE villaops_restoretest;"

# Restore (replace <dumpfile> with the actual filename inside the zip)
psql -h 127.0.0.1 -U villaops villaops_restoretest < <dumpfile>

# Verify: compare row counts of a few tables, check the file list
psql -h 127.0.0.1 -U villaops villaops_restoretest -c "SELECT COUNT(*) FROM users;"

# Drop scratch database when done
psql -h 127.0.0.1 -U villaops -c "DROP DATABASE villaops_restoretest;"
```

Never restore into `villaops` or `villaops_staging`. Write down how long the restore took.

**No real data in production before the restore test has passed on staging.**

## Seeding (once per environment)

Add the `VILLAOPS_*` keys to `shared/.env`, then run from `current/api`. This is for the first run on an empty database; it runs CurrencySeeder, RoleSeeder and AgapanthusSeeder in that order.

```bash
php8.4 artisan config:clear
sudo -u www-data php8.4 artisan db:seed --force
```

Then remove the `VILLAOPS_*_PASSWORD` keys from `shared/.env` and re-cache config:

```bash
php8.4 artisan config:cache
```

The name and email keys can stay; only the passwords need to be removed.

## Manual artisan commands

Always run artisan as `www-data` from `current/api`:

```bash
cd /var/www/villaops/staging/current/api
sudo -u www-data php8.4 artisan <command>
```

## Failed release

The release script prints:

> Deploy failed after maintenance mode started. The site stays in maintenance. See deploy/README.md, section Failed release.

when it fails after `artisan down`. The live site remains in maintenance until you act.

**Steps:**

1. Check the log: `tail -100 /var/www/villaops/<env>/shared/storage/logs/laravel.log`
2. Fix the problem, then either re-trigger the deploy workflow or lift maintenance manually:
   ```bash
   cd /var/www/villaops/<env>/current/api
   sudo -u www-data php8.4 artisan up
   ```
3. To restore a database dump:
   ```bash
   gunzip -c /var/www/villaops/<env>/backups/<timestamp>.sql.gz | psql -h 127.0.0.1 -U villaops <db_name>
   ```
   A dump restore replaces the entire database; ensure no other process is writing before running this.

## GitHub secrets and variables

**Secrets** (repo → Settings → Secrets and variables → Actions):

- `DEPLOY_SSH_KEY` — private key for SSH access to the server as `reinder`

**Variables** (same location, Variables tab):

- `STAGING_HOST` — staging server hostname or IP
- `PRODUCTION_HOST` — production server hostname or IP

## Pre-push hook (not committed)

Create `.git/hooks/pre-push` to block pushes when tests fail:

```bash
#!/usr/bin/env bash
ddev exec -d /var/www/html/api pest
```

```bash
chmod +x .git/hooks/pre-push
```

## Nginx

Copy each file to sites-available under the same name, symlink into sites-enabled, then test and reload:

```bash
sudo cp deploy/nginx/villaops-staging.conf /etc/nginx/sites-available/
sudo cp deploy/nginx/villaops-production.conf /etc/nginx/sites-available/
sudo ln -s /etc/nginx/sites-available/villaops-staging.conf /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/villaops-production.conf /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

`sudo nginx -t` and `sudo systemctl reload nginx` require the sudo password. The passwordless sudo covers only `php8.4-fpm` reload and `supervisorctl`.

**Checks after the first staging deploy:**

1. `curl -sI https://villaops-staging.villaagapanthus.com/` — the response must include `Content-Security-Policy`, `X-Content-Type-Options`, `Referrer-Policy`, `Strict-Transport-Security`, and `Cache-Control: no-cache`.
2. `curl -sI https://villaops-staging.villaagapanthus.com/sw.js` — must show `Cache-Control: no-cache`.
3. `curl -s -X POST https://villaops-staging.villaagapanthus.com/api/v1/auth/login` — must return a JSON response (422 validation error), not an HTML page. This confirms PHP is handling the `/api/` prefix.

If the CSP causes problems on staging, report the exact browser console messages; do not weaken it without approval.
