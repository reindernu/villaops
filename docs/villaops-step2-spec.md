# VillaOps step 2: skeleton (approved spec)

Part 1: login, account, villa and roles. Part 2: CI, deploy and backups. Status on 9 Dec 2026.

## State

- Part 1 (API and app): merged into `dev` (stated by Reinder, 5 Dec).
- Local `dev` was 10 commits ahead of `origin/dev`; `main` not on GitHub (repo report, 5 Dec).
- Part 2: CI, deploy and backups built and merged (stated by Reinder). Staging fully deployed and working: login, CSP clean, backups to Backblaze, restore test passed. Production deployed and login works; production mail working (stated by Reinder, 9 Dec).
- Open on production (not verified): `backup:run` and a zip in `villaops-production/`, `schedule:list`, Nginx production file install, seed cleanup. Open on staging: remove `backup-marker.txt`, confirm the first automatic 03:00 zip.
- Server (done by hand, 5 Dec): PostgreSQL 18.7, `php8.4-pgsql`, databases and users `villaops` and `villaops_staging`, each unable to connect to the other's database.
- Prompt limit for part 2: 12 (CI 3, deploy 5, backups 3, repo report 1) was raised during the build; 17 prompts used. A limit of 22 was proposed; Reinder has not answered. At a part's limit, or when a similar fix fails twice: stop, cut scope or change approach.

## Decisions after approval (these replace the lines they contradict below)

**Deploy**
- One server user, `reinder` (not `deploy`); SSH as `reinder`. Only needed sudo: reload PHP 8.4 FPM.
- rsync uses `.syncignore` (`deploy/` is synced). Production deploys come from `main` or `hotfix/*`; hotfix production deploys are used.
- `release.sh` creates `api/bootstrap/cache` per release. It runs `artisan optimize` as `reinder`. Each release's `bootstrap/cache` is `reinder:reinder`, mode 775.
- Cache-writing artisan commands (`config:clear`, `config:cache`, `optimize`, `optimize:clear`) run as `reinder` without sudo. Data-writing commands (`db:seed`, `backup:run`) run as `www-data`. After `optimize:clear`, run `optimize` at once.
- Scheduler: the `www-data` crontab holds one `schedule:run` line per environment.
- Seeding on an empty database: `config:clear` as `reinder`, `sudo -u www-data php8.4 artisan db:seed --force` (DatabaseSeeder runs CurrencySeeder, RoleSeeder, AgapanthusSeeder), then remove the `VILLAOPS_*` lines (recommended on production, optional on staging) and `config:cache` as `reinder`. Running AgapanthusSeeder alone fails on empty currencies.
- `.env` is created by `reinder`, never with sudo: `reinder:www-data`, mode 640. Mail is configured per `docs/villaops-environments.md`.

**Nginx and CSP**
- Policy now: `default-src 'self'; img-src 'self' data: blob:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'`. Round budget for CSP changes was 3; 2 used. A third change beyond that: remove the CSP header instead.
- No-cache for `/`, `/index.html`, `/sw.js`, `/manifest.json`, `workbox-*.js` through a per-environment `map $uri`. Headers at server level with `always`. HSTS max-age 300. Staging only: `X-Robots-Tag: noindex, nofollow` and a `/robots.txt` that disallows crawling (the header alone does not keep search engines out, per Reinder). `/api/` has `client_max_body_size 10m`.

**Backups (replaces the Backups section below)**
- Runs on staging and production (staging first; restore test passed on staging).
- `spatie/laravel-backup` 10.5.1 and `league/flysystem-aws-s3-v3` 3.35.3. Dedicated `backups` disk (S3 driver to Backblaze B2): keys `B2_KEY_ID`, `B2_APPLICATION_KEY`, `B2_REGION`, `B2_BUCKET`, `B2_ENDPOINT` (written without `https://`; the code adds it), path-style endpoint, `throw` true.
- One bucket, `villaops-backup`, with folders `villaops-staging/` and `villaops-production/`. Backup name `'villaops-'.env('APP_ENV','production')`.
- Contents: the database dump (default pgsql connection) and `storage_path('app')`, zipped. No archive password; Backblaze default encryption only (changed from "encrypted").
- Retention: keep all 7 days, daily 0, weekly 4 weeks, monthly 0, yearly 0 (changed from "7 daily and 4 weekly").
- Schedules in `routes/console.php`, Asia/Makassar: `backup:run` 03:00, `backup:clean` Sunday 03:30, `backup:monitor` 04:00.
- Notifications: the three failure events, by mail only. `mail.to` is `env('MAIL_TO') ?: 'support@balicompass.net'` (the package validates it at boot, so never null or empty).
- Healthchecks.io success ping: built; `backup:run` pings `HEARTBEAT_BACKUP_URL` on success (`pingOnSuccessIf`); a blank value skips the ping. Staging first; production needs only the key set.

