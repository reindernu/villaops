# VillaOps: Technical Plan

> **Changed 27 Dec 2026 (domain and cost renames).** Domain `Money` renamed to `Finance` throughout. Tables: `cost_categories` → `expense_categories`, `cost_items` → `expense_presets`, `cost_templates` → `recurring_expenses`. Classes: `CostCategory` → `ExpenseCategory`, `CostItem` → `ExpensePreset`, `CostTemplate` → `RecurringExpense`. Columns: `cost_item_id` → `expense_preset_id`, `template_id` → `recurring_expense_id`, `default_cost_category_id` → `default_expense_category_id`. Expense `source` value `cost_item` → `preset`. Sections 3.1, 5, 6, 8, 9 updated.
>
> **Changed 27 Dec 2026 (navigation, DevSeeder, recurring task window).** Section 5: DevSeeder added under Booking/Database/Seeders. Section 6: AppFab.vue, AppUserMenu.vue, ErrorPage.vue added to components; shared/initials.ts added to domains; money/ marked "later (step 4 Expenses and after)". D18: recurring task materialisation window updated from 4 weeks to 3 months.
>
> **Changed 24 Dec 2026 (income month rule, IncomeRules location).** D10: OTA income counts in the check-out month; the rule lives only in `Booking/Services/IncomeRules` so it can later switch to payout date without touching other code. Direct-booking income date is open.
>
> **Changed 9 Dec 2026 (CI, deploy and backups).** Step 2 Part 2 built and merged: four GitHub Actions workflows (`ci.yml`, `security-audit.yml`, `deploy-staging.yml`, `deploy-production.yml`), rsync deploy with `deploy/release.sh`, `spatie/laravel-backup` to Backblaze B2. D24 updated: `lefthook` is not installed; no pre-commit hook; CI uses `ci.yml` and `security-audit.yml` (not `api.yml`/`pwa.yml`). D25 updated: environments (staging and production on the same VPS), build on the server, SSH deploy key for the extractor, actual backup schedule and retention. D26: actual CSP string. Section 4.1: folder tree updated to match what was built.
>
> **Changed 5 Dec 2026 (owner-paid costs, corrections).** New decision D32: expenses with `paid_by = owner` post no ledger entry and are invisible to the owner login; superuser-only (section 7, section 10). D8: `spatie/laravel-permission` corrected to `^8.5` (not v7); `User` and `Account` are not wrapped in the `BelongsToAccount` global scope. D22: `audit_logs` is not migrated until step 4 (Expenses). D24: the fetch exception is an inline `// eslint-disable-next-line` comment in `src/boot/api.ts`. D26: specific login rate limits added.
>
> **Changed 3 Dec 2026 (logins and design files).** All roles (superuser, manager, staff, owner) log in with email and password. Magic-link and PIN login removed from Identity Actions and the PWA identity domain. `docs/design/` holds `DESIGN.md` (style guide and design tokens) and `stitch/` (HTML, for looks only); no screenshots and no separate tokens file. D7, D19, D26, section 4.1 and section 5 updated.
>
> **Changed 3 Dec 2026 (domain layout and logins).** Domains are now `Shared`, `Identity`, `Property`, `Booking`, `Operations` and `Money`; they replace `Core`, `Costs`, `Ledger` and `Statements`. Each domain holds its own files, including routes, migrations, factories and seeders (3.1, 4.1, 5). Migrations use normal Laravel timestamp names. The PWA mirrors the domains in `src/domains/`, with types per domain (3.3, 6). Visual design comes from Google Stitch in `docs/design/`, for looks only (D19). Logins are needed for superuser, manager, staff and owner (D7, D8). Device tokens and the request flow are unchanged. Decisions 3 and 25 to 31 in section 10 are closed: package roles only, a superuser, staff logins now, tests inside domains. These are design rules; existing code is unverified.
>
> **Changed 3 Dec 2026 (OpenAPI and DTOs).** OpenAPI stays later, as in D6 (open decision 15 closed): until about 10 endpoints exist, hand-written TypeScript types plus Pest shape tests. DTO contract: `rules()` is `public static` and `BaseData` declares it abstract (3.3, section 8). D5 and D6 now record the Bali Compass evidence for a small Scramble extension that reads DTO rules. `spatie/laravel-data` is closed, not deferred (D5, open decision 2). Extractor vendor name is `reindernu` (open decision 20 closed), installed through a `git` Composer repository entry. Nothing is built yet, so these are design rules, not findings about existing code.
>
> **Changed 2 Dec 2026 (skeleton decisions).** PostgreSQL 18. Packages added to the stack: `spatie/laravel-permission` (D8), `spatie/laravel-translatable` and `sentry/sentry-laravel` (installed, not wired). `composer check` no longer runs Pest (D24, open decision 17 closed). Languages: English only, `id` ready (open decision 16 closed). The first skeleton leaves out CI workflows, `lefthook`, `deploy/`, `BaseAction`, `BaseData` and all domain code (4.1). `.env.example` holds DDEV defaults; `.env` holds the real local values and is never committed (4.1).
>
> **Changed 2 Dec 2026 (validation).** FormRequests dropped: field rules now live in one place, the DTO's `rules()`, built through `BaseData::fromRequest()` (D5). Added: DTO contract and controller contract (one controller per resource, four steps per method), new enforcement rows and Resource shape tests (3.3, D23), the hand-written TypeScript types convention (D6), and the considered-and-not-chosen record for routes that point straight at Action classes (D28). Section 8 and the open decisions are updated. `spatie/laravel-data` was deferred at that time (closed 3 Dec 2026). Nothing is built yet, so these are design rules, not findings about existing code.
>
> **Changed 2 Dec 2026.** Action contract added (3.3), decision D28 added, D4 wording and `api/CLAUDE.md` essentials (section 8) updated: Actions expose one public `handle()` method, know nothing about HTTP, and run their transaction and audit hook inside `handle()`, so the `lorisleiva/laravel-actions` package can be added later one Action at a time without a big refactor. The package is not installed. Nothing is built yet, so this is a design rule, not a finding about existing code.
>
> **Changed 1 Dec 2026.** One `villaops` repository with `api/` and `pwa/` replaces `villaops-api` and `villaops-app`; one web address; the existing Hostinger VPS without Forge or Ploi; receipts and PDFs on local disk with backups to Backblaze; everything free (no paid model, no CDN); starting folder structure added (section 4.1).
>
> **Changed 29 Nov 2026.** Aligned with the roadmap (MVP replaces the management company's Google Sheet for Villa Agapanthus), the money model and the Laravel Extractor design. Main changes: a separate extractor repository (`laravel-data-extractor`); PostgreSQL settled (D1 closed); receipt extraction through the extractor package behind a receipt-reader interface; monthly Booking.com payout CSV import is the source of income; iCal is calendar only and posts no money; DomPDF for the auto-generated invoice PDF; website API, Redis, web push, WhatsApp, offline queue, OpenAPI generators and staging are out of the MVP. Multi-villa and SaaS stay in the data model only. Items marked **(MVP)** or **(later, stage X)** follow the roadmap's stages A to D.

Scope: stack, architecture, repository and file structure, and the technical decisions behind them, with the reasoning and what would make us revisit each one. Companion documents: `villaops_business_plan_v2.md`, `villaops-ux-ui-plan.md`, `villaops-flows-*.md`.

Versions: the business plan names Laravel 13 and PHP 8.4. Package choices below are recommendations from general knowledge; confirm current releases, maintenance status and compatibility before pinning anything.

---

## 1. Constraints that drive the design

| Constraint | Consequence |
|---|---|
| Solo developer plus Claude Code | Few moving parts, strong conventions, strict automated checks, boring technology |
| Everything must work well on a phone | Standalone mobile-first Vue app, not an admin generator |
| Filament and Livewire were rejected for the admin | API-first: the API is the product, the UI is one client |
| Money and bookings must be correct | One write path, immutable ledger, transactions, locked periods, heavy tests |
| Poor connectivity in villas | Idempotent writes and a retry button in the MVP; an offline write queue only when a real failure shows up |
| Built for one villa first (Agapanthus), many villas and SaaS later | Single deployment now, but every table scoped by account and property from day one, and every per-villa value is a setting, not a constant |
| The management company is the main user; the owner reads only | Manager role does all input; owner role is read-only |
| Income arrives as the monthly Booking.com reservation statements overview CSV (Airbnb later) | A CSV import with preview, matching and dedupe is the only path for OTA money; iCal never posts money |
| Everything free | No channel manager, no paid SaaS, no paid server tool; free tiers or self-hosted only, on the VPS you already have |
| Website calendar is Laravel + Livewire | Public API is **out of the MVP** (stage B); the rare direct booking is entered by hand |

---

## 2. Stack summary

| Layer | Choice |
|---|---|
| Language and framework | PHP 8.4, Laravel (13 per plan) |
| Database | PostgreSQL 18 (settled, see D1) |
| Cache, queue, locks | Database queue and cache driver in the MVP; Redis later, when volume justifies it |
| Auth | Laravel Sanctum, per-device personal access tokens without role abilities, 90-day lifetime |
| Validation and input | DTO-owned rules: one readonly DTO per input with `rules()`, built by `BaseData::fromRequest()`; no FormRequests (D5) |
| API contract | MVP: hand-written TypeScript types in the app's domain folders, one file per Resource, pinned by a Pest shape test. Later (after about 10 endpoints): response types generated from the Resources through OpenAPI (Scramble); input types stay hand-written unless the request-body bridge works (D5, D6) |
| Files | Spatie MediaLibrary on a private local disk on the VPS |
| Roles | `spatie/laravel-permission` (D8) |
| Translated data | `spatie/laravel-translatable` |
| Receipt extraction | `reindernu/laravel-data-extractor` (own Composer package, private repo), behind a `ReceiptReader` interface in Finance |
| Payout import | CSV import per OTA mapping (Booking.com first, Airbnb later) with preview, matching and dedupe |
| PDFs | DomPDF in the MVP; Browsershot only if DomPDF falls short |
| Notifications | Later (with the staff app): notification abstraction with an outbox, Web Push (VAPID), WhatsApp Cloud API as fallback. MVP: none, the manager checks the app |
| Calendar sync | iCal parser library, inbound only in the MVP, for the calendar and later staff planning; outbound feeds later |
| Frontend | Vue 3, TypeScript, Quasar CLI (Vite), Pinia, Vue Router |
| Data fetching | TanStack Vue Query over a small typed client |
| Offline | Quasar PWA mode; offline write queue (Dexie) deferred until a real failure shows up |
| Charts | Chart.js (via vue-chartjs) or ECharts |
| Testing | Pest (including architecture tests), Vitest, Playwright |
| Quality | API: Laravel Pint, Larastan with deprecation rules, Pest arch tests, `composer audit`. App: ESLint, Prettier, Stylelint, `vue-tsc`, `npm audit`. Both: GitHub Actions within the free allowance (see D24) |
| Hosting | Existing Hostinger VPS, managed by hand; one web address, Nginx serves the PWA and passes `/api` to Laravel |
| Ops | Laravel logs, `sentry/sentry-laravel` (installed, not wired, D25), backups to Backblaze, free uptime monitoring |

---

## 3. System architecture

```
                    Laravel API  (/api/v1)   [villaops/api]
       Actions + DTOs, policies at the boundary, one write door
   Shared | Identity | Property | Booking | Operations | Finance
        |            |              |            |
     PostgreSQL   Local disk    Queue workers (database driver) + scheduler
                                                  |
              iCal import (calendar only), payout CSV import,
              receipt extraction job, recurring costs, invoice PDF
                                  |
   +------------------+-----------+-------------+------------------+
   |                  |                         |                  |
 Vue + Quasar PWA   Booking.com payout CSV    Booking.com iCal     laravel-data-extractor
 [villaops/pwa]     (Airbnb later), uploaded  in (dates only,      (Composer package,
 manager (input),   by the manager            no money)            via ReceiptReader)
 owner (read-only)                                                 -> Groq / Gemini / Ollama

 Backups: database and files -> Backblaze.
 Later: staff screens (stage C), website public API (stage B), outbound iCal, notifications.
```

### 3.1 Dependency rule between domains

```
Finance -> Operations -> Property -> Identity -> Shared
  \----> Booking ----> Property
```

| Domain | Holds |
|---|---|
| `Shared` | Only what several domains really use: base classes, value objects, scoping traits, common middleware, currencies |
| `Identity` | Accounts, users, roles, login, basic personal details. There is no separate Profile domain |
| `Property` | Villas, villa access, owners, rates |
| `Booking` | Reservations, availability, guests, iCal, statement imports (Booking.com reservation statements overview CSV) |
| `Operations` | Cleaning and maintenance: tasks and scheduling (later, stage C) |
| `Finance` | Income, expenses, receipts, ledger, statements |

- Lower layers never import higher ones. **Booking imports nothing from Finance or Operations.**
- A higher domain may call a lower one directly, in the same transaction.
- Where a lower layer must trigger something above it, it dispatches an event (for example `BookingConfirmed`), and the higher domain listens.
- Normal Eloquent relations and foreign keys across domains are allowed, pointing downwards.
- Operations is independent of Booking. Its `BookingTaskGenerator` is a listener that can be removed without breaking it.
- Costs, ledger and statements are one domain now, so there is no enforced boundary between them.
- Domains organise the code. They are not plug-and-play packages.
- Enforced by Pest architecture tests, not by convention.

### 3.2 Single write door

```
Request -> Controller (Policy) -> DTO::fromRequest (validation) -> Action -> DB transaction
                                                                  \-> events, ledger entries, audit log
```

| Layer | Responsibility | Why here |
|---|---|---|
| Policy | Who may do this | Checked once, at the API boundary |
| DTO | Is the input well formed | Field rules live in one place, `rules()`, and every caller can reuse them |
| Action | What is valid, whoever calls it | Locked periods, overlap checks and ledger entries stay correct even for jobs and scripts |
| Database | Last line of defense | Constraints and immutability protect against bugs in the layers above |

Models are not written to anywhere outside Actions (arch-tested). Every Action takes an explicit actor for the audit trail. Section 3.3 defines the uniform shape that applies to every endpoint.

### 3.3 One shape for every endpoint

Every endpoint has the same shape, whether it is a booking promotion or a vendor rename. The **weight** inside the shape varies (a three-line Action versus a 60-line Action), but the **structure** never does. This is what keeps the code findable: you never have to ask "is this one of the simple ones that works differently?"

```
Write:  Route -> Controller -> DTO::fromRequest (validates) -> Action -> Model / events
                       |            (Policy checked at the boundary)
                       \-> Resource (response)

Read:   Route -> Controller -> Query class -> Resource
```

#### Where to find what

All paths are inside the domain, `api/app/Domains/<Domain>/`.

| Looking for | It is in |
|---|---|
| Who may do this | Policy |
| Input validation (field rules) and the typed input | DTO (`DataTransferObjects/`): `rules()` plus `fromRequest()` |
| A business rule, or any write | Action (`Actions/`) |
| A list, a filter or a read | Query class (`Queries/`) |
| The response shape | Resource (`Http/Resources/V1/`) |
| A side effect in response to something | Listener or Job |
| A data rule that must never be broken | Migration (`Database/Migrations/`) or database constraint |
| The route and its middleware | `routes.php`, included from `api/routes/api/v1.php` |

#### Rules

1. **Controllers contain no logic.** They check the Policy, build the DTO with `fromRequest()`, call one Action or one Query, and return a Resource. They never validate themselves. No queries, no `DB` facade, no model writes, no conditionals about business state.
2. **All writes live in Actions**, even trivial ones. Renaming a vendor is a three-line Action in the same folder as the 60-line booking promotion.
3. **All reads live in Query classes.** Query classes may use Eloquent and must not cause side effects. Resources never run queries.
4. **Policies answer only "who"**, Actions answer "what is valid", DTOs answer "is the input well formed". No business rule hides in a DTO, a Resource or a Policy.
5. **Side effects go through events, listeners and jobs**, not through ad hoc calls from controllers.
6. **No exceptions by resource.** Master data (vendors, categories, task types, rate plans) follows the same shape as bookings and the ledger.

#### Action contract (keeps the `laravel-actions` package an easy later step, D28)

1. **One public method: `handle()`**, taking the DTO and the explicit actor. No `__invoke`, no other public methods.
2. **`handle()` and everything it calls know nothing about HTTP**: no `Request`, no response, no session, no `auth()` or `Auth` facade. The actor arrives as an argument.
3. **The transaction, actor and audit hook run inside `handle()`**, through a helper on `BaseAction` (for example `$this->atomic(fn () => ...)`), never in a method that wraps `handle()` from outside. Reason: the package, if added later, calls `handle()` directly (D28), so anything outside it would be skipped.
4. **Validation and authorization stay at the boundary** (DTO `rules()` and Policy, called from the controller). `handle()` receives only the validated, typed DTO and enforces business rules.
5. **Every other entry point calls the same `handle()`**: jobs, commands and listeners are thin wrappers. No second code path for the same operation.
6. **No package traits (`AsAction`) in the code until the revisit trigger in D28 is met.**

#### DTO contract (one place for field rules, D5)

1. **One DTO per input**: `final`, readonly, constructor-promoted properties, extending `BaseData`.
2. **`rules()` is the only place field rules exist** for that input. No FormRequests, no inline `validate()`, no rules in Actions or controllers. `rules()` is `public static`, returns an array, and uses no request, user or database state. `BaseData` declares it as `abstract public static function rules(): array`, so a DTO without a static `rules()` fails to load. Reason: the OpenAPI extension (D6) calls `$dtoClass::rules()` without building an object.
3. **`fromRequest(Request)`** validates against `rules()` and builds the DTO. A failure throws `ValidationException` (422) before any object exists.
4. **`fromArray(array)`** validates against the same `rules()`, for callers that are not HTTP: jobs, payout CSV rows, extractor output, and an admin panel if one is added later.
5. **`validateSubset(array)`** serves PATCH: only the keys that were sent are checked, `required` is ignored, and an absent key stays different from an explicit `null`.
6. **Hydration by reflection** into the constructor, so readonly properties work. No `new static()` plus property assignment.
7. **A DTO holds no Eloquent, no business rules and no HTTP types** beyond `fromRequest(Request)`. Business rules stay in the Action.

#### Controller contract (keeps the `laravel-actions` package an easy later step, D28)

1. **One controller per resource**, with a method per endpoint (`store`, `confirm`, `cancel`), not one controller per endpoint. The API still needs an HTTP entry class even though the app is a separate SPA.
2. **Every method does exactly four things, in this order:** check the Policy; `Dto::fromRequest($request)`; call one Action's `handle($dto, $actor)` or one Query; return a Resource.
3. **Actions are injected** (method or constructor injection), never called through static helpers.
4. **Routes live in the domain's `routes.php`**, included from `routes/api/v1.php`, so repointing one route to an Action class (the D28 conversion) is a one-line change.
5. **Converting later** means moving those four steps into the Action's `asController()` and deleting the controller method. The DTO and `handle()` do not change.

#### What keeps the shape cheap

- **Base classes (in `Shared`):** `BaseAction` (a helper that runs a closure in a transaction with the explicit actor and audit hook, called from inside `handle()`; see Action contract rule 3), `BaseData` (DTO base) and a small `BaseCrudAction` for plain master-data resources, so a simple Action is a few lines.
- **A generator (later, after about 10 endpoints):** `php artisan villaops:make-endpoint <Domain> <Resource>` creates the DTO, Action, Query, Resource, Policy, route entry and a test skeleton in one run, from custom stubs. It is built once a hand-written pattern exists to copy; in the MVP the first endpoints are written by hand in the same shape.
- **A written map:** the table above lives in `api/CLAUDE.md`, so Claude Code puts new code in the same place every time.

#### Enforcement

| Rule | How it is enforced |
|---|---|
| Controllers hold no logic and do not use the `DB` facade or the query builder | Pest architecture test on the controller namespaces |
| Controllers depend only on the HTTP request, DTOs, Actions, Queries, Policies and Resources | Pest architecture test |
| Actions and Queries live in the expected namespaces and are final classes with a single public entry point | Pest architecture test |
| Actions import nothing from `Illuminate\Http`, `Illuminate\Support\Facades\Auth` or the session | Pest architecture test on the Actions namespaces (Action contract, rule 2) |
| No `save`, `create`, `update`, `delete` or mass-assignment calls on domain models outside Actions (plus factories, seeders and tests) | A PHPStan disallowed-calls rule, for example the `spaze/phpstan-disallowed-calls` package. Pest arch tests check dependencies, not method calls, so verify the package's current options before relying on it. |
| Resources run no queries | Review plus a test that counts queries on the endpoint |
| No FormRequest classes; controllers build DTOs only through `fromRequest()` | Pest architecture test (no class extends `FormRequest`; controllers do not use the `Validator` facade) |
| Controllers never call `$request->validate()` or `validate()` | The same PHPStan disallowed-calls rule as above |
| Every Resource has a shape test, and its TypeScript type file changes in the same change | Pest `AssertableJson` shape test per Resource; rule in the root `CLAUDE.md` |

The architecture tests are what keep this honest: a controller with logic cannot merge, because CI fails. See D27 for the reasoning.

Later: the Actions architecture tests must include the Property domain once it has Actions.

#### Frontend equivalent

| Looking for | It is in |
|---|---|
| A screen bound to a route | `domains/<domain>/pages/`; `pages/` only for screens that combine domains (Today, Overview) and 404 |
| Reusable UI | `domains/<domain>/` first; `components/` once a second domain uses it |
| Server data and mutations | `domains/<domain>/queries.ts` (Vue Query hooks) |
| A domain's API calls and types | `domains/<domain>/api.ts` and `domains/<domain>/types/` |
| The API client itself | `boot/api.ts`, one typed client for the whole app |
| Shared client-side behaviour | `composables/` |
| App state such as the session | A Pinia store in the owning domain (`domains/identity/store.ts`) |
| Statuses, navigation, categories | `config/` |
| Colors and spacing | `css/quasar.variables.scss` |

A page never calls the API directly and never holds business rules; it uses a query hook and renders.

---

## 4. Repositories

| Repo | Contents |
|---|---|
| `laravel-data-extractor` | Built first (roadmap step 0). Composer package `reindernu/laravel-data-extractor` plus a test bench in `workbench/`: profiles (receipt, menu, event), providers (Groq, Gemini, Ollama) behind `ExtractionProvider`, image preparation, result cache, test set and `extractor:score`. Private at first. See the Laravel Extractor technical design. |
| `villaops` | `api/`: Laravel app, all domains, tests; requires the extractor package through Composer (private GitHub repo). `pwa/`: Quasar PWA; manager and owner screens in the MVP, staff screens at stage C. `docs/`: the planning documents and the design. |
| `website` (existing) | Your Laravel + Livewire site. Not connected in the MVP; consumes the public API from stage B |

**Why one repo for the API and app (changed 1 Dec):** you build with Claude Code, and one repo lets it see both sides of a feature, so an endpoint and its screen can change together. One prompt may cover both folders, API first. The two stay separate projects: the app talks to Laravel only through `/api/v1` and shares no code with it.

**Rejected:** two repos (every feature split over two sessions, kept in step by hand); the Vue app inside Laravel's Vite setup (it would use Quasar's Vite plugin instead of the Quasar CLI, losing its built-in PWA and Capacitor modes); Inertia (see D2).

