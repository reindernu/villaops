# VillaOps API: Claude Code rules

Structure and request flow: `docs/architecture.md` (project-kit standard, binding). Deviations from the kit are listed there.

## Seeders

`DatabaseSeeder` → CurrencySeeder → RoleSeeder → AgapanthusSeeder (idempotent; never overwrites passwords; reads all config from `VILLAOPS_*` env keys)

`DevSeeder` — local-only; creates Test Villa B and Test Villa C with bookings, incomes and a statement import record per villa; idempotent. Run command:

```bash
ddev exec -d /var/www/html/api bash -c "php artisan db:seed --class='App\\Domains\\Booking\\Database\\Seeders\\DevSeeder'"
```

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
- Revenue only from statement imports (Booking.com reservation statements CSV) or manual direct-booking payments; iCal never posts money.
- Management fee posts only in `FinalizeStatement`.
- Every per-villa value is read from property settings, never hard-coded.
- Receipt extraction only through the `ReceiptReader` interface.
- Domain models are written only in Actions.
- Money = integer minor units + currency; dates = half-open ranges; times = UTC.
- Every write endpoint will accept an `Idempotency-Key` and a client UUID (middleware not yet implemented; planned — not in step 3).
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
Finance    ──▶  Booking, Operations
```

Booking must not import Finance or Operations. Core domains (Shared, Identity, Property) never import a business domain; Shared imports no other domain. Enforced by `tests/Arch/ArchTest.php`.

## What is built (step 3, API part)

- `Booking/Services/IncomeRules.php` — groups rows by check-out month; calculates net amounts
- `Booking/Services/ImportPlanner.php` — builds the preview: matches rows to bookings by reservation number, flags changes, calls IncomeRules
- `Booking/Services/Readers/StatementReader.php` — interface for OTA statement readers
- `Booking/Services/Readers/BookingComStatementReader.php` — parses the Booking.com reservation statements overview CSV using `league/csv`
- `Booking/Actions/ConfirmStatementImportAction.php`
- `Booking/Queries/StatementImportPreviewQuery.php`
- `Booking/Http/Controllers/StatementImportController.php`
- `Booking/Http/Resources/V1/StatementImportPreviewResource.php`, `StatementImportResultResource.php`
- `Booking/DataTransferObjects/StatementRow.php`, `PreviewStatementImportData.php`, `ConfirmStatementImportData.php`, `AnswerData.php`
- `Booking/Enums/` BookingKind, BookingSource, BookingStatus, ImportChange, OutsideReceiver
- `Booking/Models/Booking.php`, `StatementImport.php`, `BookingIncome.php` — all new in step 3
- `Shared/DataTransferObjects/BaseData.php` — abstract base with `fromRequest()` (merges `$request->allFiles()` so uploaded files are part of DTO validation), `fromArray()`, `validateSubset()`, abstract static `rules()`
- Migrations: `create_bookings_table`, `create_booking_incomes_table`, `create_statement_imports_table`
- `Property/Database/Migrations/add_booking_import_settings_to_properties_table` — adds `income_vat_bp` (default 1100), `payment_fee_bp` (default 230), `payment_fee_tolerance_minor` (default 1000), `booking_com_hotel_id`
- `Property/Models/Property.php` — `$fillable` and `@property` docblock updated for the four new columns
- `Property/Policies/PropertyPolicy.php` — `manage` ability added, used by statement import endpoints
- `bootstrap/app.php` — `ResolveAccount` is listed before `SubstituteBindings` so the property's account scope is set before Laravel resolves a Property model from the route
- Package added: `league/csv`
- Arch rule added: `Booking` domain never imports `Finance` domain (`tests/Arch/ArchTest.php`)

## Known follow-ups (step 3)

- The already-invoiced check in `StatementImportPreviewQuery`'s month totals arguably belongs in `IncomeRules` or `ImportPlanner`; to review.
- `BookingComStatementReader` builds placeholder rows (today's dates, final 0, blockReason set) for unreadable rows; `ImportPlanner` marks them blocked and they are never written or counted.

## What is built (step 4 slice 1, API part)

- `Finance/Enums/` ExpenseStatus, ExpenseSource, ExpensePaidBy, ExpenseBearer
- `Finance/Models/ExpenseCategory.php`, `ExpensePreset.php`, `Expense.php` — all account-scoped via `BelongsToAccount`
- `Finance/Models/Expense.php` — uses `LogsActivity` (spatie/laravel-activitylog ^5.1); SoftDeletes
- `Finance/Policies/ExpensePolicy.php` — viewAny, view, create, update, delete, confirm, reject, setOwnerPaid
- `Finance/Services/ExpenseService.php` — validation helpers and query/totals logic
- `Finance/DataTransferObjects/` CreateExpenseData, UpdateExpenseData, ConfirmExpenseData, DeleteExpenseData
- `Finance/Actions/` CreateExpenseAction (idempotent — client UUID), UpdateExpenseAction, ConfirmExpenseAction, RejectExpenseAction, DeleteExpenseAction
- `Finance/Queries/` ExpenseCategoriesQuery, ExpensePresetsQuery, ExpensesQuery (returns rows + totals)
- `Finance/Http/Resources/V1/` ExpenseCategoryResource, ExpensePresetResource, ExpenseResource
- `Finance/Http/Controllers/` ExpenseCategoryController, ExpensePresetController, ExpenseController
- `Finance/Database/Migrations/` activity_log, expense_categories, expense_presets, expenses tables
- `Finance/Database/Seeders/FinanceSeeder.php` — seeds categories, presets, and dev-only test data from `data/october-2026-costs.csv`
- `Finance/Providers/FinanceServiceProvider.php`
- `Shared/Models/ActivityLog.php` — extends Spatie Activity with `HasUuids` (UUID primary key)
- `config/activitylog.php` — custom activity_model pointing to `ActivityLog`
- Package added: `spatie/laravel-activitylog ^5.1`
- DevSeeder (Booking domain) updated: guard changed to `isProduction()`; villa names updated to Villa Sawah / Villa Karang via `updateOrCreate` on slug
- Arch rule updated: `Booking` domain never imports `Finance` domain (renamed from Money)

**Gate pattern for policies with a Property context**: use `[Expense::class, $property]` (array form), not `$property` alone, so Laravel resolves `ExpensePolicy` rather than `PropertyPolicy`.

**Activity log**: `LogsActivity` trait fires on model create/update automatically. Manual `Activity::causedBy()->performedOn()->event()->log()` only for confirm, reject, delete (to capture actor and reason).

**Idempotency**: `CreateExpenseAction` checks `Expense::withTrashed()->find($data->id)` before creating. Trashed ID → 404. Existing → authorize view, return it (HTTP 200). New → create (HTTP 201).

**Totals**: returned as `meta.totals.<CURRENCY>` via `->additional()` on the resource collection. No custom collection wrapper.

## Known follow-ups (step 4)

- Month lock (expenses cannot be edited/added for a closed month): planned for step 5.
- Multi-currency: fx_rate and amount_base_minor columns exist; conversion logic not yet implemented.

## Before reporting a task done

1. `composer check` (Pint, Larastan, composer audit).
2. Run the test files you touched; ask Reinder to run the full suite before committing PHP changes.
3. Never add a PHPStan baseline or ignore without approval.