**Mail**
- `brevo` is a named mailer in `config/mail.php` using the `smtp` transport (host smtp-relay.brevo.com, port 587, env `BREVO_USERNAME`, `BREVO_PASSWORD`). Production sets `MAIL_MAILER=brevo`. Sender on an authenticated Brevo domain: `notifications@mail.balicompass.net`. Staging: Mailpit via `smtp` (stated by Reinder; not verified that a Mailpit server runs on the VPS).
- Open: mail delivery monitoring (canary mail), because Brevo's DKIM records broke once without a warning.

**Other changes made**
- `api/.gitignore` ignores `.env-*`.
- PWA: `pwa/src/platform/storage.ts` stores plain copies (`plain<T>()` JSON copy for setUser and setVilla) because IndexedDB cannot store Vue proxies; `pwa/tests/storage.spec.ts` added.
- Page title of the PWA shows "Quasar App": needs a name and a decision on a different staging name; not fixed.

## Part 2: CI, deploy, backups

Order: CI, deploy, backups, each on its own branch off `dev`. The Bali Compass repo (`/Users/reindervenema/Sites/bali-compass`, read only) is the model.

### CI (`feature/ci`)

- `ci.yml`, on all branch pushes: API job runs `composer check` then `vendor/bin/pest`; PWA job runs `npm run check` and build. Superseded runs are cancelled.
- `security-audit.yml`, on pull requests and Mondays: Composer audit; npm audit failing on critical only.
- Pest runs in CI (after `composer check`). A hand-made pre-push hook also exists, not committed, documented in `deploy/README.md`.
- GitHub secret `EXTRACTOR_DEPLOY_KEY`: read-only deploy key for `laravel-data-extractor`.
- Reinder pushes `main` and `dev`. Claude Code never pushes; feature branches deployed to staging are pushed by hand.

### Deploy (`feature/deploy`)

| | Staging | Production |
|---|---|---|
| Address | `villaops-staging.villaagapanthus.com` | `villaops.villaagapanthus.com` |
| Allowed branches | `dev`, `feature/*`, `hotfix/*` | `main`, `hotfix/*` |
| Data | Test logins | Real |
| Backups | Daily (see Decisions after approval) | Daily |

- Started by hand in GitHub, never on push; no green-CI check. SSH as `reinder` (see Decisions after approval). Secret `DEPLOY_SSH_KEY`; variables `STAGING_HOST`, `PRODUCTION_HOST`. The server uses its own extractor deploy key.
- `/var/www/villaops/{staging,production}/` with `releases/`, `shared/` (`.env`, storage), `backups/`, `current`.
- `release.sh`: install and build on the server, maintenance mode, `pg_dump`, migrate, switch `current`, reload PHP 8.4 FPM, back up. Keep 3 releases and 5 dumps.
- A release that fails during maintenance mode stays in maintenance; fix by hand using the README.
- Nginx: `/api` to Laravel, the rest to the built app with `index.html` fallback; HTTPS with the existing `*.villaagapanthus.com` certificate. DNS in Cloudflare, DNS only.
- Policy: see Decisions after approval (the original strict policy was loosened for fonts and inline styles).
- Also `nosniff`, a referrer policy, HSTS 300 seconds for this host only. No caching of `index.html`, service worker or manifest.
- One scheduler cron line per environment, pointing at `current`.
- Seeder refuses duplicate login emails. Run once per environment, then remove the passwords from `.env`.

### Backups

See Decisions after approval. Original text, superseded: production only, encrypted, keep 7 daily and 4 weekly, Healthchecks.io ping on success.

- `APP_KEY` also in the password manager.
- Restore test into a scratch database and folder: passes when account, villa and user counts match and a test file opens. No real data before it passes. Passed on staging.

### Files

```text
NEW     .github/workflows/{ci, security-audit, deploy-staging, deploy-production}.yml
        deploy/{release.sh, README.md}
        deploy/nginx/{villaops-staging, villaops-production}.conf
        api/config/backup.php
        api/tests/Feature/AgapanthusSeederTest.php
CHANGE  AgapanthusSeeder, composer.json and lock, config/filesystems.php,
        routes/console.php, .env.example, CLAUDE.md
```

Packages: `spatie/laravel-backup`, plus the S3 storage adapter if Backblaze needs it.

**Do not touch:** other sites, their Nginx and PHP settings, MySQL, the catch-all, certificates, the Bali Compass repo.

### Checks