**The extractor stays separate** because it is a standalone package that other apps (restaurant menus later) reuse.

### 4.1 Starting structure (`villaops`, roadmap step 2)

These are the folders and files of roadmap step 2. Feature folders and classes are added when the feature is built (sections 5 and 6 are the full map); no empty folders in advance. Items marked `(gen)` come from the Laravel or Quasar installer, whose exact file names depend on the installed version, so the installer wins over this list.

**First skeleton (2 Dec 2026) leaves out:** `BaseAction`, `BaseData`, the domain folders, middleware, models and domain code. Everything else above is added when its step is built. `.env.example` holds DDEV defaults and empty secrets; `api/.env` holds the real local values (generated `APP_KEY`) and is never committed or synced.

```
villaops/
├── .github/workflows/
│   ├── ci.yml                   API (composer check, Pest) and PWA (check, build) on all branch pushes
│   ├── security-audit.yml       composer audit + npm audit on PRs and every Monday 09:00 UTC
│   ├── deploy-staging.yml       workflow_dispatch from dev, feature/*, hotfix/*
│   └── deploy-production.yml    workflow_dispatch from main, hotfix/*
├── .ddev/                       config.yaml, nginx_full/nginx-site.conf (one address: /api to Laravel, the rest to Quasar)
├── .editorconfig
├── .syncignore                  rsync excludes for deploy
├── .gitignore                   .env, vendor/, node_modules/, build output, logs, sqlite files, auth.json
├── CLAUDE.md                    repo layout, shared rules, where to look
├── README.md                    local setup and commands
├── docs/                        copies of the project docs; business plan v1 is never copied
│   ├── design/                  DESIGN.md (style guide and design tokens), stitch/ (HTML, for looks only)
│   ├── villaops-technical-plan.md
│   ├── villaops-database-schema.md
│   ├── villaops-environments.md
│   ├── villaops-step2-spec.md
│   ├── villaops-ux-ui-plan.md
│   ├── villaops-flows-manager.md
│   ├── villaops-flows-owner.md
│   ├── villaops_business_plan_v2.md
│   ├── VillaOps roadmap MVP that replaces the Google Sheet.md
│   └── extractor-json-vs-schema.md
├── deploy/
│   ├── README.md                one-time setup and operating procedures, including backup restore
│   ├── nginx/                   Nginx config examples
│   └── release.sh               rsync + migrate + symlink flip, run over SSH by the deploy workflows
│
├── api/                         a normal Laravel project
│   ├── CLAUDE.md                section 8, API
│   ├── .env.example             DDEV defaults, empty secrets (real values live in the ignored .env)
│   ├── artisan                  (gen)
│   ├── composer.json            (gen, then edited)
│   ├── composer.lock            (gen)
│   ├── phpunit.xml              (gen, set to PostgreSQL)
│   ├── pint.json                D24
│   ├── phpstan.neon             D24
│   ├── app/
│   │   ├── Domains/
│   │   │   ├── Shared/          base classes, scoping, common middleware, currencies
│   │   │   ├── Identity/        accounts, users, roles, login
│   │   │   └── Property/        villas and villa access
│   │   └── Providers/           AppServiceProvider (gen)
│   ├── bootstrap/               (gen; registers the v1 routes and the domain providers)
│   ├── config/                  (gen); villaops.php, permission.php, backup.php
│   ├── database/
│   │   ├── migrations/          (gen) framework tables only
│   │   └── seeders/             DatabaseSeeder (gen), AgapanthusSeeder
│   ├── public/                  (gen) web root for /api
│   ├── routes/
│   │   ├── api/v1.php           includes each domain's routes.php
│   │   ├── console.php          (gen)
│   │   └── web.php              (gen)
│   ├── storage/                 (gen) private uploads live here, outside public/
│   └── tests/                   cross-domain tests only; domain tests live in tests/Domains/<Domain>/
│       ├── Arch/
│       ├── Feature/
│       ├── Policy/
│       ├── Unit/
│       ├── Pest.php
│       └── TestCase.php         (gen)
│
└── pwa/                         a Quasar CLI project (TypeScript, PWA mode)
    ├── CLAUDE.md                section 8, app
    ├── package.json             (gen, then edited)
    ├── package-lock.json        (gen)
    ├── quasar.config.ts         (gen; no dev proxy — DDEV routes /api at the Nginx level)
    ├── tsconfig.json            (gen)
    ├── index.html               (gen)
    ├── eslint.config.js         D24
    ├── .prettierrc              D24
    ├── .stylelintrc.json        D24
    ├── vitest.config.ts
    ├── public/                  (gen) icons
    ├── src-pwa/                 (gen by PWA mode) service worker and manifest
    ├── tests/
    │   ├── guards.spec.ts
    │   └── storage.spec.ts
    └── src/
        ├── App.vue              (gen)
        ├── boot/                api client, auth, i18n
        ├── composables/         useVilla
        ├── stores/              Pinia setup only
        ├── platform/            storage.ts (IndexedDB via idb-keyval)
        ├── components/          ScreenState.vue, ConfirmDialog.vue
        ├── layouts/             MainLayout.vue, AuthLayout.vue
        ├── router/              index.ts, routes.ts, role guards
        ├── pages/               TodayPage.vue, OverviewPage.vue, 404
        ├── domains/
        │   ├── identity/        api.ts, queries.ts, store.ts, routes.ts, types/, pages/LoginPage.vue
        │   └── property/        api.ts, queries.ts, types/
        ├── i18n/                index.ts, en.json, id.json (empty)
        └── css/                 app.scss, quasar.variables.scss
```

