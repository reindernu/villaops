# VillaOps roadmap: MVP that replaces the Google Sheet

Nov 29, 2026 · @Reinder

> **Changed 24 Dec 2026 (income month rule, payout and transfer wording).** Questions section: "revenue posts on the payout date" corrected — revenue counts in the check-out month (decided step 3, 17 Dec 2026). Conflicts section updated to match. "Payout" = OTA to manager; "transfer" = manager to owner.
>
> **Changed 5 Dec 2026 (owner-paid costs, step 2 status, password reset).** Step 2 status updated: API Identity and Property domains committed on `feature/auth-core`; PWA auth and login screen done (uncommitted, same branch); open: CI, VPS deploy, Backblaze backups. Step 4: owner-paid costs added to scope (superuser-only, no ledger entry). Password reset added as go-live gate.
>
> **Changed 3 Dec 2026 (logins and design files).** Superuser and staff logins are in the MVP (step 2, Core row, "Who uses it"). Staff screens (tasks, planning) remain at stage C.
>
> **Changed 1 Dec 2026.** One `villaops` repository with `api/` and `pwa/`; one web address; hosting on the existing Hostinger VPS without Forge or Ploi; receipts and PDFs stored locally on the VPS with backups to Backblaze; everything free, so no paid extractor model.

> **Changed 2 Dec 2026.** Every build step now has a **Status** line, kept up to date by `/sync-context`. OpenAPI generation stays after the MVP (about 10 endpoints), as in the technical plan, D6.

## Goal

The MVP replaces the management company's Google Sheet for Villa Agapanthus, with much easier data input. The money comes in from the monthly Booking.com reservation statements overview CSV (Airbnb later; a separate payout CSV may replace or supplement this in a later step), costs come from receipt photos, and the statement builds itself. The data model is ready for many villas and later many companies, but the MVP shows none of that. Re-cut again on 29 Nov.

**Who uses it:**

- **Superuser (Reinder):** full access; passes every policy but never bypasses Action rules or database constraints.
- **Manager (the villa management company):** imports the monthly payout CSV, logs costs, closes the month, records transfers to you.
- **Staff:** logs in now and sees one empty screen. Staff screens (tasks, planning) are at stage C.
- **Owner (you):** sees all confirmed expenses of their villas and reads bookings and finalized statements; adds, edits and deletes their own owner-paid expenses.

**Done means:**

- Importing the October 2026 Booking.com payout CSV plus October's costs reproduces the sheet's October result (16,261,013 IDR) to the rupiah. This is the golden test.
- The manager closes two live months in the app, each in under an hour, without the Google Sheet.
- No booking income is typed by hand except direct bookings.

**Why the company would use it:** the income list comes from the CSV instead of being typed, costs come from receipt photos, the 15% fee is calculated once, and the balance carries over. The September sheet charged the fee twice; the app makes that impossible.

## Ready for many villas, without building for them

The MVP runs one villa, but adding villas later must be quick. That is done in the data model and the code, not in screens.

**In the MVP (costs almost nothing):**

- `account_id` and `property_id` on every table, as the schema already has.
- Every per-villa value is a setting on the villa, not a constant: fee rule (15%), PB1 rate (0%), currency, iCal feeds, CSV import mapping.
- Every query scoped by account and villa through one policy layer, with a test that one villa's owner never sees another villa.

**Not in the MVP:** add-villa screen, all-villas list, portfolio reports. Villa selector built 24 Dec 2026. Villa 2 is added with a seed command until the add-villa screen is built at stage B.

**Guardrails, so it stays small:** one villa live, no history import, one company, and nothing new until the company has used it for a month.

## Money rules