Pest for the seeder, green CI, staging deploy, an installed app receiving an update, manager login on a phone, restore test.

### Left out

Queue workers, HEIC libraries, Playwright, pre-commit hooks, update button, uptime monitoring, password reset.

### Unverified

- `spatie/laravel-backup` compatibility with Laravel 13 (works on staging per Reinder's tests).
- Whether `imagick` is required (check with Composer's platform check on the server).
- GitHub's default branch (manual deploy buttons need the workflows there).
- Style and service worker behaviour under the policy.

## Part 1: API (as specified; behaviour covered by Pest)

Base `/api/v1`. Success responses use a `data` wrapper. Errors are `application/problem+json` (type, title, status, detail; `errors` on 422).

| Endpoint | Request | Response |
|---|---|---|
| POST /auth/login | email, password, device_name (max 120) | 200 `{token, user}`; 422 same message on `email` for wrong password, unknown email, inactive; 429 with Retry-After |
| POST /auth/logout | token | 204, deletes the current token only |
| GET /me | token | `{id, name, email, role, account: {id, name}}` (same shape as `user` in login) |
| GET /properties | token | list `{id, name, currency, timezone, access}`, ordered by name |

- Roles: superuser, manager, staff, owner. Tokens last 90 days. No refresh. Missing, expired or deactivated: 401.
- Login limits (all attempts count): 5/min email+IP, 20/hour per email, 20/min per IP.
- TypeScript types: `pwa/src/domains/identity/types/{user,login}.ts` and `pwa/src/domains/property/types/property.ts`.

## Part 1: app screens

Light mode only. Mobile first (390px) and fluid. No left menu, tabs, bottom nav or + button. Quasar components only. Every string in `en.json`; `id.json` stays empty.

**All screens** (5 Dec)
- Buttons use normal case, not capitals.
- An autofilled input is one even color across the whole field box, also when focused or hovered (global style).
- Text, placeholders and icons in single-line inputs are vertically centred.

**Confirm dialog** (5 Dec; the base for all confirmations)
- One component, `components/ConfirmDialog`, opened through Quasar's Dialog plugin; the caller passes title, message, action label and whether it is destructive.
- Title, short message, Cancel (light tinted) and action button side by side, equal width. Centred on phone and desktop.
- Action button red (error color) for actions that end or remove something (log out, delete, cancel a booking); primary green for other confirmations. Cancel always looks the same.
- Tapping outside or Escape counts as Cancel.
- Log out: "Log out?", "You'll need to sign in again to view villas and tasks.", Cancel, Log out (red).

**Desktop layout, from 1024px** (5 Dec; design: `docs/design/stitch/manager_today_desktop/code.html`)
- Page background is the dark green (`#004534`, primary).
- Today and Overview: header and content together in one box, at most 1024px wide, centred, full window height, off-white surface (`#F7F6F1`), soft shadow.
- Header inside the box: white, thin bottom line, villa name and log out.
- Login: centred off-white card on the dark green, rounded corners (16px), soft shadow; content keeps its current width.
- Defined in one place. Below 1024px unchanged.

**Login**
- The four Stitch login screens (login, error, loading, offline), without "Remember me" and "Forgot password?". Button "Sign in". Name on screen "VillaOps". Do not copy the 390px phone frame.
- Fields: Email; Password with show/hide. Button disabled with spinner while sending.
- Placeholders: "Enter email, e.g. gede@villaops.net" and "Enter password".
- Inline messages: missing fields, wrong login, too many attempts, offline, server error. A timeout shows offline.
- `device_name` sent at login: the browser's user agent, cut to 120 characters. No input field.

**Today** (`/today`: superuser, manager, staff) and **Overview** (`/overview`: owner)
- Header: villa name. Log out, with the confirm dialog. Empty state.
- States: loading skeleton, empty, error with Retry, offline notice.
- No villa: its own empty message. Several villas: show the first.

**Behaviour**
- No token: Login. Logged in on Login or on the wrong home: own home.
- On app start with a stored token: show the stored user at once, then refresh with `GET /me`. A 401 opens Login; a network error keeps the stored user.
- Any 401 opens Login. A network error never logs out.
- Log out and any 401 clear the token, last user, last villa and loaded data. Log out also clears the phone when offline, on a timeout or on a server error.
- Token, last user and last villa are kept in IndexedDB (plain data only, see Other changes made).
- `useVilla()` in `composables/` is the one place pages get the villa: the first villa, or the stored last villa when offline. No switcher or chosen-villa state yet.
- Normal URLs (`/login`): router history mode instead of hash.

## Part 1: app technical

- One typed client in `boot/api` using native `fetch` (the only lint exception); it also registers Vue Query. Base `/api/v1`, bearer token, problem+json, 401 handling, timeout with `AbortSignal.timeout()`. No axios.
- The `fetch` exception is an `eslint-disable-next-line no-restricted-syntax` comment with a reason above the call in `src/boot/api.ts`, not an override in `eslint.config.js` (the build checker reported the error despite the override; cause unknown, not reproduced).
- Possible later: receipt upload progress bar, using `XMLHttpRequest` for that call only.
- New package: `idb-keyval`. Fonts bundled: `@fontsource/plus-jakarta-sans`; Material Symbols Rounded from `@quasar/extras`. No Google Fonts or CDN.
- `docs/design/DESIGN.md` is the style source and tokens file; its values go into `quasar.variables.scss`. Stitch HTML is for looks only: no Tailwind, no copied markup. No screenshots.
- Tests: route guard test (`tests/guards.spec`). `vitest.config.ts` has the `@` alias. No Playwright. Run lint, vue-tsc, unit tests and the build.
- DDEV serves one address (`/api` to Laravel), so no dev proxy is expected.

## Part 1: approved files (`*` = no exact placement rule)

```text
NEW pwa/    src/boot/{api, auth}  src/platform/storage  src/router/guards*
            src/layouts/AuthLayout  src/pages/{TodayPage, OverviewPage}
            src/components/{ScreenState*, ConfirmDialog}  tests/guards.spec*
            src/composables/useVilla
            src/domains/identity/{api, queries, store, routes,
                types/{user, login*}, pages/LoginPage}
            src/domains/property/{api, queries, types/property}
CHANGE pwa/ package.json and lock  quasar.config  boot/i18n  router/{index, routes}
            layouts/MainLayout  pages/ErrorNotFound  stores/index (if needed)
            i18n/{index, en.json}  css/{app, quasar.variables}
            vitest.config (@ alias)  CLAUDE.md
REMOVE pwa/ pages/{IndexPage, SecondPage}  components/EssentialLink
            stores/example-store  assets/quasar-logo-vertical.svg  i18n/en-US/
```

`.claude/projects/` in the repo root is untracked and never part of the commit.

## Part 1: left out

User and owner screens, settings, money settings, dark mode, left menu, account menu. (CI, deploy and backups are part 2.)

## Noted for later

- Dark mode, its own step. Desktop frame colors from `manager_today_desktop_dark`: outside `#1B5E4A`, box `#111412` with side borders `#404944`, header `#191C1B`; login card to match.
- **Done (step 2 frontend base):** Desktop left menu: `AppDrawer.vue` is built with logo-hor + role label at top, nav items in the middle, and avatar row (initials + name + role) + logout icon button at bottom, 256px wide, shown above 1024px.
- **Resolved (step 2 frontend base, see `src/config/nav.ts`):** Manager/superuser: Today, Inbox, Calendar, Tasks, Villas. Staff: Today, Week. Owner: no tab bar.
- Password reset: its own small step before go-live (Laravel's built-in reset, outgoing mail, two endpoints, two screens, all tokens deleted after reset). Add to the roadmap.
- The Actions architecture rule must include `Property` actions once there are any.
- Before testing the app: all four logins must exist (3 users were seen on 4 Dec; not confirmed fixed).
- Mail delivery monitoring (canary mail) and a possible move from Brevo to Amazon SES.

## For /sync-context at the end of the feature

- Technical plan: spatie/laravel-permission is ^8.5, not v7; User and Account are not globally scoped; no audit_logs until the money step; login limits; `fetch` client; `fetch` lint exception as an inline comment; `useVilla` in `composables/`.
- Technical plan, part 2: 4.1 file list; D24 (CI contents, no Pest in CI, no pre-commit hook, no green check before deploy); D25 (staging in step 2, GitHub-started releases, SSH deploy key for the extractor instead of a token, backups). Update with the Decisions after approval above: `reinder` user, `.syncignore`, www-data scheduler and cache-command rules, seeding command, CSP values, backups on both environments with the B2 design, `brevo` mailer.
- Database schema: only the columns in use were created; no `revoked_at` on tokens; Role includes superuser.
- Roadmap: step 2 status; staging in step 2; password reset step. UX plan and DESIGN.md: login screen as above; desktop layout; normal-case buttons; input styling; confirm dialog.
- How tests seed: in `api/tests/TestCase.php` `setUp()` (the 5 Dec repo report says `AgapanthusSeeder` is not called there).
- New env keys: `VILLAOPS_ACCOUNT_NAME`, `VILLAOPS_PROPERTY_NAME`, and name, email, password for the four logins; `B2_*`, `MAIL_TO`, `BREVO_USERNAME`, `BREVO_PASSWORD`.