Added at first deploy: `spatie/laravel-backup` with its config in `api/config/`.

---

## 5. Backend file structure (`villaops/api`)

The full map, filled in as features are built.

```
api/
├── app/
│   ├── Domains/                   every domain has the same layout; folders are created only when used:
│   │   │                          Models, Enums, Actions, Queries, DataTransferObjects, Policies, Events, Listeners, Jobs,
│   │   │                          Http (Controllers, Middleware, Resources/V1), Providers,
│   │   │                          Database (Migrations, Factories, Seeders), routes.php; see 3.3
│   │   ├── Shared/
│   │   │   ├── Actions/           BaseAction (transaction, actor, audit helper called inside handle()), BaseCrudAction for master data
│   │   │   ├── DataTransferObjects/   BaseData
│   │   │   ├── Support/           Money, DateRange, account and property scoping traits
│   │   │   ├── Http/Middleware/   ForceJson, IdempotencyKey
│   │   │   ├── Console/           villaops:make-endpoint generator (later)
│   │   │   ├── Notifications/     later, with the staff app: channels (Web Push, WhatsApp) and outbox
│   │   │   └── Database/          currencies
│   │   ├── Identity/
│   │   │   ├── Models/            Account, User, NotificationPreference and PushSubscription (later)
│   │   │   ├── Enums/             Role
│   │   │   ├── Actions/           Login, Logout (device-token management later)
│   │   │   └── Http/              auth controllers, ResolveAccount middleware
│   │   ├── Property/
│   │   │   ├── Models/            Property, Owner, RatePlan (later, stage B)
│   │   │   ├── Actions/           SetRatePlan (later, stage B)
│   │   │   └── Console/           villaops:add-villa (seed command until the stage B screen)
│   │   ├── Booking/
│   │   │   ├── Models/            Booking, BookingIncome, StatementImport
│   │   │   │                      later: Block, IcalFeed
│   │   │   ├── Enums/             BookingKind, BookingStatus, BookingSource, OutsideReceiver, ImportChange
│   │   │   │                      later: PaymentState
│   │   │   ├── Actions/           ConfirmStatementImportAction
│   │   │   │                      later: CreateDirectBooking, CancelBooking, CheckAvailability, ImportIcalFeed, BlockDates
│   │   │   │                      later (stage B): CreateHold, AcceptRequest, ConfirmBooking, ExtendHold, ReleaseHold
│   │   │   ├── Queries/           StatementImportPreviewQuery
│   │   │   ├── DataTransferObjects/   StatementRow, PreviewStatementImportData, ConfirmStatementImportData
│   │   │   ├── Services/          IncomeRules, ImportPlanner                      (deviation: see architecture.md)
│   │   │   │   └── Readers/       StatementReader (interface), BookingComStatementReader
│   │   │   │                      later: IcalParser, IcalExporter, AvailabilityCalculator
│   │   │   ├── Http/Controllers/  StatementImportController
│   │   │   │   └── Resources/V1/  StatementImportPreviewResource, StatementImportResultResource
│   │   │   │                      later: also PublicApi/ (later)
│   │   │   ├── Providers/         BookingServiceProvider
│   │   │   ├── Routes/            api.php
│   │   │   ├── Database/Migrations/   create_bookings_table, create_booking_incomes_table, create_statement_imports_table
│   │   │   │   ├── Factories/     BookingFactory, BookingIncomeFactory
│   │   │   │   └── Seeders/       DevSeeder (local only, idempotent)
│   │   │   ├── Events/            later: BookingConfirmed, BookingChanged, BookingCancelled, HoldExpired
│   │   │   └── Jobs/              later: SyncIcalFeed, ExpireHolds
│   │   ├── Operations/            later (stage C): staff scheduling on top of the iCal calendar
│   │   │   ├── Models/            StaffMember, Task, TaskType, TaskAssignment, RecurringTaskRule, TaskTrigger,
│   │   │   │                      TaskChecklistItem, TaskPhoto, TaskEvent, UnavailableDay
│   │   │   ├── Actions/           CreateTask, AssignTask, AcceptTask, StartTask, CompleteTask, CancelTask,
│   │   │   │                      ReassignTask, FindAvailableStaff, MaterialiseRecurringTasks, SetDaysOff
│   │   │   ├── Listeners/         BookingTaskGenerator, FlagTasksOnBookingChange
│   │   │   ├── Jobs/              MaterialiseRecurringTasks, SendTaskReminders
│   │   │   └── Notifications/
│   │   └── Finance/
│   │       ├── Enums/             ExpenseStatus, ExpenseSource, ExpensePaidBy, ExpenseBearer
│   │       ├── Models/            ExpenseCategory, ExpensePreset (prefilled, no price), Expense
│   │       │                      later: Vendor, RecurringExpense, ExpenseTax, Receipt, LedgerEntry, LedgerPeriod,
│   │       │                             PayoutImport, PayoutImportRow, OwnerPayout, CommissionRule, OwnerStatement, StatementLine
│   │       ├── Policies/          ExpensePolicy
│   │       ├── DataTransferObjects/ CreateExpenseData, UpdateExpenseData, ConfirmExpenseData, DeleteExpenseData
│   │       ├── Actions/           CreateExpenseAction, UpdateExpenseAction, ConfirmExpenseAction,
│   │       │                      RejectExpenseAction, DeleteExpenseAction
│   │       │                      later: GenerateRecurringCosts, AttachReceipt, ImportPayoutCsv (parse + preview),
│   │       │                             ConfirmPayoutImport, PostRevenue, PostExpense, PostManagementFee,
│   │       │                             RecordOwnerPayout, ReverseEntry, LockPeriod, PostAdjustment,
│   │       │                             BuildStatement (repeatable preview, posts nothing), FinalizeStatement (posts the fee once, locks the month)
│   │       ├── Queries/           ExpenseCategoriesQuery, ExpensePresetsQuery, ExpensesQuery
│   │       ├── Services/          ExpenseService
│   │       │                      later: ExtractorReceiptReader (wraps laravel-data-extractor), FakeReceiptReader for tests,
│   │       │                             PayoutCsvMappings (BookingComMapping, AirbnbMapping later), OwnerBalance,
│   │       │                             PeriodReport, OccupancyReport, InvoicePdfRenderer (DomPDF)
│   │       ├── Contracts/         later: ReceiptReader (interface)
│   │       ├── Http/
│   │       │   ├── Controllers/   ExpenseCategoryController, ExpensePresetController, ExpenseController
│   │       │   └── Resources/V1/  ExpenseCategoryResource, ExpensePresetResource, ExpenseResource
│   │       ├── Providers/         FinanceServiceProvider
│   │       ├── Routes/            api.php
│   │       ├── Database/
│   │       │   ├── Migrations/    (activity_log, expense_categories, expense_presets, expenses)
│   │       │   └── Seeders/       FinanceSeeder
│   │       ├── Jobs/              later: GenerateRecurringCosts, ExtractReceipt
│   │       └── Listeners/         later: PostLedgerOnExpenseConfirmed
│   └── Providers/                 AppServiceProvider; each domain's provider lives in its own Providers/ folder
├── stubs/                         later: custom stubs used by the endpoint generator
├── routes/
│   ├── api/v1.php                 authenticated routes: includes each domain's routes.php
│   └── api/public.php             later (stage B): unauthenticated, rate-limited availability and booking-request routes
├── database/
│   ├── migrations/                framework tables only (cache, jobs)
│   └── seeders/                   AgapanthusSeeder (spans domains: account, villa, settings, logins; presets later)
├── config/villaops.php            app-wide defaults only (time zone, iCal poll interval); per-villa values live in property settings
├── resources/views/pdf/           owner invoice (monthly statement) Blade template for DomPDF
├── tests/                         cross-domain tests only; domain tests live in tests/Domains/<Domain>/
│   ├── Arch/                      boundary and write-door rules
│   ├── Feature/                   cross-domain feature tests (AgapanthusSeederTest)
│   ├── Golden/                    TODO in OctoberStatementTest.php; fixtures/october-2026/ committed (bookings.csv, costs.csv); implementation in step 5
│   ├── Policy/                    role by endpoint matrix, including "owner of villa A never sees villa B"
│   ├── fixtures/                  per-domain fixtures (e.g. tests/Domains/Booking/fixtures/booking-com-statement.csv)
│   └── Unit/
├── openapi/openapi.json           later, once Scramble is added
├── pint.json                      code style rules
├── phpstan.neon                   Larastan config (level 6, raise over time)
└── CLAUDE.md                      conventions for Claude Code
```

