# VillaOps step 3: Booking.com import (spec)

Status: **approved by Reinder, 17 Dec 2026.**

## 1. Scope

The manager uploads the Booking.com "reservation statements overview" CSV, sees a preview with net income per booking and per month, answers flagged rows, and confirms.

**Not in step 3:** Finance domain, iCal, matching to iCal placeholders, direct bookings, ledger entries, management fee, month close, bookings list, import history screen, a settings screen, Airbnb, a payout CSV reader, Idempotency-Key middleware.

## 2. Rules

All in one class, `Booking/Services/IncomeRules`.

| Rule | Definition |
| --- | --- |
| Income month | Calendar month of the check-out date |
| Income counts | Row has an invoice number and status OK, or cancelled with a final amount above 0. `(not invoiced)`: shown, no income |
| Net | `final - commission - fee - round(commission * vat) - round(fee * vat)`, half up to whole IDR |
| Flag | Counting row where `abs(fee - round(final * fee_rate)) > tolerance` |
| Amount outside Booking (suggested) | `final - round(fee / fee_rate)`, editable by the manager |
| Answer on a flagged row | Management company or owner received it: net unchanged. Nobody received it: net minus the outside amount. Unanswered: net unchanged. A too-high fee is flagged as "check this fee", without this question. A cancelled booking with an amount is always flagged |
| Month total | Sum of net of the counting rows in that month |

Settings per villa, columns on `properties`: VAT 11%, payment fee 2.3%, tolerance 1,000 IDR, Booking.com hotel id. The three numbers are column defaults, so the villa already on staging and production gets them from the migration. The hotel id starts empty, is filled by the first confirmed import, and every later file must match it.

## 3. Reading versus rules

```
file -> BookingComStatementReader -> StatementRow[] -> ImportPlanner -> IncomeRules
        (columns, dates, decimals)   (neutral DTO)     (new / changed /  (net, month,
                                                        same / blocked)   counts, flag)
```

- Only the reader knows Booking.com's column names and formats. It parses with `league/csv`.
- Required columns do not include booker or guest name (the October golden fixture has neither). Guest name is read when present.
- A payout CSV later is a second reader producing `StatementRow`, with a nullable `payout_date`. Switching to payout date is a change to the income month rule. Joining payout rows to imported bookings is designed when we have that file.
- Controllers, the Action, the Query and the PWA contain none of the rules.

## 4. Re-import

A booking is identified by villa + `booking_com` + booking number.

| In the database | In the file | Result on confirm |
| --- | --- | --- |
| Nothing | Any row | Created |
| Same values | Same values | Nothing written |
| Not invoiced | Invoiced | Updated, income starts counting |
| Not invoiced | Not invoiced, other values or cancelled | Updated, still no income |
| Invoiced | Not invoiced (an older file) | Ignored. Invoiced never goes back |
| Invoiced, open month | Other values or cancelled | Preview shows old and new, confirm replaces it. Cancelled with final 0: no income |
| Invoiced, closed month | Other values or cancelled | Closed month untouched. The difference becomes an adjustment in the first open month: step 3 detects and shows it, step 5 posts it. Same for a booking first invoiced after its month closed |
| A booking | Booking is absent from the file | Nothing. A file covers only a date range |

An answer on a flagged row is kept while final amount and fee stay the same. If either changes, the row is asked again.

The confirm is one transaction. An import that writes something also creates one `statement_imports` row and keeps the CSV on the private local disk. An import that changes nothing records nothing.

## 5. Changing a rule or setting later

- **Stored:** facts from the file and the manager's answers.
- **Calculated on read while the month is open:** net, income month, counts, flag.
- **Open months, including already imported bookings:** a change applies at once, with no re-import or recalculation command.
- **Closed months:** never change. Step 5 calls a Booking Action that writes `closed_month` and `closed_net_minor` on each booking in the month. A row with those set is read from them.
- Step 3 adds the two columns and tests that a frozen row ignores a setting change. Nothing sets them until step 5.

## 6. API

Authorization: new ability `manage` on `PropertyPolicy` (superuser, or `PropertyAccess::Manage` for that villa), checked in the first line of the Query and of the Action.

| Who | Result |
| --- | --- |
| Superuser, manager with Manage | Allowed |
| Owner or staff linked to the villa | 403 |
| Same account, not linked to the villa | 404 |
| Another account | 404 |

There is no property scoping trait, so every read and write of bookings and incomes filters on the route's `property_id`, and `account_id` is set explicitly on create.

**`POST /api/v1/properties/{property}/statement-imports/preview`** (writes nothing)

- Request: multipart, `file`.
- Response: `token`, `summary` (new / changed / same / blocked), `months[]` (month, counting bookings, net), `rows[]` (booking number, guest or null, check-in, check-out, status, invoice number, final, commission, fee, net or null, income month, counts, change type, old values if changed, flag with expected fee and suggested outside amount, saved answer).

