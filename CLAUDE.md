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

## What is NOT built yet

The structures named in the technical plan do not exist until a feature builds them:

- Domain folders (`app/Domains/`)
- Models, Actions, DTOs, Queries, Resources, Policies
- Controllers and middleware
- Routes (`routes/api/v1.php`)
- `BaseAction`, `BaseData`, `CoreServiceProvider`
- `config/villaops.php`
- Arch tests in `tests/Arch/`
- Any seeder beyond `DatabaseSeeder`

See `api/CLAUDE.md` and `pwa/CLAUDE.md` for domain-specific rules.
