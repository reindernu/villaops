# VillaOps API: Claude Code rules

Structure and request flow: `docs/architecture.md` (project-kit standard, binding). Deviations from the kit are listed there.

## Seeders

`DatabaseSeeder` → CurrencySeeder → RoleSeeder → AgapanthusSeeder (idempotent; never overwrites passwords; reads all config from `VILLAOPS_*` env keys)

The seeder matches users by email only. If two logins in .env share an email, or the email already belongs to an existing user, that user is silently reused. Later: the seeder refuses this.

**Config**: `config/villaops.php` (VILLAOPS_* env keys) · `config/permission.php` (`model_morph_key: model_uuid`, `teams: false`) · `config/backup.php` (spatie/laravel-backup, disk `backups` → Backblaze B2, scheduled daily 03:00/04:00 and weekly Sunday 03:30 Asia/Makassar; see deploy/README.md → Backups) · `config/services.php` (`heartbeats.backup` → `HEARTBEAT_BACKUP_URL`; the scheduled `backup:run` pings this URL on success, a blank value skips the ping)

**Tests**: `tests/Domains/<Domain>/` · `tests/Arch/ArchTest.php` · `tests/Policy/RoleMatrixTest.php` · `tests/Feature/AgapanthusSeederTest.php`

## Test seeding and env keys

`tests/TestCase.php` `setUp()` runs `CurrencySeeder` and `RoleSeeder` before every test. It does **not** run `AgapanthusSeeder`; tests that need seeded users use `UserFactory` with `->assignRole()`.

`AgapanthusSeeder` reads account and login details from `VILLAOPS_*` env keys (never hard-coded values):

| Key | Purpose |
|---|---|
| `VILLAOPS_ACCOUNT_NAME` | Account name |
| `VILLAOPS_PROPERTY_NAME` | Property name |
| `VILLAOPS_SUPERUSER_NAME` | Superuser display name |
| `VILLAOPS_SUPERUSER_EMAIL` | Superuser email |
| `VILLAOPS_SUPERUSER_PASSWORD` | Superuser password (≥ 12 chars) |
| `VILLAOPS_MANAGER_NAME` | Manager display name |
| `VILLAOPS_MANAGER_EMAIL` | Manager email |
| `VILLAOPS_MANAGER_PASSWORD` | Manager password |
| `VILLAOPS_STAFF_NAME` | Staff display name |
| `VILLAOPS_STAFF_EMAIL` | Staff email |
| `VILLAOPS_STAFF_PASSWORD` | Staff password |
| `VILLAOPS_OWNER_NAME` | Owner display name |
| `VILLAOPS_OWNER_EMAIL` | Owner email |
| `VILLAOPS_OWNER_PASSWORD` | Owner password |

## Endpoint shape (D27)

Every endpoint, no exceptions for simple resources:
1. **DTO**: `Dto::fromRequest($request)` validates (rules live only in the DTO)
2. **Action** (write) or **Query** (read): authorization is its first line
3. **Resource**: response shape

Routes live in the domain (`Routes/api.php`, registered by the domain provider under `/api/v1`) and point at controller methods.

## Action contract (D28, amended)

- One public method: `handle(Dto $dto, User $actor)`.
- `handle()` and everything it calls know nothing about HTTP: no `Request`, no response, no session, no `Auth` facade.
- Authorization: the first line of `handle()` is `Gate::forUser($actor)->authorize(...)`. Never in the controller.
- Writes run inside `$this->transact(...)` (BaseAction), never around `handle()`. Actor and audit hook come from BaseAction.
- Jobs, commands and listeners call the same `handle()`.
- Do NOT add `lorisleiva/laravel-actions` or `AsAction` traits.

## Query contract

- Reads used by controllers. One public method, taking `User $actor` first.
- Authorization is the first line, like Actions: `Gate::forUser($actor)->authorize('viewAny', Model::class)`.
- Exception: a Query that reads only the authenticated actor's own data (`MeQuery`) needs no policy check.
- No HTTP, no writes.

## DTO contract (D5)

- One readonly DTO per input, extending `Shared\DataTransferObjects\BaseData`.
- `rules()` is the only place field rules exist. No FormRequests, no `validate()` in controllers or Actions.
- `fromRequest()` (HTTP), `fromArray()` (jobs, imports), `validateSubset()` (PATCH).
- Override `fromArray()` for enum casts, int casts or defaults. Property names are snake_case and equal to the request keys.

## Controller contract

- One controller per resource, CRUD methods.
- Every method: DTO, one Action or Query, return a Resource. Inject Actions; never `new FooAction()`.
- Zero Eloquent, zero `DB::`, zero validation, zero policy or role checks, zero `abort_if`.
- Login rate limiting lives in `LoginThrottle` (Identity), not in the controller.

## Domain rules

- Every Resource has a Pest shape test; its TypeScript type in `pwa/src/domains/<domain>/types/` changes in the same commit (D6).
- Use the generator when it exists: `php artisan villaops:make-endpoint <Domain> <Resource>`.
- Account-owned models use `BelongsToAccount`. Never query across accounts without approval.
- Revenue only from payout imports or manual direct-booking payments; iCal never posts money.
- Management fee posts only in `FinalizeStatement`.
- Every per-villa value is read from property settings, never hard-coded.
- Receipt extraction only through the `ReceiptReader` interface.
- Domain models are written only in Actions.
- Money = integer minor units + currency; dates = half-open ranges; times = UTC.
- Every write endpoint accepts an `Idempotency-Key` and a client UUID.
- Named actions for status transitions, never a raw status patch.

## Common mistakes

- Never `int $id` at public boundaries: accept a model or a `string` uuid.
- No implicit nullable parameters: `?string $x = null`. `declare(strict_types=1)` in every file.
- Never import domain classes in migrations.
- New migrations: `make:migration ... --path=app/Domains/<Domain>/Database/Migrations` (normal timestamp). Order is by file name across all domains; a foreign key needs a later timestamp than its target table. Never rename a migration that has run.
- Never import models from another domain in actions, resources or traits for writes; call that domain's Action or dispatch an event.
- `DB::table()` morph queries use the morph alias, never `Model::class`.
- `BaseModel` stores datetimes in UTC. Naive strings still need `Carbon::parse($str, 'Asia/Makassar')->utc()`.

## Domain dependency direction

```
Booking    ──▶  (no business domain)
Operations ──▶  Booking
Money      ──▶  Booking, Operations
```

Booking must not import Costs, Ledger, Operations or Statements. Core domains (Shared, Identity, Property) never import a business domain; Shared imports no other domain. Enforced by `tests/Arch/ArchTest.php`.

## Before reporting a task done

1. `composer check` (Pint, Larastan, composer audit).
2. Run the test files you touched; ask Reinder to run the full suite before committing PHP changes.
3. Never add a PHPStan baseline or ignore without approval.