CI workflows and `docs/` (with `docs/adr/`, one short file per decision, once there is one) sit at the repo root.

**Migrations live in their domain** (changed 3 Dec 2026), loaded by the domain's service provider, with normal Laravel timestamp names. The timestamps give one run order across domains, so a table is always created after the tables it references. Factories and seeders also live in their domain. Laravel's default factory discovery may not find factories in domain folders (unverified; confirm in the installed version). Tables are not prefixed; if the code is ever packaged for distribution, that is the moment to prefix.

---

## 6. Frontend file structure (`villaops/pwa`)

The full map, filled in as features are built. The domains mirror the backend; Quasar's own folders keep what is app-wide. Imports use `@/`. Folders are created only when something goes in them.

```
pwa/
├── src/
│   ├── boot/                  api client (one typed client), auth, i18n, dark mode, error handling
│   ├── config/                nav.ts (per role), statuses.ts, categories.ts
│   ├── layouts/               MainLayout.vue, AuthLayout.vue
│   ├── router/                routes.ts (combines the domain routes), role guards
│   ├── pages/                 only screens that combine domains: Today, Overview, and 404
│   ├── components/            shared only (second domain uses it): AppDrawer.vue, AppFab.vue, AppHeader.vue, AppTabBar.vue, AppUserMenu.vue, ConfirmDialog.vue, ErrorPage.vue, ScreenState.vue; planned: ResponsiveList, EmptyState, StatusChip, MoneyText, DateRangeSheet
│   ├── composables/           shared behaviour: useVilla (villa switcher built, "All villas" default, persisted per device)
│   ├── stores/                Pinia setup only
│   ├── platform/              wrappers for camera, files, push, storage (Capacitor later)
│   ├── domains/               each: api.ts, queries.ts, types/, routes.ts, pages/, components/, store.ts only for app state
│   │   ├── shared/            initials.ts (userInitials helper)
│   │   ├── identity/          Login, session store
│   │   ├── property/          villa data, VillaTag, VillaSwitcher
│   │   ├── booking/           api.ts, queries.ts, routes.ts, types/StatementImport.ts,
│   │   │                      pages/StatementImportPage.vue, components/StatementImportRow.vue
│   │   │                      later: Calendar, DirectBookingForm
│   │   ├── finance/           later (step 4 Expenses and after): Costs (receipt capture, cost form), Payouts (CSV upload and preview), Month (close, invoice PDF), Statements
│   │   └── operations/        later (stage C): staff Today, Week, Me
│   ├── offline/               later: Dexie schema and replay logic
│   ├── i18n/                  en.json (English); id.json (fully translated into Indonesian)
│   ├── css/                   6-level SCSS hierarchy: quasar.variables.scss (tokens, mixins); _tokens.scss (CSS custom properties); base/ (reset, typography); layout/ (page, shell); components/ (buttons, forms, header, header-desktop, tab-bar, drawer); app.scss (imports only)
│   └── utils/                 money.ts (formatMoney)
├── src-pwa/                   service worker and manifest (precache; queue replay and push handler later)
├── src-capacitor/             later
├── tests/                     Vitest unit and component tests
├── e2e/                       Playwright, mobile viewport first
├── eslint.config.js           flat config, bans raw fetch, no any
├── .prettierrc
├── .stylelintrc.json          forbids hard-coded colors outside the variables file
└── CLAUDE.md                  conventions: use the typed client only, status palette, ResponsiveList, tap budgets
```

The service worker does not cache API responses at first. Check VueUse and Quasar components before building your own.

**Villa filter convention:** later list endpoints that return per-villa data take an optional villa filter; without it they return all villas the user can access.

---

## 6a. Extractor repository (`laravel-data-extractor`)

Built first (roadmap step 0), while the payout CSV sample is still missing. Full design in the Laravel Extractor technical design doc; the essentials for VillaOps:

- **What it is:** a Composer package with API endpoints (`GET /profiles`, `POST /extract`, `GET /health`, under `extractor/api`, Sanctum plus a throttle). One repo: the package plus a test bench in `workbench/`. Private at first. Its current file structure is unverified until a Claude Code report.
- **Versioning:** semver Git tags, starting at `v0.1.0`, no `version` field in `composer.json`; on 0.x a breaking change bumps the minor version. `villaops/api/composer.json` has a repository entry of type `git` with the SSH URL (`git@github.com:reindernu/laravel-data-extractor.git`; type `vcs` goes through the GitHub API and needs a token), requires `^0.1.0`, and `composer.lock` is committed. The `git` entry was verified locally on 2 Dec 2026; the VPS and CI are unverified. `auth.json` is never committed.
- **Pipeline per request:** validate, prepare the image (HEIC to JPEG, EXIF rotate and strip, shrink to 1600 px), cache lookup by image hash + profile version + options + provider + model, build prompt, call provider with fallbacks, validate JSON against the profile schema, run result checks (line items vs total, real date), store and return with warnings.
- **Providers:** Groq (new, free-tier tuning), Gemini (second opinion, free tier), Ollama (unlimited local runs). No paid model; if free tiers fail, the manager types the cost in. Model choice is still open.
- **Tuning:** a fixed set of about 20 receipts with expected JSON in `tests/fixtures/receipt/`, and `php artisan extractor:score receipt --provider=groq`. Target: 18 of 20 totals exact.
- **Server needs:** PHP Imagick with ImageMagick and libheif for HEIC.
- **How VillaOps uses it:** `villaops/api` requires the package and calls it only through the `ReceiptReader` interface in Finance. A queued `ExtractReceipt` job sends the photo; the result becomes a `draft` expense the manager confirms. If the extractor later runs as its own service, only the `ReceiptReader` implementation changes (to an HTTP call).
- **Secrets:** no `.env` in any repo. The Gemini key from the uploaded zip must be rotated before the repo exists.

---

## 7. Technical decisions

Each entry: decision, why, what was rejected, and when to revisit.

### D1. Database: PostgreSQL (settled 29 Nov 2026)

- **Decision:** PostgreSQL 18, locally (DDEV) and on the VPS, chosen 2 Dec 2026. The schema already uses Postgres-only features, and tests run on real Postgres.
- **Why Postgres:** range types plus an exclusion constraint on `daterange` make double booking impossible at the database level. It also has strong partial indexes and `jsonb` for flexible payloads such as extraction results and CSV import rows.
- **Rejected:** MySQL (no equivalent constraint; the business plan v1 choice, now archived), SQLite for production (concurrency), a document database (the product is relational and financial).

### D2. API-first with a standalone Vue app

- **Why:** every client (staff, owner, website, future mobile shell, other sites) uses one contract, and the mobile UX is not constrained by an admin generator. The app is standalone as a project and build; it shares a repository (section 4) and a web address (D25) with the API.
- **Cost:** you build list and form screens yourself and must keep the API strict. Mitigated by generated types, shared `ResponsiveList` and `ResourceForm` components, and Claude Code for repetitive screens.
- **Rejected:** Filament or Livewire for the admin (poor mobile fit, and writes bypass Actions), Inertia (server-driven, couples the UI to Laravel, not reusable by other clients).

### D3. One Laravel app, domains as folders (modular monolith) (changed 3 Dec 2026)

- **Why:** one deployable, one test suite, no network boundaries between domains, everything about one subject in one place, and each business rule once, in an Action.
- **Rejected:** microservices (operational overhead for a solo developer), separate Composer packages now (two codebases to keep in sync with no consumer yet); the earlier `Core`, `Costs`, `Ledger`, `Statements` split with central migrations, factories and routes (domain files ended up scattered, and `Core` covered everything).
- **Revisit:** if the booking calendar ever needs to be distributed as code to other people. It depends on Property, Identity and Shared, so lifting it out is not free.

### D4. Everything writes through Actions, enforced by tests

- **Why:** this is what stops the "permissions and rules drift" problem seen with Filament. Rules such as locked periods and overlap checks live in exactly one place.
- **How:** Action classes with one public `handle()` method (Action contract in 3.3, D28), no public write methods on models, arch tests fail the build if models are saved elsewhere, Actions take an explicit actor.
- See 3.3 and D27: the Action shape applies to every endpoint, with no exceptions for simple resources.

### D5. Validation and DTOs: DTO-owned rules, own `BaseData`, API Resources (changed 2 Dec 2026)

- **Decision:** field rules live in exactly one place, the DTO's `rules()`. There are no FormRequests. A readonly DTO per input extends `BaseData`; controllers build it with `fromRequest()`, which validates and throws a 422 `ValidationException` before the object exists. The Action only ever receives a valid, typed DTO. Responses are API Resources.
- **Why:**
  - FormRequests are HTTP-only. Store, Update and Patch variants of the same input each restate the same rules, so rules scatter and overlap across files.
  - Inputs also arrive from non-HTTP callers (payout CSV rows, extractor output, iCal, jobs) and, if an admin panel is ever added in Filament, from forms. They all validate through `Dto::fromArray()` against the same `rules()`.
  - Partial updates use `validateSubset()`: only the keys that were sent are checked against the same `rules()`, `required` is ignored, and "absent" stays different from "null".
- **How:** the DTO contract in 3.3. `BaseData` lives in `app/Domains/Shared/DataTransferObjects` and hydrates readonly constructor properties by reflection (no `new static()` plus assignment). It could become a small shared package with the Jalan Tikus project (open, section 10).
- **Cost, accepted:** Scramble reads request bodies from FormRequests or a `validate()` call, not from DTO rules, so DTO rules need a bridge to appear in OpenAPI (D6). Evidence from Bali Compass (2 Dec 2026, read-only report): its custom Scramble extension reads a DTO's static `rules()` and converts it with Scramble's `RulesToParameters`; that DTO path is about 30 lines there, and the DTO is found through a 3-entry config map. Unverified: whether `RulesToParameters` is a stable public API across Scramble upgrades. The bridge needs static `rules()` (DTO contract, rule 2) and a way to find the DTO per endpoint (map or attribute, decided at D6 time). Response documentation is not affected. If the bridge proves awkward, OpenAPI request bodies wait; nothing else in the structure depends on it.
- **Rejected:**
  - FormRequests, for the reasons above. A thin class whose `rules()` only returns `Dto::rules()` is acceptable purely as a documentation bridge if D6 needs it; it must hold no rules of its own.
  - `spatie/laravel-data`: closed 3 Dec 2026. Reinder abandoned it in Bali Compass and that refactor was not small. Earlier note: validation behaviour caused trouble in an earlier project (cause not recorded); the inputs here are mostly flat.
  - Rules in the Action: breaks "Actions know nothing about HTTP" and "rules in one place".