**`POST /api/v1/properties/{property}/statement-imports`** (confirm)

- Request: multipart, the same `file`, `token`, `answers[]` (booking number, received by, amount). `answers` may be empty.
- The API reads and plans again. Nothing left to write: 200, nothing recorded (this also makes a retry after a lost response safe). Otherwise, if the file, stored bookings or settings differ from the preview: 409, preview again.
- Response: summary and month totals after the import.

**Validation**

- DTO `rules()`: file required, CSV, max 2 MB; token required; answer value in the allowed list; amount an integer from 0 to final.
- Whole file rejected (422): a required column is missing, another hotel id, currency is not the villa's, the same booking number twice.
- Row blocked and shown, other rows continue: unknown status, unreadable date or amount, invoiced OK row without a payment fee.

**Events:** none.

## 7. Database

| Table | Change |
| --- | --- |
| `bookings` | New: id, account_id, property_id, kind, status, source, check_in, check_out, guest_name?, ota_reservation_number. Unique on (property_id, source, ota_reservation_number). The overlap constraint waits for step 6 |
| `booking_incomes` | New: id, account_id, property_id, booking_id unique, invoice_number?, currency, final_minor, commission_minor, payment_fee_minor?, outside_received_by?, outside_amount_minor?, closed_month?, closed_net_minor? |
| `statement_imports` | New: id, account_id, property_id, user_id, file_name, file_path, file_hash, created_count, changed_count, created_at |
| `properties` | New columns: income_vat_bp default 1100, payment_fee_bp default 230, payment_fee_tolerance_minor default 1000, booking_com_hotel_id null |

Replaces `payout_imports`, `payout_import_rows` and `booking_payments` from the schema doc for this step.

## 8. Files

**New**

```
api/app/Domains/Booking/
  Providers/BookingServiceProvider.php
  Routes/api.php
  Database/Migrations/..._create_bookings_table.php
  Database/Migrations/..._create_booking_incomes_table.php
  Database/Migrations/..._create_statement_imports_table.php
  Database/Factories/BookingFactory.php, BookingIncomeFactory.php
  Models/Booking.php, BookingIncome.php, StatementImport.php
  Enums/BookingKind.php, BookingStatus.php, BookingSource.php,
        OutsideReceiver.php, ImportChange.php
  DataTransferObjects/StatementRow.php, PreviewStatementImportData.php,
                      ConfirmStatementImportData.php
  Queries/StatementImportPreviewQuery.php
  Actions/ConfirmStatementImportAction.php
  Http/Controllers/StatementImportController.php
  Http/Resources/V1/StatementImportPreviewResource.php, StatementImportResultResource.php
  Services/IncomeRules.php                       (deviation: folder)
  Services/ImportPlanner.php                     (deviation: folder)
  Services/Readers/StatementReader.php           (deviation: folder; interface)
  Services/Readers/BookingComStatementReader.php

api/app/Domains/Property/
  Database/Migrations/..._add_booking_import_settings_to_properties_table.php

api/tests/Domains/Booking/
  IncomeRulesTest.php, StatementImportTest.php, StatementImportPolicyTest.php
  fixtures/booking-com-statement.csv             (your file without guest names)

pwa/src/domains/booking/
  api.ts, queries.ts, routes.ts
  types/StatementImport.ts
  pages/StatementImportPage.vue
  components/StatementImportRow.vue

bruno/booking/
  statement-import-preview.bru, statement-import-confirm.bru
```

**Existing files that change**

| File | Change |
| --- | --- |
| `Shared/.../BaseData.php` | `fromRequest()` includes uploaded files. Today it uses `$request->all()`, which the report says leaves them out |
| `Property/Policies/PropertyPolicy.php` | Add `manage` |
| `Property` model | The four new columns |
| `api/bootstrap/providers.php` | Register `BookingServiceProvider` |
| `api/composer.json`, `composer.lock` | Add `league/csv` (free; not installed today) |
| `api/tests/Arch/ArchTest.php` | One rule: Booking never imports Finance |
| `pwa/src/boot/api.ts` | Send `FormData` without the JSON content type |
| `pwa/src/router/routes.ts`, `en.json` | Route `/money/import` added under MainLayout; link in the AppHeader avatar menu (temporary); strings |

## 9. Screen: Import (manager, avatar menu on mobile — temporary entry point)

