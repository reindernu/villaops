# Architecture

This file is binding. A change to the structure (a new folder under `app/`, a new domain, a renamed folder or pattern) needs Reinder's approval and a line under **Deviations**. Sources in brackets: VO = VillaOps, BC = Bali Compass.

## Repo

```
api/        Laravel 13, PHP 8.4
pwa/        Quasar PWA (pwa variant only)
deploy/     release.sh, nginx/, supervisor/, README.md
docs/       this file, 01_overview.md, specs
.github/    workflows
.ddev/
```

Laravel always lives in `api/`, also in the inertia variant (BC has it at the repo root; the kit does not, so scripts are identical for both variants).

## Domains

```
api/app/Domains/<Domain>/
├── Actions/                 writes: one public handle()                         (VO, D28)
├── DataTransferObjects/     readonly DTOs extending BaseData                     (BC folder name, VO class)
├── Database/Migrations|Factories|Seeders                                         (VO, BC)
├── Enums/
├── Events/  Listeners/
├── Http/Controllers/        one controller per resource, CRUD methods            (VO)
├── Http/Resources/V1/       JsonResources only                                   (VO)
├── Models/                  extend Shared\Models\BaseModel
├── Policies/
├── Providers/<Domain>ServiceProvider.php   migrations, policies, listeners, routes (VO + BC)
├── Queries/                 reads used by controllers                            (VO)
└── Routes/api.php           registered under /api/v1 by the provider             (BC)
```

- The folder is `Domains`, plural. A domain name is a singular PascalCase noun: `Booking`, `Category`.
- A subfolder exists only once it has a file.
- Providers are listed in `api/bootstrap/providers.php`.
- Tests: `api/tests/Domains/<Domain>/` (BC), against a real database (VO). Never inside `app/`.
- PWA code: `pwa/src/domains/<domain>/{api.ts, queries.ts, routes.ts, store.ts, types/, pages/}` (VO).
- Inertia pages: `api/resources/js/Pages/`, page controllers in `api/app/Http/Controllers/` with `routes/web.php`. One page often combines domains (BC).

## Core domains

| Domain | What it holds | Status |
| --- | --- | --- |
| `Shared` | BaseModel, BaseData, BaseAction, ProblemDetails, ForceJson, traits (StoresDatesInUtc, HasTranslations, HasImages) | in the starter |
| `Identity` *or* `Auth` + `Profile` | users, login, roles. See below | in the starter |
| `Category`, `Location`, `Form`, `Faq`, `Setting`, `Media` | reusable domains | added later, one prompt each in the kit |

**Dependency rule:** business domains may use core domains. Core domains never use business domains. `Shared` uses no other domain. `tests/Arch/ArchTest.php` checks this; add a line per domain.

## Identity, or Auth + Profile

Chosen per project in `kit/project.md`:

- **Identity** (thin): `users` holds the account plus a few personal fields (first name, last name, phone, country). One domain: `Identity`.
- **Auth + Profile** (rich, BC): `users` is thin (login, roles, account state). `profiles` holds person data, with types and links to other domains; one user can have several profiles.

Choose Auth + Profile when a user can have more than one profile, when user types have different fields, or when other domains must link to a person. Decide at the start: switching later moves business data from `user_id` to `profile_id`.

Roles (`Identity\Enums\Role` or `Auth\Enums\Role`) are what an account may do: `super-admin`, `admin`, plus project roles. A profile type (customer, provider) is a field on the profile, never a role. `super-admin` passes every policy through `Gate::before`.

## Request flow (D28)

```php
// Controller: about four lines, no logic
public function store(Request $request, CreateBookingAction $action): BookingResource
{
    $data = CreateBookingData::fromRequest($request);              // validation: DTO rules()
    return new BookingResource($action->handle($data, $request->user()));
}

// Action: authorization + business rules, never HTTP
public function handle(CreateBookingData $data, User $actor): Booking
{
    Gate::forUser($actor)->authorize('create', Booking::class);    // authorization: policy, inside the action
    return $this->transact(fn () => Booking::create([...]));      // transaction + audit inside handle()
}
```

| Layer | Does | Never |
| --- | --- | --- |
| DTO | all field rules in `rules()`; `fromRequest()`, `fromArray()`, `validateSubset()` (PATCH) | look up the user |
| Controller | DTO, one Action or Query, Resource | validate, authorize, query, role checks, `DB::` |
| Action | policy check with `$actor`, business rules (limits, ownership), writes inside `transact()` | Request, session, `Auth` facade, response |
| Query | reads for controllers; policy check with `$actor` first (`?User` for public reads) | writes, HTTP |
| Resource | response shape `{data}` | raw arrays |