These come from working the management sheet and invoices for July to October 2026 ([money model](https://claude.ai/artifact/9gtMSNAawswi56Xqc3tLa6)). Each is a per-villa setting, with the Agapanthus value shown.

| Rule | MVP behaviour | Agapanthus value |
| --- | --- | --- |
| Source of income | The monthly Booking.com reservation statements overview CSV (Airbnb later). Each row matches a booking by reservation number or creates one. Direct bookings are entered by hand. | Booking.com reservation statements overview CSV, imported by the manager (you have no extranet access) |
| Revenue date | Check-out month: income counts in the calendar month of the booking's check-out date. This can switch to the payout date once a payout CSV with a payout date column exists |  *(Changed in step 3: source is the reservation statements overview CSV; revenue counts in the check-out month.)* |
| iCal | Calendar only, for occupancy and later staff planning. It never posts money. | Booking.com now, Airbnb soon |
| Management fee | Percentage of income, direct bookings included, no fee on costs. Posted once, at month finalize. | 15% |
| PB1 (PBJT) | Per-villa rate, posted as an owner cost if above 0 | 0%, you pay it via your own NPWP |
| Float | Amount the company keeps on account for costs | 5,000,000 IDR |
| Owner balance | Carries over month to month, never typed in | Starts from the October closing balance |
| Transfers to owner | Recorded as transfers that reduce the balance | Aug 11,206,509, Sep 0, Oct 16,911,013 |
| Corrections | A closed month is never edited; an adjustment goes into the next open month |  |

Re-importing the same CSV changes nothing: each payout row has a dedupe key, so a file imported twice cannot double the income.

## MVP scope

Five modules for one villa. Items marked (guess) are my reading and need your yes.

| Module | In the MVP | Left out for now |
| --- | --- | --- |
| Core | One account, one villa (multi-villa ready in data), manager, staff, superuser and owner logins. Sanctum token auth. English only. | Add-villa screen, staff screens, signup, billing |
| Statement import | Upload the monthly Booking.com reservation statements overview CSV, preview the rows, match them to bookings by reservation number, confirm. Duplicate rows rejected. Airbnb CSV as a second mapping once the villa is listed. | Automatic fetching from Booking.com |
| Calendar | iCal import per feed every 15 minutes, a month calendar of stays, overlap flags. Direct bookings added by hand. | Holds, booking requests, rate plans, staff tasks |
| Expenses | Add expense with receipt photo, extracted by your Laravel extractor into a draft the manager confirms. Presets without a price (laundry, cleaning, pool, garden, electricity and so on), so the manager taps a preset and types only the amount. Categories, vendors. | Offline queue, typed tax lines |
| Ledger and statement | Append-only ledger, fee at finalize, owner balance, float, transfers, the monthly invoice to the owner as a PDF with DomPDF (it replaces the invoice they now make by hand), month lock, adjustments. | Portfolio reports |

**Website API:** moved out of the MVP (my recommendation). July to October had one direct booking, so typing it in is faster than building the API. It returns at stage B, or earlier if direct bookings grow.

**Repositories:** two. `villaops` holds the Laravel API in `api/` and the Quasar PWA in `pwa/`. The app talks to the API only through `/api/v1`, and one prompt may cover both folders, API first. `laravel-data-extractor` stays separate (your extractor as a Composer package, built first as step 0; see the [Laravel Extractor technical design](https://claude.ai/artifact/WdTH6fWJxTB1TWjqrNGmrQ)). The Costs domain talks to it through a small receipt-reader interface, so the package stays standalone and the model can change without touching VillaOps. The starting folder structure is in section 4 of the technical plan.

**Hosting:** the existing Hostinger VPS, managed by you, without Forge or Ploi. One web address: `/api` goes to Laravel, everything else to the app. Receipts and PDFs are stored on the VPS; database and files are backed up to Backblaze.

**Stack kept:** Laravel API with Actions as the single write door, Quasar PWA, PostgreSQL, money in minor units, client UUIDs, Pest tests on real Postgres.

**Stack cut:** OpenAPI generation (hand-written TypeScript types and Pest shape tests until then), endpoint generators, Redis, web push, WhatsApp, offline queue, demo data on staging (staging is live from step 2).

## Build order

Step 0 comes first: the extractor is built as its own package with API endpoints, following the Laravel Extractor technical design. It runs while the payout CSV is still missing. Then seven steps. You check steps 1 to 6 yourself. The management company gets the app at step 7, once it already replaces their sheet. No week estimates until step 2 shows the pace.

- **Status, step 0:** `v0.1.0` is tagged and installed as a Composer dependency in `api/`. Whether the extractor itself is finished: unknown (tracked in its own project).

1. **Golden test.** Turn the October check into a test: the October payout CSV, October costs, and the expected result of 16,261,013 IDR. Gate: the test exists and fails because there is no code yet. It lives in `villaops`, so while the CSV is missing, step 2 goes first.
   - **Status:** Golden test file exists as a TODO (`tests/Golden/OctoberStatementTest.php`), fixtures committed (`october-2026/bookings.csv`, `costs.csv`); implementation in step 5.
2. **Skeleton.** The `villaops` repo, CI with Pint, PHPStan and ESLint, auth, account, villa with its settings, manager, staff, superuser and owner logins with access tests, deploy to staging and production on the Hostinger VPS, backups to Backblaze with a tested restore before real data. Gate: the manager logs in on a phone.
   - **Status:** login, account, villa and roles committed (API and app); CI and deploy done; backups working on staging; production mail working; gate (manager logs in on a phone): not tested
3. **Statement import.** Upload the Booking.com reservation statements overview CSV, preview rows grouped by check-out month, match to bookings by reservation number, confirm. Gate: manager imports the file on a phone on staging.
   - **Status:** Built: Booking API and the PWA import screen. Gate (manager imports the file on a phone on staging) not yet verified.
4. **Expenses.** Receipt photo, extraction into drafts, categories, vendors, recurring costs. Owner-paid costs (`paid_by = owner`): no ledger entry, invisible to the owner balance, statement and fee. Owner adds, edits and deletes their own; manager and staff see but cannot add or change them (D32). Gate: October's costs entered from receipts match the sheet's cost total.
   - **Status:** not started; needs the extractor model decision (see Still open).
5. **Ledger and statement.** Fee at finalize, owner balance, float, transfers, PDF, month lock. Gate: the October golden test passes to the rupiah, and finalizing twice cannot post the fee twice.
   - **Status:** not started.
   - Note (17 Dec 2026): the golden test calls are rewritten here and encode "not OK = no income"; months before go-live are closed in this step.
6. **Calendar.** iCal import, month calendar, overlap flags, direct bookings by hand. Gate: a week of real stays appears without retyping.
   - **Status:** not started.
   - Note (17 Dec 2026): whether direct bookings follow the check-out month rule is open for this step.
**Before go-live — password reset.** Laravel built-in password reset with an outgoing mail driver: `POST /auth/forgot-password` (sends a reset link by email) and `POST /auth/reset-password` (validates the token, sets the new password, deletes all the user's tokens). Two PWA screens: enter email address, enter new password. All existing tokens for the user are revoked after a successful reset. Gate: manager and owner can reset their passwords from the login screen.

7. **Go live.** Hand over to the management company. Gate: two live months closed in under an hour each, without the Google Sheet.
   - **Status:** not started.

The calendar moves after the money steps because it never posts money, so it can't block the golden test.

## Rollout and the SaaS path

After the MVP, villas go live in widening rings, and each ring has to work before the next starts.

| Stage | What gets built | Gate to the next stage |
| --- | --- | --- |
| A. Agapanthus live | The MVP | Two clean months |
| B. 2 to 3 more villas of the same company | Add-villa screen, owner logins per villa, website API | One clean month each |
| C. All their villas | Staff scheduling on top of the iCal calendar, all-villas list | The company stops using the sheet |
| D. A second management company (SaaS) | Signup, billing, company isolation tests | A pilot company closes its own month |

**Done now, so SaaS stays cheap later:**

- `account_id` on every table, and every query scoped by account through one global scope and policy, with tests that one account never sees another's data.
- Nothing tied to one company in code: fee rules, PB1 rate, categories and currency are settings per account or villa.
- Users belong to an account; roles are per account, so one person can later be in two companies.

**Left for later, on purpose:** signup, billing, a company switcher, per-company branding, subdomains, and a separate database per company (not planned at all, per D9).

## Deferred and when it returns

| Feature | Returns at | Why it waits |
| --- | --- | --- |
| Add-villa screen, owner logins for other villas | Stage B | One villa needs none of it; the data model is ready. Villa switcher built 24 Dec 2026. |
| Website API | Stage B, or sooner if direct bookings grow | One direct booking in four months |
| Staff app, tasks, planning, cancel and cover | Stage C, sooner if that is the company's biggest time sink | Needs the iCal calendar first, which the MVP builds |
| Push notifications, WhatsApp | With the staff app | The manager checks the app daily |
| Holds, booking requests, rate plans | With the website API | The website keeps its own flow (guess) |
| Automatic payout fetching | After stage C, if Booking.com offers it | A monthly upload takes a minute |
| Offline write queue | When a real failure shows up | A retry button is enough to start |
| Typed tax lines | After an accountant check | PB1 is 0% for Agapanthus |
| OpenAPI generation (Scramble) | After about 10 endpoints | Hand-written types plus Pest shape tests guard drift until then. Needs static DTO `rules()` (technical plan, D5 and D6) |
| Endpoint generators (scaffolding) | After about 10 endpoints | Generators should copy a pattern that exists |
| Browsershot | When DomPDF falls short | No Node or Chromium on the server |
| Signup, billing, auto FX | Stage D | SaaS work |

## Conflicts with business plan v1 and other docs

Business plan v2 replaces v1. Move v1 to an `archive/` folder before any repo exists, so Claude Code never reads it as current.

| Topic | Business plan v1 | v2 and technical plan | This roadmap |
| --- | --- | --- | --- |
| Frontend | Vue 3 with Inertia, Bootstrap | Standalone Quasar PWA over an API | v2 |
| Database | MySQL | D1 open, schema is Postgres-only | PostgreSQL; close D1 |
| Search | Meilisearch | Not mentioned | None |
| Staff dispatch | WhatsApp Cloud API first | Staff PWA, WhatsApp as fallback | Neither until stage C |
| First phase | Bookings, expenses and PDF statement together | Costs and ledger only; bookings phase 2, statements phase 4 | Close to v1: bookings, expenses, ledger and statement together |
| Fee formula | Gross minus commission minus expenses | Adds OTA commission as its own line | v2, with the fee at 15% of income per the October check |
| Timeline | 4 phases over 12 weeks | 6 phases, indicative | No dates until step 2 sets a pace |
| Pricing | Tiers and a flat per-villa fee | Same inconsistency, undecided | Out of scope until stage D |

**Settled here:** the fee posts once at finalize, never at the repeatable "statement built" step (review conflict 6, and the September double fee). Revenue counts in the check-out month (changed step 3, 17 Dec 2026), so `settled` follows `completed` (review conflict 8). No holds in the MVP, so reserved-to-booked on payment (conflict 5) does not arise.

**Still open:** the Operations-on-Booking dependency rule (review conflict 3) matters at stage C. Review conflict 4, the missing `source` column for manual versus CSV payouts, now matters in the MVP: add the column in step 3.

## Questions

**Answered on 29 Nov:**

- You are the owner and supervise. The management company holds the money, keeps a 5,000,000 IDR float, and is the main user.
- The MVP replaces the Google Sheet with easier input. Multi-villa is ready in the data model, not in screens.
- Money comes from the monthly Booking.com reservation statements overview CSV (Airbnb later). Revenue counts in the check-out month of the booking (decided step 3, 17 Dec 2026). iCal is for the calendar and later staff, never for money.
- Fee: 15% of income, direct bookings included. PB1: 0%, paid by you via your NPWP.
- Test month: October 2026, result 16,261,013 IDR.
- Receipt extraction uses your Laravel extractor; model still to pick.
- No paid third-party software.

**Still open:**

- [ ] **Sample payout CSV:** asked again on 29 Nov, no answer yet. It's up to the management company, so we wait. Steps 2 and 4 can start without it. Step 3 is complete (uses the reservation statements overview CSV from the Booking.com extranet). Step 1's golden test fixture uses that same file.
- [ ] **Extractor model:** Gemini lagged and Qwen 3 was messy. You want to test on free tiers first. Candidates: Gemini Flash on the AI Studio free tier (free-tier data is used by Google), Qwen 3.8 27B on Groq, and GLM-4.6V-Flash on Z.ai. Prompt tuning needs many runs, so tune on a fixed set of about 20 receipts with the correct answers written down, and cache results by image, prompt and model so a rerun only calls the API when the prompt changes. Groq for iteration, Gemini as a second opinion, local Ollama for unlimited runs. Restaurant menus belong to the extractor package, not the VillaOps roadmap. No paid fallback (decided 1 Dec): if free tiers fail, the manager types the cost in. Needed before step 4.

**Also answered on 29 Nov:** website API out of the MVP. The management company has agreed to use the app, as long as it means less work. Their biggest time sink is manual work: receipts, a simple cost form with prefilled items, seeing bookings from iCal, and the monthly invoice, which they now make by hand.

**Answered on 1 Dec:** repositories are `villaops` (`api/` and `pwa/`) and `laravel-data-extractor`. One web address. Existing Hostinger VPS. Local file storage, backups to Backblaze. Everything free.
