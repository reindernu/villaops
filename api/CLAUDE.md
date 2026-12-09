# VillaOps API — Claude Code Rules

## Domain structure

```
app/Domains/
├── Shared/
│   ├── Actions/BaseAction.php          abstract; transact() wraps DB::transaction
│   ├── Data/BaseData.php               abstract; rules(), fromRequest(), fromArray()
│   ├── Models/Currency.php             code PK, no timestamps
│   ├── Support/CurrentAccount.php      static request-scoped context holder
│   ├── Support/BelongsToAccount.php    trait; bootBelongsToAccount() global scope
│   ├── Support/ProblemDetails.php      application/problem+json error responses
│   ├── Http/Middleware/ForceJson.php   sets Accept: application/json
│   ├── Providers/SharedServiceProvider.php
│   └── Database/Migrations/           extensions (btree_gist, citext), currencies
├── Identity/
│   ├── Models/Account.php             HasUuids, HasFactory
│   ├── Models/User.php                HasUuids, HasApiTokens, HasRoles, HasFactory
│   ├── Enums/Role.php                 Superuser | Manager | Staff | Owner
│   ├── Data/LoginData.php             extends BaseData; readonly properties
│   ├── Actions/LoginAction.php        returns array{token, user}|null
│   ├── Actions/LogoutAction.php       deletes current token
│   ├── Queries/MeQuery.php            loads account relation
│   ├── Http/Controllers/AuthController.php   login (3 rate limits), logout
│   ├── Http/Controllers/MeController.php
│   ├── Http/Middleware/ResolveAccount.php    sets CurrentAccount; resets in finally
│   ├── Http/Resources/V1/UserResource.php
│   ├── Http/Resources/V1/LoginResource.php
│   ├── Providers/IdentityServiceProvider.php  morphMap, Gate::before superuser, resolve.account alias
│   ├── Database/Migrations/           accounts, users (citext email), personal_access_tokens (uuid morph), permission tables (uuid model_uuid)
│   ├── Database/Factories/            AccountFactory, UserFactory
│   ├── Database/Seeders/RoleSeeder.php
│   └── Tests/                         AuthTest.php, MeTest.php
└── Property/
    ├── Models/Property.php            HasUuids, BelongsToAccount, HasFactory; property_user scope
    ├── Enums/PropertyAccess.php       Manage | Work | View
    ├── Queries/PropertiesQuery.php    superuser: all with Manage; others: correlated subquery access
    ├── Policies/PropertyPolicy.php    viewAny: true
    ├── Http/Controllers/PropertyController.php   Gate::authorize (not $this->authorize)
    ├── Http/Resources/V1/PropertyResource.php
    ├── Providers/PropertyServiceProvider.php
    ├── Database/Migrations/           properties, property_user (CHECK constraint on access)
    ├── Database/Factories/PropertyFactory.php
    └── Tests/PropertyTest.php
```

**Routes** (`routes/api/v1.php`): POST /auth/login · POST /auth/logout · GET /me · GET /properties

**Seeders**: `DatabaseSeeder` → CurrencySeeder → RoleSeeder → AgapanthusSeeder (idempotent; never overwrites passwords; reads all config from `VILLAOPS_*` env keys)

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

## Action contract (3.3, D28)

- One public method: `handle(Dto $dto, User $actor)`
- `handle()` and everything it calls know nothing about HTTP: no `Request`, no response, no session, no `Auth` facade
- The transaction, actor and audit hook run inside `handle()` via the `BaseAction` helper, never around it
- Validation and Policy checks stay at the controller boundary
- Jobs, commands and listeners call the same `handle()`
- Do NOT add `lorisleiva/laravel-actions` or `AsAction` traits — that decision requires D28 approval

## DTO contract (3.3, D5)

- One readonly DTO per input, extending `BaseData`
- `rules()` is the only place field rules exist — no FormRequests, no `validate()` in controllers or Actions
- Build with `fromRequest()` (HTTP), `fromArray()` (jobs/imports), `validateSubset()` (PATCH)

## Controller contract (3.3, D28)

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