- No FormRequests. No `lorisleiva/laravel-actions` (D28, revisit only when the same operation is regularly needed from HTTP, a job *and* a command).
- A rule that depends on who is asking (BC: `profile_uuid` only for staff): the DTO makes the field nullable, the Action checks it against `$actor` and throws a `ValidationException`.
- PATCH: `Dto::validateSubset($request)` returns only the fields that were sent. Never `array_filter` (BC: it strips falsy values).
- A job or command without a user calls a separate action, or passes a system actor. Decide when the first case comes up.
- Reads follow the same rule: `PropertiesQuery::get(User $actor)` starts with `Gate::forUser($actor)->authorize('viewAny', Property::class)`. A public read takes `?User $actor` and checks with the policy's `?User` methods. Exception: a Query that reads only the authenticated actor's own data (for example MeQuery) needs no policy check.
- Routes point at controller methods, never at Actions.

## API

- Everything under `/api/v1`, registered per domain.
- Success: `{data: ...}` through JsonResources (VO).
- Errors: `application/problem+json` through `Shared\Support\ProblemDetails` (VO), for every `api/*` request.
- Translatable fields in a Resource return both the resolved string and the map: `'title' => $this->title, 'title_translations' => $this->getTranslations('title')` (BC).
- A model with a public page overrides `getPath()`; Resources expose it as `path` (BC).

## Data

- Keys: UUID primary key on every model, through `BaseModel` (`HasUuids`). No int id next to it. Pivots and package tables may keep bigint ids, but morph columns pointing at a model are uuid (`model_uuid`, `tokenable_id` as uuid) (VO).
- Morph types use aliases from `Relation::morphMap()`, never class names (VO, BC).
- Time: stored in UTC (`StoresDatesInUtc`), shown and scheduled in `Asia/Makassar` (BC).
- Money: integer minor units plus currency (VO).
- Migrations never import domain classes; raw string values only (BC).
- Migration order: Laravel merges the files from every domain folder into one list and sorts it by file name, not per domain. So:
  - Starter migrations (Shared extensions, users, tokens, roles) are named `0001_01_01_00000N_...`, like Laravel's own base tables, so they always run first.
  - Every other migration gets a normal timestamp, created in its own domain folder:
    `ddev exec -d /var/www/html/api php artisan make:migration create_bookings_table --path=app/Domains/Booking/Database/Migrations`
  - A foreign key to another domain's table needs a later timestamp than that table. Never rename a migration that has run on staging or production.
  - File names must be unique across all domains (Laravel keys migrations by name). No numbered slots (BC listed slot numbering as a common mistake).
- Database-specific features (PostGIS, citext, jsonb operators) only where `kit/project.md` chose that database.

## Mail, notifications, jobs

- Messages to users are Notifications, so channels can be added later.
- Queue: `database` driver plus a Supervisor worker; locally a DDEV daemon.
- Staging mail goes to the server's Mailpit. Production: Brevo SMTP (SES later, `.env` only).

## Deviations

- **Starter migration names** (11 Dec 2026): VillaOps starters use `2026_12_03_000001_…` through `…000008_…` instead of `0001_01_01_00000N_…`. They have already run on staging; never rename them.
- **Role values** (11 Dec 2026): `Identity\Enums\Role` has `Superuser | Manager | Staff | Owner` (`superuser | manager | staff | owner`) instead of the kit's `SuperAdmin | Admin`. `Gate::before` checks `Role::Superuser`. RoleSeeder creates these four roles.
- **Account model, BelongsToAccount, CurrentAccount, ResolveAccount** (11 Dec 2026): VillaOps is multi-tenant. Identity holds an `Account` model; users belong to an account. `BelongsToAccount` trait and `CurrentAccount` static context holder live in `Shared\Support\`. `ResolveAccount` middleware (Identity, alias `resolve.account`) sets the account context; applied to all authenticated routes.
- **HasImages and HasTranslations not added** (11 Dec 2026): Add when a domain first needs them.
- **Booking/Services/ subfolder** (17 Dec 2026): The statement import logic lives in `app/Domains/Booking/Services/` (`IncomeRules`, `ImportPlanner`, `Readers/StatementReader` interface, `Readers/BookingComStatementReader`). The standard domain layout has no `Services/` folder.
- **Finance/Services/ subfolder** (29 Dec 2026): `ExpenseService` lives in `app/Domains/Finance/Services/`. The standard domain layout has no `Services/` folder.
