# VillaOps: Claude Code rules

Villa operations and money app. Multi-property, account-scoped.
Laravel 13 API in `api/` (PHP 8.4, PostgreSQL 18). Frontend: Quasar 2 PWA in `pwa/` (TypeScript, Composition API). DDEV.
Read `docs/architecture.md` before changing structure. It is binding (project-kit standard).

## Repo layout

```
villaops/
├── api/           Laravel 13 API
├── pwa/           Quasar 2 PWA
├── docs/          Project documentation (architecture.md = project-kit standard)
├── deploy/        release.sh, nginx and supervisor files, README.md
├── .ddev/         DDEV config
├── .claude/       settings.json, commands (merge, sync-context), agents (guards)
└── CLAUDE.md      This file
```

The PWA reaches the API only through `/api/v1`. No direct DB calls, no HTTP calls to anything else.

## Rules

- Never guess: read the code first, write "unknown" if unsure.
- Do only what is asked. No extra abstractions, refactoring, audits or gold-plating.
- Ask before creating any file not listed in the task, before any database change, and before anything outside the task scope.
- Folder, domain and pattern names come from `docs/architecture.md`. Never invent, rename or pluralise one.
- Check existing packages before writing custom code.
- Fix the root cause, not the single symptom. After two failed fixes, stop and say so.
- "Verified" means actually observed (output, DOM, response). Code reasoning is "not verified".
- Report: met / not met / not verified. Max 8 lines.
- `docs/` is changed only through `/sync-context`, after Reinder approves each item.

## All commands run inside DDEV

```bash
ddev exec -d /var/www/html/api <command>   # artisan, pest, composer scripts
ddev exec -d /var/www/html/pwa <command>   # PWA commands
ddev composer <args>                        # composer_root: api
```

Never run composer, npm, php or artisan directly on the host.
PWA build: `quasar build -m pwa` (called by `npm run build`); output `pwa/dist/pwa/`.

## Git

- Never work on `main` or `dev`. New work: `feature/*` or `hotfix/*` from `dev`.
- Never push. Commit only after explicit approval from Reinder.
- Explicit `git add <path>`, never `-A` or `.`.
- No `Co-Authored-By` lines. Never commit `.env` or `auth.json`.
- Never run `migrate:fresh`, `db:wipe` or `truncate`.

## Tests and checks

- Never run the full Pest suite. Run the test files you touched; ask Reinder to run the suite before a commit that touches PHP, migrations or the generated API client.
- API task done: `ddev exec -d /var/www/html/api composer check` (Pint, Larastan, audit) passes.
- PWA task done: `npm run check` passes.
- No new PHPStan ignores or baseline entries without approval.
- Run the guard agents on the diff before proposing a commit: scope-guard always, domain-guard for PHP, controller-guard for controllers.

## VillaOps specifics

- Account scoping: `BelongsToAccount` and `CurrentAccount` (Shared), `ResolveAccount` middleware (Identity). Every account-owned model uses the trait. Never query across accounts without an explicit reason approved by Reinder.
- Property access: `PropertyAccess` enum and `PropertyPolicy`.
- Money is integer minor units plus currency. Money, booking and ledger code always gets tests.
- Private Composer package `reindernu/laravel-data-extractor` (CI secret `EXTRACTOR_DEPLOY_KEY`).

## Bruno API collection

`bruno/` at repo root. Every new or changed API endpoint gets its Bruno request in `bruno/<domain>/` in the same commit. Secrets (credentials, tokens) go only in `bruno/.env` (gitignored); never in committed files.

## Where things are

- `api/CLAUDE.md`: backend contracts.
- `pwa/CLAUDE.md`: frontend rules.
- `deploy/README.md`: deploy, rollback, failed release.
- `docs/01_overview.md`: what is built and what is not.