- **Revisit:** not planned. `spatie/laravel-data` is closed (3 Dec 2026).

### D6. OpenAPI generated from code, TypeScript client generated from the spec

- **Status: later.** Cut from the MVP; added after about 10 endpoints exist. Until then, the app keeps hand-written TypeScript types next to a small typed client, and each Resource has a feature test that pins its shape.
- **Why (once added):** frontend and backend cannot drift silently, and Claude Code gets exact types. The spec is committed and diffed in CI, so breaking changes are visible.
- **Tools:** Scramble for the spec, `openapi-typescript` and `openapi-fetch` for the client.
- **Hand-written types in the meantime (2 Dec 2026, path changed 3 Dec):** one types file per Resource in `pwa/src/domains/<domain>/types/`, named after it and changed in the same change as the Resource. Field names stay snake_case as in the JSON, so there is no mapping layer. TypeScript checks the frontend against these files only and cannot see what the server really sends, so the Pest shape test (`AssertableJson` on keys and types) is the real guard against drift.
- **Plan for generation:** once the first two or three endpoints exist, try Scramble on the real project for response types only. Input types stay hand-written unless the request-body bridge (D5) works. Switching changes only the type imports; the client and query hooks stay as they are. Request bodies: a small Scramble extension that reads the DTO's static `rules()` (D5, Bali Compass evidence). Adding it later is new code, not a refactor, as long as three things hold from the first endpoint: `rules()` is static and context-free; every input has its own DTO; controllers follow the four-step contract (3.3). Open until then: how the extension finds the DTO per endpoint (the DTO is built inside the controller method body, so it cannot be read from the signature; options are a config map or a one-line attribute per method).

### D7. Authentication: Sanctum personal access tokens per device

- **Why:** a future Capacitor shell will need tokens, and per-device tokens can be revoked individually (lost phone, a staff member leaving). Tokens carry no role abilities.
- **Logins (changed 3 Dec 2026):** superuser, manager, staff and owner all use email and password; email is unique across all accounts. Logout deletes the token; there is no `revoked_at`. Login and logout need no `Idempotency-Key`. Passkeys may come later.
- **Tradeoff:** a token in browser storage is exposed to XSS. Mitigations: strict Content Security Policy, no third-party scripts, tokens only in IndexedDB, revocation, and a 90-day token lifetime.
- **Alternative:** Sanctum cookie mode (HttpOnly cookies), possible now that the app and API share one web address. Stronger against XSS, but needs CSRF handling; revisit if a security review prefers it. Considered again on 3 Dec 2026 and not chosen, so login is built once.

### D8. Roles and access: `spatie/laravel-permission`, policies, and property assignment (changed 3 Dec 2026)

- **Decision:** `spatie/laravel-permission` (^8.5) is installed in the skeleton. Its migration and config are not published until the migration step. Chosen by Reinder on 2 Dec 2026; the reason is not recorded here.
- **How:** policies per model, a `property_user` pivot controlling which villas a user may see, and a global scope on every domain model except `User` and `Account` (the scope roots, not the scoped objects) so account and property scoping cannot be forgotten.
- **Needed at the migration step:** users have UUID v7 keys, and the package expects integer user keys by default, so its migration needs a UUID type for the model column and `model_morph_key` set to match. The package's teams mode stays off.
- **Roles:**
  - **superuser:** Reinder; always exists. Passes every Policy, but never bypasses Action rules or database constraints.
  - **manager:** the villa management company, all input.
  - **staff:** logs in now and sees one empty screen. Staff features come at stage C.
  - **owner:** reads bookings, confirmed expenses and finalized statements of their own villas; adds, edits and deletes their own owner-paid expenses. All other endpoints are read-only, enforced by the policy matrix.
- **Source of truth:** the package's roles only. There is no `users.role` column and there are no token abilities. The `Role` enum names the package roles.

### D9. Multi-tenancy: single database, `account_id` and `property_id` everywhere

- **Why:** the cheapest way to keep SaaS possible without paying for it now. No tenancy package.
- **MVP:** one account (the management company), one villa (Agapanthus). The data model is multi-villa; the screens are not. Every per-villa value is a property setting, not a constant: fee rule (15%), PB1 rate (0%), currency, float (5,000,000 IDR), iCal feeds, payout CSV mapping. Villa 2 is added with `villaops:add-villa` until the add-villa screen at stage B.
- **Tests:** one villa's owner never sees another villa; one account never sees another's data.
- **Rejected:** database per tenant (operational cost far exceeds the benefit at this size).
- **All-villas API (not built yet):** The API must support all villas from the start, also for the owner page. Not built yet. `useVilla` currently uses the first villa only. The villa selector is shown but disabled until the villa scope work (API and screens) is done.

### D10. Money, currency and time

- **Money:** integer minor units plus a currency code, never floats. A `Money` value object in Shared. Each ledger row stores the original amount, currency, the fx rate used and the base-currency amount, so statements are reproducible and never re-converted at today's rate.
- **Dates:** a stay is a half-open range of dates (check-in inclusive, check-out exclusive), stored as `date`, not datetime. Timestamps are stored in UTC; the property time zone (Asia/Makassar) is applied for display and for jobs such as expiry and reminders.
- **FX rates:** entered or captured manually at first; an automatic provider comes in a later phase.
- **Revenue date:** OTA income (reservation statements overview CSV) counts in the calendar month of the booking's check-out date. The rule lives only in `Booking/Services/IncomeRules`; changing it there applies to open months only, and no booking may be counted twice or skipped. Direct-booking income counts on the payment received date (open decision, see `villaops-flows-owner.md` section 9). Occupancy is a separate report that counts nights and never touches the ledger. (Changed 17 Dec 2026.)

### D11. Identifiers: UUIDs generated by the client

- **Why:** the phone can create an expense or task offline and replay it later without conflicts or duplicates. Time-ordered UUIDs keep indexes efficient.
- **Paired with:** an `Idempotency-Key` header on every write; the middleware stores the result and returns it on retry.

### D12. Double booking prevention

- The exclusion constraint on Postgres, inside a transaction with an availability check, then the write.
- In the MVP there are no holds; bookings come from iCal, from the payout CSV (when no booking matches) or by hand for direct bookings. Holds and the re-check on promotion return with the website API (stage B).
- An iCal import that overlaps a hold or booking flags both and alerts the manager; it never overwrites.
- A concurrency test fires simultaneous requests at the same dates and asserts exactly one succeeds.

### D13. Ledger: append-only, reversible, period-locked

- Entries are never updated or deleted (database permissions or triggers, plus no write methods in code). Corrections are reversal or adjustment entries.
- `ledger_periods` records locked months. Actions refuse writes into a locked period and post an adjustment in the open period instead.
- **Management fee posts once, at finalize.** Building or rebuilding the statement preview posts nothing. `FinalizeStatement` posts one `management_commission` entry with a unique key per property and period, so finalizing twice cannot post the fee twice (the September sheet charged it twice).
- **Owner balance carries over.** It is the running sum of all ledger entries for the villa, never typed in. Transfers to the owner post `payout` entries linked to `owner_payouts`. The statement shows opening balance, the month's result, transfers and closing balance.
- Finalizing a statement snapshots its lines, so the invoice PDF can always be regenerated identically.
- Invariant tests: ledger totals equal payout-import and expense totals; a statement total equals the sum of its lines; the October 2026 golden test returns 16,261,013 IDR.

### D13a. Payout CSV import (source of income)

- **Decision:** income comes from the monthly payout CSV that the manager downloads from Booking.com (Airbnb later) and uploads. It is a must-have for the MVP.
- **Flow:** upload, parse with a per-OTA mapping, preview the rows, match each row to a booking by reservation number (or create the booking when none matches), confirm. Confirming posts `revenue` (+), `ota_commission` (−) and `payment_fee` (−) per row, for the booking's check-out month (per `IncomeRules`).
- **Dedupe:** each row has a `dedupe_key` (OTA + reservation number + payout date + amount), so a file imported twice changes nothing. The file's hash is stored too.
- **Source column:** payments record `source` (`csv_import` or `manual`), so manual direct-booking payments and CSV payouts can be told apart.
- **Mapping as a setting:** the column mapping is a per-villa setting, so a second OTA or a changed export format needs no code change beyond a new mapping class.
- **Step 3 (changed 17 Dec 2026):** built using the Booking.com reservation statements overview CSV (`BookingComStatementReader`). No longer blocked on a payout CSV. `statement_imports` and `booking_incomes` tables replace the original `payout_imports`/`payout_import_rows` design for this step. Income month = check-out month; ledger posting and payout CSV matching are step 5.
- **Rejected:** iCal for money (iCal has dates only), automatic fetching from Booking.com (no free API; a monthly upload takes a minute), paid channel managers (no paid third-party software).

### D14. iCal sync

- **Role: calendar only.** iCal feeds the month calendar, occupancy and later staff planning. It never posts money; the money comes from the payout CSV.
- **Inbound:** scheduled job per feed (every 15 minutes) with conditional requests, backoff on failure, and a visible sync status per villa. iCal carries dates only, so imports create bookings with dates; the payout CSV later matches to them by reservation number where the feed carries it, or by dates.
- **Outbound (later, stage B):** one signed, unguessable feed URL per property listing booked and blocked ranges, needed once the website takes bookings.
- **Known limit:** OTAs poll your feed on their own schedule (often hours), so there is a window where a double booking is possible. Holds, short polling of inbound feeds and a daily review reduce but do not remove that risk. A channel manager would, which was rejected on cost.
- **Library:** use an established iCal parsing library rather than hand-rolling parsing.

### D15. Files and receipts

- Spatie MediaLibrary on a private local disk on the VPS, outside the public web folder, served only through short-lived signed URLs (confirm the setup for a local disk when building). Changed 1 Dec: replaces S3-compatible storage.
- The phone compresses images before upload; upload is multipart to `POST /expenses/{id}/receipt` against a client-generated expense ID. HEIC is accepted; the extractor converts it.
- Receipt extraction uses the `laravel-data-extractor` package (section 6a) through the `ReceiptReader` interface, called from a queued job, so it can be swapped or faked in tests. Its result creates a `draft` expense and never a confirmed one.
- **Presets:** each villa has a list of presets without a price (laundry, cleaning, pool, garden, electricity, groceries and so on), each linked to a category. The manager taps a preset and types only the amount; a receipt photo is optional for those.

### D16. PDFs

- **Choice (MVP):** DomPDF rendering a Blade template. PDF generation needs no Node or Chromium.
- **What it makes:** the monthly owner invoice (statement) that the management company now makes by hand: income lines, cost lines, the 15% fee, opening balance, result, transfers and closing balance. It is generated automatically at finalize from the snapshotted lines, so totals always come from the lines.
- **Fallback:** Browsershot (headless Chromium) only if DomPDF falls short on layout.
- Files are stored on the private local disk and returned as signed URLs; the app shares them with the native share sheet.

### D17. Notifications

- **Status: later**, with the staff app (stage C). The MVP sends no notifications; the manager checks the app daily.
- One `Notification` abstraction with per-type preferences (on or off, quiet hours, master switch) and an **outbox table** logging every send, so "did she get it?" has an answer.
- **Channels:** Web Push (VAPID) first; WhatsApp Cloud API as fallback channel for staff who never install the app, because iOS web push only works for PWAs installed to the home screen. Email for owners. Check that every channel is free before building it.
- Channels sit behind one interface so a native push channel can be added if the PWA proves unreliable.

### D18. Scheduled jobs and queues

| Job | Frequency | Stage |
|---|---|---|
| Sync iCal feeds | Every 15 minutes | MVP |
| Extract receipt | On upload (queued) | MVP |
| Generate recurring costs | Monthly (and per checkout) | MVP |
| Expire holds | Every few minutes | Later (stage B) |
| Materialise recurring tasks (rolling 3-month window) | Daily | Later (stage C) |
| Task reminders (evening before, 1 hour before) | Hourly | Later (stage C) |
| Daily summaries | Morning | Later |

