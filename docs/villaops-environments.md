# VillaOps environments: standing setup rules

Purpose: one place for how every environment is set up and checked, so it is not re-explained each time. Only facts verified in the Step 2 work are stated as facts. Anything else is marked UNVERIFIED and must be checked before it is relied on.

## Environments

| Environment | Where | Mail |
|---|---|---|
| local | DDEV on Reinder's Mac | UNVERIFIED (Mailpit expected) |
| staging | VPS, `/var/www/villaops/staging` | Mailpit via `smtp` (stated by Reinder; UNVERIFIED whether a Mailpit server runs on the VPS) |
| production | VPS, `/var/www/villaops/production` | Brevo via the `brevo` mailer (verified working 2026-12-09) |

## Mail setup (verified)

- `brevo` is a named mailer in `config/mail.php` that uses the plain `smtp` transport. It is not a Composer package and not an API transport. Definition (as added by Reinder):
  - `transport` smtp, `host` smtp-relay.brevo.com, `port` 587, `scheme` smtp
  - `username` from `env('BREVO_USERNAME')`, `password` from `env('BREVO_PASSWORD')`, `timeout` null
- Production `.env`: `MAIL_MAILER=brevo`, `BREVO_USERNAME`, `BREVO_PASSWORD`. `MAIL_HOST` and `MAIL_PORT` are not used by this mailer.
- Bali Compass production uses the same `MAIL_MAILER="brevo"` name. Its `.env` values for `MAIL_HOST` (127.0.0.1) and `MAIL_PORT` (1025) are unused leftovers, which is why they looked like Mailpit settings.
- A `.env` copied from a local or example file carries Mailpit values and an undefined mailer name. After copying, always set the mail keys and run the test mail.
- Sender domain must be an authenticated Brevo domain: `mail.balicompass.net` or `mail.villaagapanthus.com` (subdomains, not the root domains). Production sends from `notifications@mail.balicompass.net`.
- Brevo domain authentication (DKIM/DMARC records) broke once when Brevo changed its records. Delivery needs a monitor (canary mail); not built yet.
- A mail subdomain only sends. Set a reply-to of `support@balicompass.net`.
- Mail failures must never be silent. Staging mail never reaches a real inbox, so only a production send tests Brevo.
- Test mail (run as `reinder` in `current/api`): `php8.4 artisan tinker --execute="Mail::raw('test', fn (\$m) => \$m->to('support@balicompass.net')->subject('test'));"`

## Server layout and users (verified)

- Ubuntu 24.04, nginx 1.24, PHP 8.4 FPM running as `www-data`, UFW 22/80/443, wildcard cert `villa-wildcard`.
- One server user: `reinder` (sudo).
- Per environment: `/var/www/villaops/<env>/{releases,backups,shared,current}`. Keep 3 releases and 5 dumps.
- `current` is a symlink to a release. In a shell inside `current/api`, `../../` resolves inside `releases/`, not to the environment root. Use absolute paths: `/var/www/villaops/<env>/shared/.env`.
- Deploy: manual `workflow_dispatch` workflows (staging, production), rsync using `.syncignore`, then `deploy/release.sh` over SSH. Claude Code never pushes; Reinder pushes.
- Cron: `www-data` crontab holds the `schedule:run` line per environment.

## Permissions rules (verified)

- Each release's `api/bootstrap/cache` is `reinder:reinder`, mode 775. `www-data` cannot write there.
- Commands that write caches run as `reinder`, no sudo: `config:clear`, `config:cache`, `optimize`, `optimize:clear`.
- Commands that write data run as `www-data`: `sudo -u www-data php8.4 artisan db:seed --force`, `backup:run`.
- After `optimize:clear`, run `optimize` as `reinder` immediately. `optimize` writes `config.php`, `events.php`, `routes-v7.php`, `packages.php` and `services.php`. An empty `bootstrap/cache` makes every `www-data` request fail with "bootstrap/cache directory must be present and writable".
- Tinker as `www-data` needs `sudo -u www-data env HOME=/tmp php8.4 artisan tinker`. Sending a test mail can be done as `reinder`.

## `.env` rules (verified)

- Lives at `/var/www/villaops/<env>/shared/.env`. Never create it with sudo. If root owns it: `sudo chown reinder:www-data` and `chmod 640`.
- Edit `.env`, then `php8.4 artisan config:cache` as `reinder`. Cached config ignores `.env` until then.
- A blank `KEY=` makes `env()` return `''`, which skips the default. Remove the line or give a value.
- `B2_ENDPOINT` is written without `https://`; the code adds it.
- Never paste secrets into chat or commit `.env`.

## Per-environment setup checklist

1. Deploy the current `main` first. Check that the feature's files exist in the release (for example `ls config/backup.php`) before testing anything.
2. `shared/.env` created with correct ownership and mode; `DB_HOST=127.0.0.1`, DB name matches the environment.
3. Mail keys set (see Mail setup), sender on an authenticated domain, `config:cache` as `reinder`, test mail sent.
4. Nginx site file installed from `current/deploy/nginx/`, linked, `nginx -t`, reload.
5. First seed on an empty DB: `config:clear` as `reinder`, `sudo -u www-data php8.4 artisan db:seed --force`, remove `VILLAOPS_*` lines (production), `config:cache` as `reinder`.
6. `www-data` cron has the `schedule:run` line; `php8.4 artisan schedule:list` shows the three backup schedules.
7. Backups: `B2_*` and `MAIL_TO` set, `HEARTBEAT_BACKUP_URL` set to the environment's Healthchecks.io check URL (one check per environment, period 1 day, grace 2 hours; a blank value skips the ping), `config:cache`, `sudo -u www-data php8.4 artisan backup:run`, confirm a zip in `villaops-<env>/` in bucket `villaops-backup`.
8. Login works in the browser; console clean; API reachable.

## Working rules for Claude (from the project instructions, restated)

- Never state a cause, file content or server state as fact without a command or report behind it. Mark it UNVERIFIED and give the check command.
- Never claim another project (Bali Compass) works a certain way without seeing it. Ask Reinder for the grep output.
- Check the environment named in a command before running it (production path vs staging path).
- Never assume a pasted file is local or production; ask which it is.
