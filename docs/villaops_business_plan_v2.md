# Business Plan: VillaOps (v2)

> **Changed 27 Dec 2026 (navigation tabs).** Section 5.2: manager tabs updated to Today · Inbox · Calendar · Finances · Tasks; staff tabs updated to Today · Calendar (stage C).
>
> **Changed 24 Dec 2026 (owner navigation, income month rule).** Section 5.2: owner tabs updated to Home · Calendar · Finances. Income counts in the check-out month (decided step 3, 17 Dec 2026, now explicit).
>
> **Changed 3 Dec 2026 (logins and design files).** Section 1.5: design is Google Stitch HTML plus `DESIGN.md`. Section 4.7: owner links removed. Section 5.3: Claude Code follows `DESIGN.md` and the Stitch HTML for looks, using Quasar components; no screenshots. Phase table row 4: owner links removed.
>
> **Changed 29 Nov 2026.** v2 now replaces v1, which moved to `archive/`. The roadmap doc of 29 Nov is the current plan for scope and build order; where this plan differs, the roadmap wins. Updated here: PostgreSQL (not MySQL); the management company holds the money and is the main user, the owner is read-only; income comes from the monthly Booking.com reservation statements overview CSV (Airbnb later) and counts in the check-out month (changed 17 Dec 2026); iCal is calendar only; the fee is 15% of income, posted once; PB1 is 0% (the owner pays it via their own NPWP); the owner balance carries over; the receipt extractor is the `laravel-data-extractor` package; the website API is out of the MVP; three repos (`villaops-api`, `villaops-app`, `laravel-data-extractor`); no paid third-party software. The phase table in section 7 is replaced by the roadmap's steps 0 to 7 and stages A to D. Sections 3.1, 3.2, 3.4, 3.5, 4.2, 7, 8 and 9 were touched; the rest (vision, market, staff operations) still reads as the long-term plan; pricing (section 6) is unchanged and out of scope until stage D.

Updated to reflect the decisions made during the architecture and UX sessions. Companion documents: `villaops-ux-ui-plan.md`, `villaops-flows-manager.md`, `villaops-flows-staff.md`, `villaops-flows-owner.md`.

---

## 1. Executive Summary

### 1.1 Product Vision

**VillaOps** is a mobile-first operations and money workspace for people who run private villas in Bali: independent managers, boutique agencies and co-hosts handling **2 to 15 properties**.

Global property management systems focus on channel distribution. VillaOps focuses on what managers do every day around the bookings: scheduling staff, tracking every cost, and producing the numbers owners ask for:

$$\text{Gross Revenue} - \text{OTA Commission} - \text{Itemized Costs} - \text{Management Commission} = \text{Net Owner Transfer}$$

It combines four things in one app:

1. **Availability and direct bookings** with a booking calendar for your own website, kept in sync with Airbnb and Booking.com through iCal.
2. **Operations:** turnover, recurring and one-off tasks, assigned to staff who get their own Today and schedule screens.
3. **Costs and ledger:** recurring and one-off costs, receipts by camera, taxes, and a full ledger.
4. **Statements and invoices:** monthly owner statements and management invoices (including the manager's commission) exported as PDF.

### 1.2 Strategy: your own villa first

The product is built and proven on **your own villa(s) and your own website** before it is offered to anyone else.

- The first success measure is practical: **close one month of books for your own villa, from a phone and a laptop, in under an hour, with numbers you trust.**
- The first users are you and your staff. Pilot managers follow only after that works.
- Anything that does not help run your own villa waits (self-serve signup, Stripe billing, marketplace link).

### 1.3 Target Audience and Ideal Customer Profile

- **Primary target (later):** independent villa managers, local boutique agencies and expat co-hosts managing 2 to 15 villas in Bali (Sanur, Canggu, Ubud, Pererenan, Bukit).
- **Core pain points:** bookings spread over several OTAs with iCal and manual logs; paying local suppliers in IDR cash or QRIS; guests paying in foreign currencies; staff coordinated over chat; and monthly owner statements built by hand in Excel.

### 1.4 Roles

| Role | Device | Main jobs |
|---|---|---|
| **Manager** | Phone and laptop | Decide what arrives (booking requests, draft costs), plan staff, close the month |
| **Staff** | Phone only | See who does what and when, work tasks, cancel when sick, log costs |
| **Owner** | Phone, read-only | See the villa, the calendar and finalized statements |

All roles span multiple villas.

### 1.5 Technical Setup

- **Lead architect and developer:** full-stack engineer (Laravel, Vue).
- **AI coding partner:** Claude Code for scaffolding Actions, DTOs, migrations, tests and Vue pages.
- **Design:** Google Stitch for the visual system and key screens, kept in `docs/design/stitch/` (HTML, for looks only) and `docs/design/DESIGN.md` (style guide and design tokens). Claude Code reads these as the visual reference.

---

## 2. Market Analysis and Value Proposition

### 2.1 Competitive Landscape

| Dimension | Enterprise PMS (Cloudbeds, Guesty) | Budget channel tools (Beds24, Kiyo HQ) | **VillaOps (target position)** |
| :--- | :--- | :--- | :--- |
| Primary focus | Multi-channel OTA distribution | Channel syncing, low-cost booking | Operations, costs and owner payout |
| Target portfolio | 20+ units, boutique resorts | 1 to 30 rooms | 2 to 15 independent villas |
| Owner reconciliation | Manual exports or costly add-on | Basic or none | **One-tap monthly statement and management invoice (PDF)** |
| Staff scheduling | Email or desktop interface | Minimal | **Staff app: Today, schedule, cancel and cover flow** |
| Expense tracking | Complex accounting entries | None | **Receipt by camera, tagged to the villa** |
| Pricing | High base fee plus percentage | Per-room tier | See section 6 (to be validated) |

Other small-host tools exist (for example Smoobu and Lodgify). Check current features and pricing before positioning, because the differentiation below must hold against them, not only against enterprise systems.

### 2.2 Core Differentiators

1. **Three-way money reconciliation:** every booking and cost flows into one ledger that produces the owner statement and the management invoice.
2. **Bali operating context:** IDR receipts, cash and QRIS payments, multi-currency guests, and a ledger that records the original amount, currency and rate.
3. **Operations built in:** staff schedules, turnover tasks and a cancellation and cover flow, rather than a separate chat group and spreadsheet.
4. **Direct bookings safely alongside OTAs:** holds that block dates immediately, plus an outbound iCal feed so Airbnb and Booking.com close the same dates.

---

## 3. Product Scope

### 3.1 Booking and availability

- Bookings come from OTAs via **iCal import** (dates only), from the website calendar, and from manual entry.
- **Statuses:** `requested` (website request, dates held, short expiry), `reserved` (accepted, awaiting payment, held, longer expiry), `booked` (confirmed), then `completed` and `settled`; plus `declined`, `expired`, `cancelled`.
- `requested` and `reserved` both block the website calendar and the outbound iCal feed. Neither counts as revenue, occupancy, ledger entries or turnover tasks until `booked`.
- An expiry job releases forgotten holds. Extending a hold is one tap.
- Holds are loud in the UI: pinned at the top of the Inbox, with a countdown chip that turns amber and then red.
- **The monthly reservation statements overview CSV (Booking.com now, Airbnb later) is the source of income**, uploaded by the management company. Rows match bookings by reservation number or create them, and income counts in the check-out month. Manual amounts exist only for the rare direct booking. iCal brings dates only and never posts money. (Changed 17 Dec 2026. Holds, expiry and rate plans in this section are stage B.)
- Per-date-range **rate plans** with a "what to set on Airbnb and Booking.com" view (no paid channel manager).
- Conflicts between an iCal import and a hold flag both and notify the manager; nothing is overwritten silently.

### 3.2 Website integration

**Out of the MVP (agreed 29 Nov 2026):** one direct booking in four months, so it is typed in by hand. The integration below returns at stage B.

The website booking calendar is a view onto the app, not a separate system. It reads a public availability endpoint and posts booking requests, which arrive as `requested` holds. Because the website is Laravel and Livewire, the calendar stays there for now (or becomes a small Vue widget later); the admin app does not use Livewire or Filament.

### 3.3 Operations: tasks and staff scheduling

- Tasks come from three sources: **booking triggers** (turnover and mid-stay cleans), **recurring rules** (pool, garden) and **manual one-offs** (maintenance).
- Generated tasks can have a default assignee; otherwise they land in an **unassigned list**. Staff are only notified when a task is assigned.
- **Planning board:** one day at a time on mobile, with conflict warnings (double booking, day off, outside working days, turnover after the next check-in).
- **Staff screens:** Today (task cards with access notes, checklist, photo, status buttons) and Week with **Mine** and **Team** views, so staff see when they work and who else is in the villa.
- **Cancellation:** staff can cancel a task or the whole day with a reason. The task returns to unassigned, the manager gets an urgent alert, and the assign picker lists free staff for cover. **Days off** marked by staff feed the same availability check.
- Notifications are preference-driven (per type, quiet hours, master switch). Web push is the first channel; **WhatsApp is the fallback** for staff who do not install the app.
- Booking changes update untouched generated tasks automatically and flag assigned or edited ones.

### 3.4 Costs and ledger

- **Recurring cost templates** (fixed amounts auto-confirm; variable amounts create drafts), **per-checkout costs**, and **one-off costs**, tagged to a villa, vendor and category.
- Receipt capture by camera, with the `laravel-data-extractor` package creating **draft expenses** for the manager to confirm.
- **Prefilled cost items without a price** (laundry, cleaning, pool, garden, electricity and so on): tap an item, type the amount.
- Taxes are typed lines (type, rate, base, amount, direction), configurable rather than hard-coded. Confirm local tax treatment with an accountant before fixing defaults.
- **Paid by** (owner, manager, cash) so out-of-pocket costs can be reimbursed through the management invoice.
- An **append-only ledger** records revenue, OTA commission, expenses, commission, taxes and transfers, with original amount, currency, rate and base-currency amount.
- Finalizing a statement **locks the period**. Later corrections become adjustments in the next period.

### 3.5 Statements and invoices

- **Owner statement (the invoice PDF):** opening balance, income, costs, management fee, result, transfers to the owner, closing balance. Generated automatically at month close; it replaces the invoice the management company makes by hand.
- **Management invoice** as a separate document (commission plus reimbursable costs plus tax on the fee) is later; in the MVP the fee is one line on the statement.
- Commission is a per-villa rule: percentage or fixed, on gross or net, optional markup on costs. Agapanthus: **15% of income**, direct bookings included, posted once at finalize. Commission 0 covers villas you own yourself.
- Monthly, quarterly and yearly overviews are plain aggregates over the ledger.
- **Decided 29 Nov 2026:** the management company holds the money and pays the owner out, so a running owner balance and recorded transfers are part of the first build. PB1 is 0% in the app.

---

## 4. Architecture and Development Strategy

### 4.1 API-first

The Laravel API is the product. The admin app, the staff app, the owner view, the website calendar and any future client are all clients of the same API.

```
              Laravel API  (/api/v1, Actions + DTOs, policies at the boundary)
     Core | Booking | Operations | Costs | Ledger | Statements
                               |
      +------------------------+---------------------------+
      |                        |                           |
 Vue 3 + Quasar PWA     Website calendar            Later: embeddable
 (manager, staff,       (Laravel + Livewire          widget, mobile app,
  owner)                 or Vue widget)              other sites
```

### 4.2 Stack

- **Backend:** Laravel (PHP 8.4), PostgreSQL (settled 29 Nov 2026), queues and scheduler, Spatie MediaLibrary, Sanctum tokens. Meilisearch is removed from the plan: nothing in the product needs it yet.
- **Frontend:** a standalone **Vue 3 + TypeScript + Quasar PWA** in its own repository, using Pinia, Vue Router and TanStack Vue Query. This replaces the earlier Inertia and Bootstrap plan, because Filament, Livewire and server-driven admin screens did not meet the mobile requirement.
- **Contract:** OpenAPI generated from the code, with a generated TypeScript client and types.
- **PDF:** server-side generation, returned as a signed URL.
- **Integrations (MVP):** Booking.com payout CSV import, iCal in (calendar only), the `laravel-data-extractor` package for receipts, DomPDF. **Later:** iCal out, web push, WhatsApp Cloud API, online payment.
- **Repositories:** `villaops-api`, `villaops-app`, `laravel-data-extractor` (built first).

### 4.3 One package, layered domains

One codebase and one package with feature flags per module. Dependencies point one way:

```
Statements -> Ledger -> Costs -> Operations -> Core
                          \-----> Booking ----> Core
```

- **Booking never depends on Costs, Ledger or Operations**, so the website calendar can run alone with only the `booking` module enabled. Events are used only where a dependency would otherwise point backwards (for example `BookingConfirmed`).
- Operations stands alone and treats booking-driven task generation as an optional listener.
- Architecture tests (Pest) enforce the boundaries.
- Splitting into separate packages is only worth it if the **code itself** is ever given to other people. Running it as a hosted service does not require it.

### 4.4 Single write door

Every write goes through one door: the domain **Actions**, reached only through the API.

| Layer | Responsibility |
|---|---|
| Policy (API boundary) | Who may do this |
| Action | What is valid, whoever calls it: locked periods, overlap checks, ledger entries in the same transaction |
| Database | Last defense: foreign keys, unique constraints, ledger entries cannot be updated or deleted |

- No domain model has a public write path outside Actions (enforced by test).
- Actions take an explicit actor for the audit trail.
- A Pest matrix of role by endpoint by expected status catches permission drift.

### 4.5 API conventions

- Client-generated **UUIDs** for anything created on the phone, and an **Idempotency-Key** on every write, so retries and offline replay never duplicate.
- Money as integer minor units plus a currency code.
- Cursor pagination and `updated_since` for delta sync; `ETag` and `If-Match` for edits; `409` for locked periods.
- Aggregates computed on the server.
- Important changes are named actions (`POST /expenses/{id}/confirm`, `POST /tasks/{id}/cancel`), never a raw status patch.
- A separate rate-limited public group for availability, quotes and booking requests.

### 4.6 Data model, key tables

- **Core:** accounts, users and roles, properties, owners, staff members, notification preferences, push subscriptions.
- **Booking:** bookings (with status and `expires_at`), blocks, rate plans, iCal feeds.
- **Operations:** task types, tasks, assignments, recurring rules, triggers, checklist items, photos, task events, unavailable days.
- **Costs:** categories, vendors, cost templates, expenses with typed tax lines and receipts.
- **Ledger:** append-only entries per property, booking and expense.
- **Statements:** owner statements and lines (snapshot), management invoices.

### 4.7 Security and privacy

- Scoped by `account_id` and `property_id` on every table from day one, so the product can become multi-tenant without a migration.
- Owners see only their villas; staff see only their tasks and, in the Team view, colleagues at villas where they have a task that week.
- Tokens per device, revocable by the manager.

---

## 5. Frontend and UX

### 5.1 Principles

Phone first (390px), inbox-driven for the manager, at most three taps for frequent actions, forms as sheets over lists, never color-only status, and one villa switcher that scopes every page.

### 5.2 App structure

| Role | Mobile tabs |
|---|---|
| Manager | Today, Inbox, Calendar, Finances, Tasks, plus a global plus button |
| Staff | Today, Calendar (later, stage C) |
| Owner | Home, Calendar, Finances |

Two shared templates cover nearly everything: a dashboard stack (Today, Money, owner overview) and a list plus sheet (expenses, bookings, statements, tasks, ledger). A single `ResponsiveList` shows cards on mobile and a table on desktop.

### 5.3 Design process

1. Visual system and key screens produced in **Google Stitch**; results kept in `docs/design/stitch/` (HTML) and `docs/design/DESIGN.md` (style guide and design tokens).
2. Iterate until the look is right.
3. Claude Code follows `DESIGN.md` and the Stitch HTML for looks, using Quasar components and flagging anything Quasar cannot build. No screenshots; no separate tokens file.
4. Build the three most important screens first (Today, Inbox, Add expense) as a mock-data prototype and review it on a real phone.

Quasar has no chart component (use Chart.js or ECharts) and no multi-villa timeline in core (verify the QCalendar extension before relying on it).

---

## 6. Business and Monetization Model

### 6.1 Pricing (working hypothesis, to validate)

Avoid per-booking commissions to keep the proposition simple for small managers.

| Tier | Villas | Price | Includes |
|---|---|---|---|
| Starter | 1 to 3 | $29 / month | Bookings, iCal in and out, expense logging, owner statement PDF |
| Pro | 4 to 10 | $79 / month | Staff app and scheduling, notifications, receipt uploads, multi-currency reporting, management invoices |
| Agency | 11 to 25 | $149 / month | Co-host roles, custom PDF branding, priority support |

The earlier plan also showed a flat $12 to $15 per villa in the competitor table. The two models are inconsistent and the right one is unknown. Do not decide until the product has run on your own villa and pilots have said what they would pay.

### 6.2 Financial projection (hypothesis)

- Break-even example: 15 managers on the Pro tier is about $1,185 monthly recurring revenue.
- This is a placeholder until real pilot data exists. Cost of staff time, support and WhatsApp messaging fees are not yet modeled.

### 6.3 Acquisition

Face-to-face onboarding in Bali (Sanur, Canggu, Ubud) with one-on-one migration from Excel, starting with 2 to 3 friendly managers after your own villa has run on it. A link to the Bali Compass ecosystem for service requests is a later option.

---

## 7. Roadmap

**Superseded 29 Nov 2026 by the roadmap doc.** Current build order: 0 extractor package, 1 golden test (October 2026, 16,261,013 IDR), 2 skeleton, 3 payout CSV import, 4 expenses and extraction, 5 ledger and statement, 6 iCal calendar, 7 go live. Rollout: A Agapanthus live, B 2 to 3 more villas (switcher, add-villa, website API), C all the company's villas (staff scheduling), D a second company (SaaS). The old phase table is kept below for reference only.

Time estimates are indicative only. Recalibrate after the first prototype, because actual pace with Claude Code is not yet known.

| Phase | Focus | Deliverables |
|---|---|---|
| **0. Foundations** | API skeleton and prototype | Auth and roles, Core domain, OpenAPI plus generated client, Quasar shell, mock-data prototype of Today, Inbox and Add expense, tested on a real phone |
| **1. Costs and ledger** | Get your own books right | Categories, vendors, expenses with receipt capture, recurring templates, ledger, period overviews, payout CSV import |
| **2. Booking and website** | Availability you can trust | Bookings, holds with expiry, iCal in and out, public availability API, website calendar, booking requests into the Inbox, rate plans |
| **3. Operations** | Staff run on the app | Tasks (booking, recurring, manual), planning board, staff Today and Week (Mine and Team), cancellation and cover flow, days off, push with WhatsApp fallback |
| **4. Statements and owner view** | Close the month | Owner statements, management invoices, period lock, PDF sharing, owner logins |
| **5. Pilots and SaaS readiness** | Prove it beyond your villa | 2 to 3 pilot managers, multi-tenant hardening, onboarding, subscription billing, multi-currency auto-conversion |

Deferred until after phase 4: WhatsApp dispatch beyond the notification fallback, Stripe billing, self-serve signup, the embeddable widget, offline sync beyond the receipt and task queue.

---

## 8. Risks and Open Decisions

### Risks

- **Building a platform before the books are right.** Mitigation: phase 1 targets your own month close first.
- **Component and tooling overhead** of a standalone Vue app compared with a generated admin. Mitigation: build components only when a real screen needs them, and keep plain screens plain.
- **iOS push reliability** for staff. Mitigation: WhatsApp fallback and a later Capacitor option.
- **Competition from small-host tools.** Mitigation: verify them before positioning; the money and operations depth is the differentiator.
- **Tax and accounting correctness.** Mitigation: typed, configurable tax lines and an accountant's review before defaults.
- **Double-booking.** Mitigation: holds, outbound iCal, transaction locks and a re-check on every promotion to `booked`.

### Open decisions

1. ~~Who holds the money~~ Decided 29 Nov 2026: the management company holds it and pays out.
2. Whether an OTA booking or a manual hold wins when iCal brings a conflict (default: manual resolution, both flagged).
3. Whether days off automatically reopen assigned tasks or need manager approval.
4. Whether the "cover needed" broadcast to free staff is built in the first version (default: no).
5. Whether staff can log a cost from a task in the first version.
6. Whether owners see guest first names, and whether the optional work schedule is in version 1.
7. Pricing model: tiers or flat per villa.
8. How much to invest in real offline support beyond a retry queue for receipts and task status.

---

## 9. Success Metrics

- **MVP (roadmap, replaces phase 1):** the October 2026 golden test passes to the rupiah, and the management company closes two live months in under an hour each without the Google Sheet.
- **Phase 1 (old):** one month of your own villa's books closed in under an hour, from phone and laptop.
- **Phase 2:** the website calendar and Airbnb or Booking.com stay consistent for a full month with no double booking.
- **Phase 3:** staff run a full week on the app; unassigned tasks are covered within the target time after a cancellation.
- **Phase 5:** pilot managers close their own month and say they would pay.