Database queue driver in the MVP; Redis and Horizon once volume justifies them. Jobs are idempotent and use unique keys so retries never duplicate tasks or costs.

### D19. Frontend stack

- **Quasar CLI with Vite, Vue 3, TypeScript:** it is the only option evaluated that provides mobile patterns (bottom sheets, swipe items, pull to refresh, grid-mode tables), PWA tooling and a Capacitor path in one library. Use the Quasar CLI, not the Quasar Vite plugin.
- **Pinia** for session and UI state; **TanStack Vue Query** for server state, caching, optimistic updates and refetch on focus.
- **Forms:** Quasar validation rules for client checks, with server 422 errors mapped back to fields.
- **i18n:** `vue-i18n` set up from the start, English only in the MVP (manager and owner). Indonesian is added with the staff app, because staff default to Bahasa Indonesia. `id.json` exists empty from the skeleton, so every string is translatable and Indonesian can be added without refactoring.
- **Charts:** Quasar has none; use Chart.js or ECharts for the Finance page.
- **Rejected:** PrimeVue and Vuetify (weaker mobile defaults), a shadcn-style setup (more to build), Ionic Vue (weaker for dense desktop tables).
- **Design (changed 3 Dec 2026):** the design comes from Google Stitch and is kept in `docs/design/`: `DESIGN.md` (style guide and design tokens) and `stitch/` (HTML, for looks only). No screenshots; no separate tokens file. The HTML is **for looks only**: Claude Code builds with Quasar components, installs no Tailwind and copies no markup. Screens are checked against the MVP scope before use.

### D20. Offline strategy: deliberately small

- **MVP:** no offline write queue. A failed upload shows a retry button; the queue below is added when a real failure shows up.
- **Reads:** Vue Query cache persisted to IndexedDB, so Today and the staff task list open instantly and work offline in a read-only way.
- **Writes:** a Dexie queue only for the commands that matter in the field: create expense with receipt, task status changes, cancel task. Each queued item carries its UUID and idempotency key and is replayed on reconnect, with a visible "N pending" indicator.
- **Not included:** a full sync engine or conflict-resolving offline editing. Money-affecting writes such as finalizing a statement require being online.
- **Delta sync:** `updated_since` and cursor pagination on list endpoints.

### D21. Website integration

- **Status: out of the MVP** (agreed 29 Nov 2026). July to October had one direct booking, so the manager enters direct bookings by hand. The public API returns at stage B, or sooner if direct bookings grow. The design below stays for then.
- The website is a client of the **public API**: `GET /public/properties/{id}/availability`, `GET /public/properties/{id}/quote`, `POST /public/properties/{id}/booking-requests`.
- The Laravel website calls it over HTTP with a short cache (30 to 60 seconds) and renders the calendar in Livewire (or a Vue widget later). A request creates a `requested` hold immediately, so the dates are blocked from the moment of submission.
- **Why an HTTP boundary, not shared code:** the same path works for any future site, including non-Laravel ones, and the website cannot bypass the booking rules.
- **Protection:** rate limiting, CSRF-free token-less public group, honeypot and captcha on the request endpoint, strict input validation, no guest data returned from availability.

### D22. Concurrency, audit and data retention

- Audit trail on tasks, expenses, bookings and statements: who did what and when, written inside the Action. The `audit_logs` table is migrated in step 4 (Expenses); Actions written before that step do not write audit entries.
- Guest personal data is kept minimal (name, contact, dates), with a retention rule decided before launch, because guests may come from the EU.

### D23. Testing strategy

| Layer | Tooling | What it covers |
|---|---|---|
| Golden | Pest | October 2026: payout CSV plus October costs gives 16,261,013 IDR to the rupiah. Written first (roadmap step 1) |
| Architecture | Pest arch tests | Domain dependency rule, models written only in Actions, no `User` import in Booking |
| API | Pest feature tests | Every endpoint, validation, status codes, idempotency |
| DTO | Pest | `rules()` per DTO, `fromArray()` for non-HTTP callers, `validateSubset()` with absent versus null |
| Resource shape | Pest `AssertableJson` | Keys and types of every Resource, paired with its TypeScript type file |
| Policies | Pest dataset | Role by endpoint by expected status; owner has no write access; one villa never sees another |
| Statement import | Pest | Mapping, matching by reservation number, re-import changes nothing |
| Ledger | Pest | Invariants, period locks, reversals, fee posted once, owner balance carry-over, statement totals |
| Extraction | Pest with `FakeReceiptReader` | Draft expense from a fake result; no test calls a real provider |
| Contract | OpenAPI diff in CI | Later, once Scramble is added |
| Frontend | Vitest and component tests | ResponsiveList, status chips, expense form with presets, import preview |
| End to end | Playwright, mobile viewport first | Add expense from a receipt photo, add a preset with an amount, upload a payout CSV, close the month and open the PDF |

### D24. Code quality: linting, static analysis and CI

**Principle:** start strict on a brand-new repo. Tightening rules later means fixing hundreds of existing violations at once; starting strict costs almost nothing now. Package versions and plugin options below are from general knowledge, so confirm them when installing.

| Folder | Tool | Checks |
|---|---|---|
| `api/` | **Laravel Pint** | Formatting and code style |
| `api/` | **Larastan** (PHPStan for Laravel) | Types, undefined methods and properties, wrong return types, dead code |
| `api/` | **phpstan-deprecation-rules** | Deprecated code, which also catches the PHP 8.4 implicit-nullable deprecation |
| `api/` | **Pest arch tests** | Domain dependency direction, writes only in Actions (already in D23) |
| `api/` | `composer audit` | Known vulnerable dependencies |
| `pwa/` | **ESLint** (flat config) with `eslint-plugin-vue` and `typescript-eslint` | Code problems, no `any`, no floating promises, no raw `fetch` |
| `pwa/` | **Prettier** (with `eslint-config-prettier`) | Formatting without conflicting with ESLint |
| `pwa/` | **vue-tsc** | Real TypeScript checking inside `.vue` files |
| `pwa/` | **Stylelint** | SCSS and Vue style blocks, including a ban on hard-coded colors |
| `pwa/` | `@intlify/eslint-plugin-vue-i18n` (optional) | Hard-coded strings and missing en/id keys |
| Both | GitHub Actions, `npm audit` | Gate everything |

**Why these:**

- Pint is the Laravel default and needs almost no configuration, so formatting never becomes a discussion.
- Larastan understands Eloquent magic, which plain PHPStan does not, and catches the class of bug Claude Code is most likely to introduce: a plausible method or property that does not exist.
- Boundary rules stay in **Pest arch tests**, not PHPStan, because "Booking imports nothing above it" and "models are written only in Actions" are cheaper to express there.
- The app needs both ESLint and `vue-tsc`: ESLint finds code problems, `vue-tsc` finds type errors that ESLint cannot see.
- The Stylelint strict-value rule enforces "one place to change a style": every color must come from a variable, so the status palette cannot drift.
- Rector is skipped for now. It rewrites code, which a new repo does not need.

#### API configuration (`api/`)

`pint.json`:

```json
{
  "preset": "laravel",
  "rules": {
    "declare_strict_types": true,
    "nullable_type_declaration_for_default_null_value": true,
    "ordered_imports": { "sort_algorithm": "alpha" },
    "no_unused_imports": true
  }
}
```

The `nullable_type_declaration_for_default_null_value` rule rewrites `string $x = null` to `?string $x = null`, so the PHP 8.4 rule is enforced automatically.

`phpstan.neon`:

```neon
includes:
    - vendor/larastan/larastan/extension.neon

parameters:
    paths:
        - app
        - database
        - routes
        - tests
    level: 6
    treatPhpDocTypesAsCertain: false
    reportUnmatchedIgnoredErrors: true
```

Install `larastan/larastan`, `phpstan/phpstan-deprecation-rules` and `phpstan/extension-installer` as dev dependencies, so the deprecation rules load automatically.

Composer scripts:

```json
"scripts": {
  "lint": "pint --test",
  "fix": "pint",
  "stan": "phpstan analyse --memory-limit=1G",
  "test": "pest",
  "check": ["@lint", "@stan", "composer audit"]
}
```

#### App configuration (`pwa/`)

`eslint.config.js` (flat config):

```js
import pluginVue from 'eslint-plugin-vue'
import tseslint from 'typescript-eslint'
import prettier from 'eslint-config-prettier'

export default [
  ...tseslint.configs.recommendedTypeChecked,
  ...pluginVue.configs['flat/recommended'],
  { files: ['**/*.vue'], languageOptions: { parserOptions: { parser: tseslint.parser } } },
  {
    rules: {
      '@typescript-eslint/no-explicit-any': 'error',
      '@typescript-eslint/no-floating-promises': 'error',
      'vue/block-lang': ['error', { script: { lang: 'ts' } }],
      'vue/no-v-html': 'error',
      'no-console': ['warn', { allow: ['warn', 'error'] }],
      'no-restricted-syntax': ['error', {
        selector: "CallExpression[callee.name='fetch']",
        message: 'Use the typed API client, never raw fetch.'
      }]
    }
  },
  prettier
]
```

The raw-`fetch` ban enforces the rule that the typed client is the only way to call the API. The single exception is `src/boot/api.ts`, where an inline `// eslint-disable-next-line no-restricted-syntax` comment suppresses the rule at the one `fetch` call. Once a client is generated, exclude its output from ESLint and Prettier.

`.prettierrc`:

```json
{ "semi": false, "singleQuote": true, "printWidth": 100, "trailingComma": "all" }
```

`.stylelintrc.json`:

```json
{
  "extends": ["stylelint-config-standard-scss", "stylelint-config-recommended-vue/scss"],
  "plugins": ["stylelint-declaration-strict-value"],
  "rules": {
    "scale-unlimited/declaration-strict-value": [
      ["/color$/", "fill", "stroke"],
      { "ignoreValues": ["transparent", "inherit", "currentColor"] }
    ],
    "selector-class-pattern": null,
    "max-nesting-depth": 3
  }
}
```

Exempt `src/css/quasar.variables.scss` with an override, since that file is where colors are defined. Check the strict-value plugin's current option names before relying on this syntax.

**Amended 22 Dec 2026:** the lint rule also checks size properties (font-size, line-height, padding, margin, gap, width, min-width, max-width, height, min-height, max-height, border-radius, top, right, bottom, left); `selector-disallowed-list: ["/body--dark/"]` bans `body--dark` outside `_tokens.scss`; four file-specific overrides are added: `quasar.variables.scss` exempt; `src/css/**` class pattern + `scss/no-global-function-names` disabled; `src/**/*.vue` `scss/no-global-function-names` disabled; `_tokens.scss` selector rules disabled.

In `src/css/**`, `scss/no-global-function-names` is disabled: `@use` must come before any other rule and Quasar prepends an `@import` to every scss file, so partials use `@import`.

`package.json` scripts:

```json
"scripts": {
  "lint": "eslint .",
  "lint:css": "stylelint \"src/**/*.{vue,scss}\"",
  "format:check": "prettier --check .",
  "typecheck": "vue-tsc --noEmit",
  "test": "vitest run",
  "check": "npm run lint && npm run lint:css && npm run format:check && npm run typecheck && npm run test"
}
```

#### Rules for using the tools

- **Level policy:** start PHPStan at level 6 on the first slice and raise it toward 8 as the code grows. Never lower it to make a failure disappear.
- **Baseline policy:** a baseline is allowed only for violations that already exist, and only with explicit approval. Never use one to hide new code, and never add an ignore without saying so.
- **Real database in tests:** tests run on real PostgreSQL so constraints, triggers and `ILIKE` behave like production.
- **Generated code:** excluded from lint and format checks, because it is regenerated from the OpenAPI spec.
- **Claude Code:** must run `composer check` (API: Pint, Larastan, audit; not Pest) or `npm run check` (app) before reporting a task done, and report any check it could not run. It never runs Pest; Reinder runs the test suite before a commit that touches PHP.

#### CI and pre-commit

