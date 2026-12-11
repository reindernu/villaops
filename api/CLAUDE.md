# VillaOps API — Claude Code Rules

## Seeders

`DatabaseSeeder` → CurrencySeeder → RoleSeeder → AgapanthusSeeder (idempotent; never overwrites passwords; reads all config from `VILLAOPS_*` env keys)

The seeder matches users by email only. If two logins in .env share an email, or the email already belongs to an existing user, that user is silently reused. Later: the seeder refuses this.

**Config**: `config/villaops.php` (VILLAOPS_* env keys) · `config/permission.php` (`model_morph_key: model_uuid`, `teams: false`) · `config/backup.php` (spatie/laravel-backup, disk `backups` → Backblaze B2, scheduled daily 03:00/04:00 and weekly Sunday 03:30 Asia/Makassar; see deploy/README.md → Backups) · `config/services.php` (`heartbeats.backup` → `HEARTBEAT_BACKUP_URL`; the scheduled `backup:run` pings this URL on success, a blank value skips the ping)

**Tests**: `tests/Arch/ArchTest.php` · `tests/Policy/RoleMatrixTest.php`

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

## API list (plan section 8)

The API (`api/`) follows one shape for every endpoint. No exceptions for simple resources.

## Endpoint shape (D27)

Every endpoint:
1. **Policy check** — who is allowed
2. **DTO** — `Dto::fromRequest()` validates input
3. **Action** (write) or **Query** (read) — business logic
4. **Resource** — response shape

Controllers hold no logic, no queries, no `DB` facade.

## Action contract

- One public method: `handle(Dto $dto, User $actor)`
- `handle()` and everything it calls know nothing about HTTP: no `Request`, no response, no session, no `Auth` facade
- The transaction, actor and audit hook run inside `handle()` via the `BaseAction` helper, never around it
- Validation and Policy checks stay at the controller boundary
- Jobs, commands and listeners call the same `handle()`
- Do NOT add `lorisleiva/laravel-actions` or `AsAction` traits

## DTO contract (3.3, D5)

- One readonly DTO per input, extending `BaseData`
- `rules()` is the only place field rules exist — no FormRequests, no `validate()` in controllers or Actions
- Build with `fromRequest()` (HTTP), `fromArray()` (jobs/imports), `validateSubset()` (PATCH)

## Controller contract

- One controller per resource
- Every method: Policy check → `Dto::fromRequest()` → one Action `handle()` or one Query → return Resource
- Inject Actions; no static helpers

## Domain rules

- One shape for every endpoint (D27): no two-tier approach
- Every Resource has a Pest shape test; its TypeScript type in `pwa/src/domains/<domain>/types/` changes in the same commit (D6)
- Use the generator when it exists: `php artisan villaops:make-endpoint <Domain> <Resource>`
- Revenue only from payout imports or manual direct-booking payments; iCal never posts money
- Management fee posts only in `FinalizeStatement`
- Every per-villa value is read from property settings — never hard-coded
- Receipt extraction only through the `ReceiptReader` interface
- Domain models are written only in Actions
- Booking must not import Costs, Ledger, Operations or Statements
- Money = integer + currency; dates = half-open ranges; times = UTC
- Every write endpoint accepts an `Idempotency-Key` and a client UUID
- Named actions for status transitions — never a raw status patch

## PHP 8.4 rules

- No implicit nullable parameters: use `?string $x = null`, never `string $x = null`
- `declare(strict_types=1)` in every file

## Domain dependency direction

```
Booking    ──▶  (nothing above it)
Operations ──▶  Booking
Money      ──▶  Booking, Operations
```

## Before reporting a task done

1. Run `composer check` (Pint lint, Larastan stan, composer audit)
2. Ask Reinder to run Pest before committing any PHP changes
3. Never add a PHPStan baseline or ignore without approval
