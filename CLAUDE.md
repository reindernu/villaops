# VillaOps — Claude Code Rules

## Repo layout

```
villaops/
├── api/           Laravel 13 API (PHP 8.4, PostgreSQL 18)
├── pwa/           Quasar 2 PWA (TypeScript, Vite, Composition API, PWA mode)
├── docs/          Project documentation (never modify)
├── .ddev/         DDEV config (config.yaml, nginx_full/)
├── CLAUDE.md      This file
└── README.md      Local setup instructions
```

The app reaches the API only through `/api/v1`. No direct DB calls or HTTP calls from the PWA to anything other than `/api/v1`.

## All commands run inside the container

Always use `ddev exec` or `ddev composer` or `ddev npm`. Never run `composer`, `npm`, `php`, or `artisan` directly on the host.

```bash
ddev exec -d /var/www/html/api <command>   # API commands
ddev exec -d /var/www/html/pwa <command>   # PWA commands
ddev composer <args>                        # Composer (uses composer_root: api)
```

PWA build: `quasar build -m pwa` (called by `npm run build`); output: `pwa/dist/pwa/`.

## Git rules

- Never push to any remote.
- Commit only after explicit approval from Reinder.
- Always use explicit `git add <path>` — never `git add -A` or `git add .`.
- Never commit `.env` or `auth.json`.
- No `Co-Authored-By` lines.
- Never run `migrate:fresh`, `db:wipe`, or `truncate`.

## Test rules

- Never run the full Pest test suite yourself.
- Ask Reinder to run Pest before any commit that touches PHP, migrations, or the generated API client.
- Running `composer check` (Pint + Larastan + audit) is required before reporting any API task done.
- Running `npm run check` is required before reporting any PWA task done.

## Asking before acting

- Ask before creating any file not explicitly listed in the task.
- Ask if a database change is needed.
- Ask if anything outside the current task scope is needed.

## What is built (step 2)

- `app/Domains/Shared/` — BaseAction, BaseData, BelongsToAccount, CurrentAccount, ProblemDetails, ForceJson middleware, SharedServiceProvider, extensions + currencies migrations, CurrencySeeder
- `app/Domains/Identity/` — Account + User models, Role enum, LoginData, LoginAction, LogoutAction, MeQuery, UserResource, LoginResource, ResolveAccount middleware, AuthController, MeController, IdentityServiceProvider, accounts + users + personal_access_tokens + permission tables migrations, AccountFactory, UserFactory, RoleSeeder
- `app/Domains/Property/` — Property model, PropertyAccess enum, PropertiesQuery, PropertyPolicy, PropertyController, PropertyResource, PropertyServiceProvider, properties + property_user migrations, PropertyFactory
- `routes/api/v1.php` — POST /auth/login, POST /auth/logout, GET /me, GET /properties
- `config/villaops.php`, `config/permission.php`, `config/backup.php`
- `tests/Arch/ArchTest.php`, `tests/Policy/RoleMatrixTest.php`, `tests/Feature/AgapanthusSeederTest.php`
- `database/seeders/` — CurrencySeeder, RoleSeeder, AgapanthusSeeder

## CI

Two workflows run on GitHub Actions (free tier, within the free allowance):

- `.github/workflows/ci.yml` — triggers on push to `dev` and `main`; cancels superseded runs on the same branch. API job: PHP 8.4, `composer install`, `composer check` (Pint + Larastan + `composer audit`). PWA job: Node 24, `npm ci`, `npm run check`, `npm run build`. The private Composer package is fetched via the repo secret `EXTRACTOR_DEPLOY_KEY` (read-only SSH deploy key for `reindernu/laravel-data-extractor`).
- `.github/workflows/security-audit.yml` — triggers on pull requests and every Monday 09:00 UTC. Runs `composer audit --locked` and `npm audit --audit-level=critical`. No deploy key needed (audit reads the lock file without installing packages).

The workflows cannot run until `dev` or `main` is pushed to the remote.

## Deploy

Two `workflow_dispatch` workflows deploy the app manually from GitHub Actions:

- `.github/workflows/deploy-staging.yml` — allowed branches: `dev`, `feature/*`, `hotfix/*`
- `.github/workflows/deploy-production.yml` — allowed branches: `main`, `hotfix/*`

Each workflow rsyncs the source to the server and runs `deploy/release.sh` over SSH. The script builds the PWA on the server, installs Composer deps, runs migrations, and flips the symlink atomically. See `deploy/README.md` for one-time setup and operating procedures.

**Secret:** `DEPLOY_SSH_KEY` (SSH private key for the server as `reinder`)
**Variables:** `STAGING_HOST`, `PRODUCTION_HOST`

## What is NOT built yet

- Booking, Operations, Money domains
- `villaops:make-endpoint` generator
- `ReceiptReader` interface

See `api/CLAUDE.md` and `pwa/CLAUDE.md` for domain-specific rules.