- **`ci.yml`** (triggers on all branch pushes; cancels superseded runs): API job: `composer check` (Pint, Larastan, `composer audit`), then `vendor/bin/pest`; uses `EXTRACTOR_DEPLOY_KEY` (read-only SSH deploy key). PWA job: `npm ci` in `pwa/` and `pwa/src-pwa/`, then `npm run check` and build.
- **`security-audit.yml`** (PRs and every Monday 09:00 UTC): `composer audit --locked` and `npm audit --audit-level=critical`. No deploy key needed.
- **`deploy-staging.yml`** and **`deploy-production.yml`**: `workflow_dispatch`; staging allows `dev`, `feature/*`, `hotfix/*`; production allows `main`, `hotfix/*`. Rsync to the VPS, run `release.sh` over SSH. Secret: `DEPLOY_SSH_KEY`. Variables: `STAGING_HOST`, `PRODUCTION_HOST`.
- **Once types are generated from OpenAPI:** an API change also runs the app checks.
- **Extractor workflow** (its own repo): Pint, PHPStan, Pest with a fake provider and Orchestra Testbench, plus a check that no `.env`, `database.sqlite` or `vendor/` is committed.
- **Stay free:** private repos get a monthly free allowance of Actions usage, shared across the account (check the amount on the billing page). Run on pull requests and merges, cancel superseded runs, and set the Actions budget to stop usage rather than bill.
- **Merge gate:** all checks in `ci.yml` must pass. No pre-commit hook (`lefthook` is not installed; decision taken in the step 2 skeleton spec).

### D25. Hosting, deployment and operations (changed 1 Dec 2026)

- **Server:** the existing Hostinger VPS, managed by hand (Nginx, PHP-FPM, queue worker, scheduler, TLS). No Forge or Ploi. Check its web server, PHP versions, PostgreSQL, free memory and disk, and location in the skeleton spec; Nginx is assumed until then.
- **One web address:** Nginx passes `/api` to Laravel (`api/public/`) and serves everything else from the built PWA, falling back to `index.html`. The app needs no CORS. No CDN.
- **Build:** `release.sh` builds the PWA on the VPS (`npm ci && quasar build -m pwa`), installs Composer deps (`composer install --no-dev`), runs migrations, and flips the `current` symlink atomically.
- **Deploy:** `workflow_dispatch` from GitHub Actions (`deploy-staging.yml`, `deploy-production.yml`). Rsync source to the VPS using `.syncignore`, then `release.sh` over SSH as `reinder`. Secret: `DEPLOY_SSH_KEY`. Variables: `STAGING_HOST`, `PRODUCTION_HOST`. See `deploy/README.md`.
- **Environments:** local (DDEV), staging (`villaops-staging.villaagapanthus.com`, `/var/www/villaops/staging`) and production (`villaops.villaagapanthus.com`, `/var/www/villaops/production`) on the same VPS. Staging mail uses Mailpit (stated; unverified); production uses Brevo.
- **Server packages:** PHP Imagick with ImageMagick and libheif, for HEIC receipts in the extractor.
- **Extractor access:** `EXTRACTOR_DEPLOY_KEY` in GitHub Actions (read-only SSH deploy key for `reindernu/laravel-data-extractor`). The VPS has its own deploy key for Composer installs during deploy.
- **Storage:** receipts and PDFs on a private local disk on the VPS.
- **Backups:** `spatie/laravel-backup` to Backblaze B2 bucket `villaops-backup`: staging to `villaops-staging/`, production to `villaops-production/`. Contents: database dump and `storage_path('app')`, zipped. Retention: all 7 days, 4 weekly. Schedules (Asia/Makassar): `backup:run` daily 03:00, `backup:clean` Sunday 03:30, `backup:monitor` 04:00. Run as `www-data`. Restore test passed on staging. `backup:run` pings `HEARTBEAT_BACKUP_URL` on success via `pingOnSuccessIf` (blank skips).
- **Operations:** `www-data` crontab holds the `schedule:run` line per environment. Commands that write caches run as `reinder`, no sudo: `config:clear`, `config:cache`, `optimize`, `optimize:clear`. Commands that write data run as `www-data`: `sudo -u www-data php8.4 artisan db:seed --force`, `backup:run`. First seed on an empty DB: `config:clear` as `reinder`, `sudo -u www-data php8.4 artisan db:seed --force`, remove `VILLAOPS_*` lines (production), `config:cache` as `reinder`.
- **Monitoring:** Laravel logs, free uptime checks on the API and the iCal feed, queue and failed-job alerts. `sentry/sentry-laravel` is installed with an empty DSN and is not wired until its free plan is confirmed enough (open decision 21).
- **Mail:** Brevo SMTP via the `brevo` named mailer in `config/mail.php`; production verified. Staging: Mailpit (stated; unverified). See `docs/villaops-environments.md`.
- **Secrets:** environment variables only; no secrets in the repo.

### D26. Security baseline

- Rate limiting per token and per IP. Login endpoint: 5 attempts per minute per email+IP pair, 20 per hour per email address, 20 per minute per IP. Stricter on the public API group once it exists, and on the extraction endpoint, since every uncached call spends provider quota.
- CSP: `default-src 'self'; img-src 'self' data: blob:; font-src 'self' data:; style-src 'self' 'unsafe-inline'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'`. No third-party scripts in the PWA. HTTPS only, secure headers (`nosniff`, referrer policy, HSTS 300 s).
- Receipts and PDFs only through signed URLs.
- Owner and staff scoping tested by the policy matrix.

### D27. One shape for every endpoint, light where simple

- **Decision:** every endpoint follows the same Controller, DTO, Action (write) or Query (read), Resource shape, including trivial master data. Controllers hold no logic. Weight varies; structure does not.
- **Why:** with one shape you always know where to look. Mixed paradigms (logic in controllers for "simple" resources, Actions for the rest) make every endpoint raise the question of which kind it is, and the exceptions multiply. Claude Code also follows one pattern more reliably than a rule with exceptions.
- **How it stays cheap:** base classes, a generator that creates all the files for a resource in one run, and architecture tests that fail the build when a controller contains logic or a model is written outside an Action.
- **Rejected:** a two-tier approach where simple resources skip the Action layer (saves files, costs predictability); a generic CRUD or admin package (reintroduces the bypass problem seen with Filament).
- **Revisit:** if the first slice shows a simple endpoint still costs more than about six small files even with the generator and base classes, simplify the shape itself for all endpoints. Never let some endpoints skip it.

### D28. Plain Action classes now, `laravel-actions` package only if it earns its place (2 Dec 2026)

- **Decision:** Actions are plain classes with one public `handle()` method (Action contract in 3.3). The `lorisleiva/laravel-actions` package is not installed and no `AsAction` trait is used.
- **What the package would give:** one class that can be a controller, job, listener or command, with routing straight to the class and `rules()` and `authorize()` inside it. It saves controller, Job and command boilerplate.
- **Why not now:**
  - Validation and authorization already have a home (DTO `rules()` and Policy at the boundary), so the package's `rules()` and `authorize()` add nothing. Only the controller and wrapper boilerplate is saved, and the controller is about three lines.
  - It relies on trait and method-name conventions that are harder for IDEs and Larastan, and it is a third-party dependency to keep compatible with Laravel.
  - It puts HTTP concerns (`asController`) into the domain class, which works against the rule that the domain never sees HTTP (3.3).
  - The OpenAPI generator (D6) reads controllers; routes that point straight at Action classes, on top of DTO-owned rules, would stack two compatibility questions (unverified). Evidence: Bali Compass uses the package and needed a 511-line custom Scramble extension (`ApiDocsExtension`) to document its Actions; which of those lines exist only because of `asController` is unverified.
- **Considered and not chosen: routes pointing straight at Action classes (2 Dec 2026).** The app is a separate SPA, but the API still needs an HTTP entry class, so the real choice is a controller file or `asController()` inside the Action. A controller method is four lines (Controller contract, 3.3), one controller serves a whole resource and the endpoint generator writes the files, so the saving is small. Moving to the package later is a per-Action change; moving back means pulling `asController()` out into controllers across the codebase. Starting plain keeps the cheap direction open.
- **Revisit-trigger check (2 Dec 2026):** no operation in this plan needs three entry points. The two-entry cases are receipt extraction (job to `CreateExpense`), iCal sync (job plus a manual sync button), recurring costs (schedule plus manual) and `villaops:add-villa` (command now, HTTP at stage B).
- **Why the choice is cheap to reverse:** `handle()` is the same in both versions. If the Action contract is followed, adding the package is a per-Action change, and converted and plain Actions can coexist, so there is never a half-converted state.
- **Design consequence for `BaseAction` (decided before it is built):** per the package's 2.x docs, it calls `asController()` or `asJob()` if present and otherwise `handle()` directly, with no hook around `handle()`. So the transaction, actor and audit hook must run inside `handle()` (a helper on `BaseAction`, Action contract rule 3), never in a method that wraps `handle()` from outside. Otherwise a converted Action would write with no transaction or audit entry. Cost: one helper call per Action. The docs pages read did not cover `run()` or `make()`; confirm against the installed version at conversion time.
- **Revisit trigger:** the same operation is regularly needed from three entry points (HTTP, job and command) and the hand-written Job and command wrappers start repeating. A reason to revisit, not a count.
- **Conversion steps (one Action at a time):**
  1. Add the package, after checking Laravel 13 and PHP 8.4 support (unverified).
  2. In one Action: add `AsAction`; add `asController()` that builds the DTO with `Dto::fromRequest()` (which validates), checks the Policy and calls `handle()`; add `asJob()` or `asCommand()` only if wanted.
  3. Repoint that one route from the controller to the Action; delete the controller method.
  4. In the same commit, adjust the arch tests for converted Actions only: the single-public-entry-point rule and the no-`Illuminate\Http` rule. How to express a per-class exception in Pest arch is unverified; the fallback is an allow-list of converted Action classes.
  5. Check that the route still appears in the generated OpenAPI spec.
- **Unverified (check at conversion time):** Scramble support for Action-class routes; the package's current Laravel 13 support; `run()` and `make()` behaviour.
- **Rejected:** installing the package now for consistency with another project (the technical gain here is small); logic in controllers or models (breaks D27); a `BaseAction` wrapper around `handle()` (bypassed by the package).

### D32. Owner-paid costs: `paid_by = owner` posts no ledger entry (closed 5 Dec 2026)

- **Decision:** an expense where `paid_by = owner` posts no ledger entry when confirmed, regardless of its `bearer`. Owner-paid costs are invisible to the owner balance, the owner statement, the PDF and the management fee calculation.
- **Who may access them:** Owner may add, edit and delete their own owner-paid expenses and view all owner-paid expenses for their villas. Manager and staff may list and view owner-paid expenses but cannot add or change them. Superuser may do all.
- **Why:** these are costs the owner pays directly, not through the management float. Including them in the managed-account ledger would corrupt the owner balance and inflate the fee basis.
- **Corrections:** void the expense and create a new one, same as for other expenses. No second table or ledger track.
- **Required tests:** (a) confirming an expense with `paid_by = owner` posts zero ledger entries; (b) the manager and staff cannot add or change `paid_by = owner`; (c) the owner can add, edit and delete their own owner-paid expenses; (d) the owner cannot add non-owner-paid expenses.
- **Later, not in step 4:** a summary screen showing the villa's result minus owner-paid costs for a period.
- **Relationship to bearer rules:** `paid_by = owner` takes precedence. The bearer-based posting rules in database schema section 12 apply only when `paid_by != owner`.

---

## 8. Conventions for Claude Code (`CLAUDE.md` essentials)

The root `CLAUDE.md` holds the repo layout and shared rules (one prompt may cover both folders, API first; the app reaches Laravel only through `/api/v1`). The lists below go into `api/CLAUDE.md` and `pwa/CLAUDE.md`.

**API (`api/`)**

