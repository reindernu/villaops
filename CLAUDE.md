# Jalan Tikus: Claude Code rules

Self-guided Bali exploration kit: a printed kit plus a quiet web app. Waypoints with a recommended order, no fixed route. Separate app, linked to the Bali Compass platform only for selling.
Laravel 13 API in `api/` (PHP 8.4, PostgreSQL 18 + PostGIS). Frontend: Quasar 2 PWA in pwa/ (Vue 3, TypeScript, Pinia, Vue Query, vue-i18n). Admin: Filament. DDEV.
Read `docs/architecture.md` before changing structure. It is binding.

## Rules

- Never guess: read the code first, write "unknown" if unsure.
- Do only what is asked. No extra abstractions, refactoring, audits or gold-plating.
- Ask before creating any file not listed in the task, before any database change, and before anything outside the task scope.
- Folder, domain and pattern names come from `docs/architecture.md`. Never invent, rename or pluralise one.
- Check existing packages before writing custom code.
- Fix the root cause, not the single symptom. After two failed fixes, stop and say so.
- "Verified" means actually observed (output, DOM, response). Code reasoning is "not verified".
- Report: met / not met / not verified. Max 8 lines.

## Jalan Tikus specifics

- The app is silent while riding: no background tracking, no turn-by-turn, no push while moving. Navigation is in Google Maps or Waze.
- Rider content is private by default. Shared items never expose an exact location.
- Filament may write pure content models directly. Anything with business rules (moderation, kit codes, rider-created items) goes through an Action.
- Filament tests: Livewire/Pest tests. No Playwright unless Reinder asks.
- Environments: staging `jalan-tikus-staging.balicompass.net`, production `jalan-tikus.balicompass.net`, each with its own database.

## All commands run inside DDEV

```bash
ddev exec -d /var/www/html/api <command>   # artisan, pest, composer scripts
ddev composer <args>                        # composer_root: api
ddev exec -d /var/www/html/pwa <command>   # pwa variant
```

Never run composer, npm, php or artisan directly on the host.

## Git

- Never work on `main` or `dev`. New work: `feature/*` or `hotfix/*` from `dev`.
- Commit only after Reinder approves. Explicit `git add <path>`, never `-A` or `.`.
- No `Co-Authored-By` lines. Never push. Never commit `.env` or `auth.json`.
- Never run `migrate:fresh`, `db:wipe` or `truncate`.

## Tests and checks

- Never run the full Pest suite. Run the test files you touched; ask Reinder to run the suite before a commit that touches PHP or migrations.
- API task done: `ddev exec -d /var/www/html/api composer check` (Pint, Larastan, audit) passes.
- Frontend task done: `npm run check` passes (see the frontend CLAUDE.md).
- No new PHPStan ignores or baseline entries without approval.
- Run the guard agents on the diff before proposing a commit: scope-guard always, domain-guard for PHP, controller-guard for controllers.

## Where things are

- `api/CLAUDE.md`: backend contracts.
- `pwa/CLAUDE.md`: frontend rules.
- `deploy/README.md`: deploy, rollback, failed release.
- `docs/`: product docs (Overview, Expeditions, Pilot), Technical plan, Database schema, Step-by-step build plan. What is built: the status lines in the build plan.