- **Step 1:** pick file.
- **Step 2, preview:** rows grouped by income month, newest first. Month header: month, number of counting bookings, net total.
- **Row, always visible:** guest name or booking number (wraps), check-in to check-out, net right-aligned, one badge: New, Changed, Not invoiced, Cancelled, Check payment, or Blocked.
- **Row, on tap:** booking number, invoice number, final, commission, fee, old and new values if changed, reason if blocked.
- **Flagged row:** open by default. Expected fee, actual fee, amount field (prefilled) and the choice: management company, owner, nobody.
- **Filters:** "Needs attention" (changed, flagged, blocked) and "All". Default: All. Unchanged cancelled rows hidden until "Show cancelled" is on.
- **Actions:** Confirm import, Cancel. ConfirmDialog only if the import changes or cancels an invoiced booking. Nothing to write: "Nothing to import", no Confirm button. No delete.
- **Mobile:** flat full-width list at 390px, no horizontal scroll. Desktop: the same rows in cards. `ResponsiveList` does not exist yet and is **not built in this step**: grouped, expandable preview rows are a poor first case for it.
- **Offline or failed:** message and a retry button. No queue.
- **Labels:** all through i18n. No calculation in the PWA.

## 10. Tests

Basic, plus the safety-critical ones. PostgreSQL.

1. Your file gives these month totals:

   | Month | Bookings | Net IDR |
   | --- | ---: | ---: |
   | 2026-07 | 2 | 5,933,732 |
   | 2026-08 | 9 | 24,140,717 |
   | 2026-09 | 4 | 8,344,309 |
   | 2026-10 | 8 | 31,086,645 |
   | 2026-11 | 0 (3 not invoiced) | 0 |

2. Exactly one flag: 6812071194, suggested outside amount 5,000,000.
3. Same file confirmed twice: second run writes nothing.
4. Not invoiced to invoiced: one booking, income starts counting.
5. Older file after newer: invoiced stays invoiced.
6. Changed and cancelled between uploads, per section 4.
7. Changing the VAT setting changes an open row and not a frozen one.
8. Stale token: 409. Failure halfway: nothing written.
9. Policy matrix for both endpoints (the four cases in section 6).
10. Resource shape tests for both Resources. No browser tests.

**Gate:** on staging, on a phone, the manager imports the file and October shows 31,086,645 IDR.

## 11. Decisions (approved 17 Dec)

- A fee is flagged when it is more than 1,000 IDR away from `round(final * 2.3%)`, either direction.
- Money the owner received directly counts as income, and the management company earns its 15% on it. Step 5 books the amount as already paid to the owner.
- Money nobody received is deducted from income, so no fee is earned on it.
- A month with an unanswered flag cannot be closed (enforced in step 5).
- A rule or setting change applies at once to all open months, including imported bookings.
- Import history and the uploaded CSV are kept.
- The import lives in the Booking domain, with a `Booking/Services/` folder (deviation from `architecture.md`).
- File upload support is fixed in `BaseData` and the PWA api client.
- No Idempotency-Key middleware in this step.

## 12. Docs that change after approval

Through `/sync-context`, per item. Nothing is edited now.

| Doc | Change |
| --- | --- |
| Roadmap | Revenue date to check-out month (goal, money rules, answered 29 Nov, "Settled here"); source file is the reservation statements overview; step 1 status; steps 1 and 3 no longer wait for a payout CSV; step 3 scope and gate |
| Technical plan | Constraints table, 3.1 domain table (import is in Booking), D10, D13a, D23 payout tests, section 5 Finance and Booking trees, section 8 revenue line, section 9 steps 1 and 3, open 4b |
| Database schema | Section 2, section 3 property columns, section 4 (bookings, `booking_incomes`, `statement_imports`), section 7 import tables, section 8 `gross_minor` comment, section 12 posting rules, section 14, open 5a and 5b |
| Manager flows | Sections 4, 5, 13, 14, 18 |
| Owner flows | Sections 3 and 5 (payout date) |
| UX/UI plan | Section 6.1 Payout upload row, section 9 tap budget if it changes |
| Business plan v2 | Header note and section 3.1 (payout date) |
| `architecture.md` | Deviation line for `Booking/Services/` |
| `api/CLAUDE.md`, `pwa/CLAUDE.md` | Idempotency-Key and `ResponsiveList` described as not built yet |

## 13. Notes for later steps

- **Golden test (step 5).** It plans to call `importBookings($villa, path, '2026-10')`, which is not the API in this spec. The calls get rewritten on activation; the assertions stay. It also encodes "status not OK means no income", which changes under this spec (a cancellation with an amount counts). Its October numbers are not affected.
- **Months before go-live (step 5).** The file contains July to September and the owner balance starts from the October closing balance. Those months must be treated as closed, or that income counts twice.
- **Direct bookings (step 6).** Current docs count them on the payment date. Whether they follow the check-out rule is open.
- **Project instructions** say the Finance vs Booking order is not decided. It is: Finance may use Booking, never the reverse (technical plan, open decision 26).

## 14. Build budget

3 build prompts (schema + rules; API; PWA) and at most 3 fix prompts. At 6 we stop and you decide whether to cut scope. The number is an estimate.