- Domains are `Shared`, `Identity`, `Property`, `Booking`, `Operations`, `Finance`. A domain's files, including routes, migrations, factories and seeders, live inside it. Create a folder only when it is used. `Shared` holds only what several domains really use.
- Dependencies point one way (3.1): Finance > Operations > Property > Identity > Shared, and Finance > Booking > Property. Booking must not import Finance or Operations.
- One shape for every endpoint (3.3, D27): Policy check, DTO, Action for writes; Query class for reads; Resource for responses. Controllers hold no logic, no queries and no `DB` facade. No exceptions for simple resources.
- Action contract (3.3, D28): an Action has one public method, `handle()`, taking the DTO and the actor. `handle()` and everything it calls know nothing about HTTP: no `Request`, no response, no session, no `Auth` facade. The transaction, actor and audit hook run inside `handle()` through the `BaseAction` helper, never around it. Validation (the DTO's `rules()`) and Policy checks stay at the controller boundary. Jobs, commands and listeners call the same `handle()`. Do not add the `laravel-actions` package or `AsAction` traits; that decision is made only through D28.
- DTO contract (3.3, D5): one readonly DTO per input extending `BaseData`; `rules()` is the only place field rules exist and is `public static`, with no request, user or database state. No FormRequests, no `validate()` in controllers or Actions. Build DTOs with `fromRequest()` (HTTP), `fromArray()` (jobs, imports) and `validateSubset()` (PATCH).
- Controller contract (3.3, D28): one controller per resource; every method does four things in order: Policy check, `Dto::fromRequest()`, one Action `handle()` or one Query, return a Resource. Inject Actions; no static helpers.
- Every Resource has a Pest shape test, and its hand-written TypeScript type file in `pwa/src/domains/<domain>/types/` changes in the same change (D6).
- Where to find what: Policy = who, DTO = field rules and typed input, Action = rules and writes, Query = reads, Resource = response shape, Listener or Job = side effects, migration or constraint = data rules.
- Once the generator exists, create new resources with `php artisan villaops:make-endpoint <Domain> <Resource>`, never by hand-copying files. Until then, copy the shape of the first hand-written endpoint exactly.
- Revenue only comes from statement imports (Booking.com reservation statements CSV) or manual direct-booking payments; iCal never posts money. The management fee posts only in `FinalizeStatement`.
- Every per-villa value (fee rate, PB1 rate, float, currency, CSV mapping) is read from property settings, never hard-coded.
- Receipt extraction only through the `ReceiptReader` interface in Finance; never call the extractor package directly from controllers or Actions.
- Domain models are written only in Actions; run the arch tests before finishing any task.
- Money is an integer plus currency; dates are half-open ranges; times are UTC.
- Every write endpoint accepts an `Idempotency-Key` and a client UUID where created on the phone.
- Named actions for important transitions; never a raw status patch.
- Add or update the policy matrix with every endpoint change, and the OpenAPI diff once OpenAPI exists.
- PHP 8.4: no implicit nullable parameters (`?string $x = null`, never `string $x = null`); `declare(strict_types=1)` in every file.
- Run `composer check` (Pint, Larastan, audit) before reporting any task done. Never run Pest yourself; ask Reinder to run it before a commit that touches PHP, migrations or the generated API client. Never add a PHPStan baseline or an ignore without approval.

**App (`pwa/`)**

- Domain code lives in `domains/<domain>/` (`api.ts`, `queries.ts`, `types/`, `routes.ts`, `pages/`, `components/`). `pages/` holds only screens that combine domains and 404. A component moves to `components/` when a second domain uses it. Import with `@/`. Create a folder only when it is used.
- One typed API client in `boot/`. Pages never call the API directly and hold no business rules; they use the domain's query hooks.
- Stores only for app state such as the session; server data stays in Vue Query.
- The owner role is read-only except for their own owner-paid expenses; all other owner pages show no add, edit or delete actions.
- Where to find what: shared UI in `components/`, shared behaviour in `composables/`, constants in `config/`, colors in `quasar.variables.scss`, device features in `platform/`.
- Design in `docs/design/` is for looks only: Quasar components, no Tailwind, no copied markup.
- Statuses and colors come from `config/statuses.ts`; never color-only.
- Lists use `q-list` and `q-item` until `ResponsiveList` is built (planned, not yet implemented); forms open in dialogs; no horizontal scrolling at 390px.
- SCSS partials use `@import`, not `@use` — `@use` must come before any other rule and Quasar prepends an `@import` to every scss file, so partials use `@import`.
- Role navigation comes from `config/nav.ts`.
- Every confirmation uses ConfirmDialog, opened with `$q.dialog`. Other dialogs and sheets are not affected.
- Every string is translatable.
- Anything money-affecting requires online; failed uploads show a retry button (offline queue later).
- No raw `fetch`, no `any`, no hard-coded colors outside `quasar.variables.scss`.
- Spacing scale (DESIGN): xs 4, sm 8, md 12, lg 16, xl 24, 2xl 32 (px). These are also the values of Quasar's `$spaces`, so `q-pa-lg` = 16px. No raw px in size properties — use `$spacing-*`, `$type-scale` map-get, or named variables from level 1; `0`, `1px`, `100%`, `auto`, `inherit`, `1`, `-1px`, and viewport units (`100vh` etc.) are allowed literals. The size lint rule (`scale-unlimited/declaration-strict-value`) enforces this for `src/**` files; `quasar.variables.scss` is exempt.
- Run `npm run check` (ESLint, Stylelint, Prettier, `vue-tsc`, Vitest) before reporting any task done; generated API client output is excluded from lint and format.

---

## 9. Build order (technical)

This follows the roadmap. Reinder checks steps 1 to 6; the management company gets the app at step 7. No week estimates until step 2 shows the pace.

0. **Extractor package** (`laravel-data-extractor`, section 6a): repo, Groq provider and shared base, image preparation, cache, test set and `extractor:score`, prompt tuning, API hardening. Runs while the payout CSV is still missing. Gate: VillaOps can call it.
1. **Golden test:** the October 2026 reservation statements overview CSV (bookings.csv), October costs, expected result 16,261,013 IDR. Gate: the test exists and fails. It lives in `villaops`, so while the CSV is missing, step 2 goes first.
2. **Skeleton:** the `villaops` repo (section 4.1), CI (Pint, PHPStan, ESLint), auth, account, villa with its settings, superuser, manager, staff and owner logins with access tests, Quasar shell, deploy to the Hostinger VPS, backups to Backblaze with a tested restore before real data. Gate: the manager logs in on a phone.
3. **Statement import:** upload the Booking.com reservation statements overview CSV, preview rows grouped by check-out month, match to bookings, confirm. Gate: manager imports the file on a phone on staging.
4. **Expenses:** receipt photo, extraction into drafts, presets, expense categories, vendors, recurring costs. Gate: October's costs match the sheet's cost total.
5. **Ledger and statement:** fee at finalize, owner balance, float, transfers, invoice PDF, month lock. Gate: the golden test passes, and finalizing twice cannot post the fee twice. Golden test calls are rewritten here; the test encodes "not OK = no income". Months before go-live are closed in this step. (17 Dec 2026.)
6. **Calendar:** iCal import, month calendar, overlap flags, direct bookings by hand. Gate: a week of real stays appears without retyping. Whether direct bookings follow the check-out month rule is open for this step. (17 Dec 2026.)
7. **Go live:** hand over to the management company. Gate: two live months closed in under an hour each, without the Google Sheet.

After the MVP (roadmap stages): **B** add-villa screen, owner logins per villa, website API, holds; **C** staff scheduling on the iCal calendar, notifications, Indonesian; **D** signup, billing, company isolation, automatic FX.

---

## 10. Open technical decisions

| # | Decision | Default |
|---|---|---|
| 1 | ~~PostgreSQL or MySQL~~ | **Closed 29 Nov 2026: PostgreSQL** |
| 2 | ~~FormRequest plus plain DTOs, or `spatie/laravel-data`~~ | **Closed 2 Dec 2026: DTO-owned rules on an own `BaseData`; no FormRequests; `spatie/laravel-data` closed 3 Dec 2026 (D5)** |
| 3 | ~~Token auth or Sanctum cookie mode~~ | **Closed 3 Dec 2026: device tokens, with strict CSP (D7)** |
| 4 | ~~Browsershot or DomPDF~~ | **Closed 29 Nov 2026: DomPDF**, Browsershot only if it falls short |
| 4a | Extractor model | Open. Candidates on free tiers: Groq (Qwen 3.8 27B), Gemini Flash (AI Studio), GLM-4.6V-Flash; Ollama locally. No paid fallback |
| 4b | Booking.com payout CSV columns for payout-date matching (step 5) | Step 3 uses the reservation statements overview CSV; those columns are known. The payout CSV column names and dedupe-key design remain open until the management company sends a sample. |
| 5 | Chart library | Chart.js |
| 6 | Quasar calendar approach on desktop (QCalendar extension or custom) | Verify the extension before committing |
| 7 | Whether the website uses the public API over HTTP (default) or shares code | Public API over HTTP |
| 8 | Real-time updates (Reverb) | Not in v1; refetch on focus and push |
| 9 | How much offline beyond the field-command queue | Not in v1 |
| 10 | PHPStan starting level | Level 6, raise toward 8 as the code grows |
| 11 | i18n lint plugin (`@intlify/eslint-plugin-vue-i18n`) from the start | Optional, add if hard-coded strings become a problem |
| 12 | Rector for automated refactors | Not now |
| 13 | How to enforce "no model writes outside Actions" | PHPStan disallowed-calls rule; Pest arch tests only check dependencies |
| 14 | Whether the endpoint generator is a custom Artisan command or a stub-only approach | Custom Artisan command with stubs |
| 15 | ~~OpenAPI timing~~ | **Closed 3 Dec 2026: later, as in D6 (after about 10 endpoints). The project instructions are changed to match** |
| 16 | ~~Languages~~ | **Closed 2 Dec 2026: English only at first, every string translatable, `id` ready (empty `id.json`)** |
| 17 | ~~`composer check` and the full test suite~~ | **Closed 2 Dec 2026: `composer check` runs Pint, Larastan and `composer audit` only. Claude Code never runs Pest; Reinder runs it before a commit** |
| 18 | `composer.dev.json` for local extractor work | Open. Recommended: not now |
| 19 | Switch off the extractor's routes inside the API | Open. Package support unverified |
| 20 | ~~Composer vendor name~~ | **Closed 3 Dec 2026: `reindernu`** |
| 21 | Free error tracker | **Partly closed 2 Dec 2026:** `sentry/sentry-laravel` installed, DSN empty, not wired in `bootstrap/app.php`. Open: confirm its free plan is enough before wiring it |
| 22 | `laravel-actions` package | **Closed 2 Dec 2026: not installed (D28)**; revisit only on the D28 trigger |
| 23 | How DTO rules appear in OpenAPI request bodies (Scramble) | Open until D6. Approach: small Scramble extension reading static `rules()` (D5, D6); request bodies wait if it proves awkward |
| 24 | Share `BaseData` with the Jalan Tikus project as a small package | Open |
| 25 | ~~How the `Role` enum, token abilities and package roles relate~~ | **Closed 3 Dec 2026: package roles only, no `users.role`, no token abilities, teams off** |
| 26 | ~~May Booking call Finance directly~~ | **Closed 3 Dec 2026: no. Finance may use Booking, never the reverse** |
| 27 | ~~Where domain tests live~~ | **Closed 3 Dec 2026: domain tests in `tests/Domains/<Domain>/`; architecture, golden and role-matrix tests in `tests/Arch/`, `tests/Golden/`, `tests/Policy/`** |
| 28 | ~~What the superuser may do~~ | **Closed 3 Dec 2026: passes every Policy, never bypasses Action rules or constraints** |
| 29 | ~~Staff login~~ | **Closed 3 Dec 2026: email and password now, one empty screen** |
| 30 | ~~Email uniqueness~~ | **Closed 3 Dec 2026: unique across all accounts** |
| 31 | ~~Token lifetime~~ | **Closed 3 Dec 2026: 90 days** |
| 32 | ~~Owner-paid costs: `paid_by = owner` posts no ledger entry~~ | **Closed 5 Dec 2026: confirmed (D32)** |
