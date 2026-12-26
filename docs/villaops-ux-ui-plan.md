# VillaOps: UX/UI Plan (Quasar, mobile-first)

> **Changed 27 Dec 2026 (navigation, Finances, staff screens, recurring tasks).** Manager tabs: Today · Inbox · Calendar · Finances · Tasks (all five built, non-routable shown disabled). Statement import route: `/finances/import`; stays in avatar menu until Finances is built. Staff tabs: Today · Calendar (stage C). + button actions per role documented. User menu items per role documented. Section 12.1 flowchart updated to new tabs. Sections 2, 3, 6.1, 6.2, 6.4, 8, 9, 11, 12.1 updated.
>
> **Changed 24 Dec 2026 (owner navigation, Finances, income month).** Owner tabs redesigned: Home · Calendar · Finances (replaces Overview · Calendar · Costs · Statements). No More tab: top-right avatar menu handles profile, language, dark mode, contact manager and log out. Villa switcher in the owner header scopes Home, Calendar and Finances; hidden with one villa. Sections 2, 6.3 and 12.4 updated.
>
> **Changed 24 Dec 2026 (villa selector, import entry point).** Villa selector built: global `useVilla` composable, `VillaSwitcher` dropdown, "All villas" default, choice persisted per device until logout. Statement import reached from the avatar menu on mobile (temporary; final placement comes with the money plan). Later list endpoints take an optional villa filter; without it they return all villas the user can access. Add-villa screen stays stage B; `DevSeeder` adds test villas for local development.
>
> **Changed 5 Dec 2026 (login screen spec).** Login screen documented as built: no "Remember me" or "Forgot password?", button "Sign in", inline error messages for all states (section 2).
>
> **Changed 3 Dec 2026 (logins and design files).** All roles log in with email and password. Magic link and PIN login for staff removed. Signed owner links removed. Staff logs in now; staff screens (Today, Week, Me) are at stage C.
>
> **Changed 29 Nov 2026.** MVP scope from the roadmap: two roles (manager = the management company, all input; owner = read-only), one villa, no villa switcher. Manager tabs become Today · Calendar · Costs · Money · More; new pages for receipt capture, the cost form with prefilled cost items, and the payout CSV upload; the invoice PDF is generated at month close. Holds, website requests, rate plans, tasks, the staff app and notifications are **later** (stages B and C); their specs below are kept for then. Sections 1, 2, 6.1, 6.2, 6.3, 7, 9 and 10 were updated; the rest is unchanged.

Scope: the standalone Vue 3 + Quasar PWA that talks to the Laravel API. Three roles (manager, staff, owner), all spanning multiple villas.

---

## 1. UX principles

1. **Phone first.** Design every page at ~390px wide. Desktop adds room, not extra screens.
2. **Inbox-driven.** The manager's job is deciding things that arrive (drafts, requests, tasks). The home screen answers "what needs me?" first.
3. **Tap budget.** Frequent actions take at most 3 taps. Swipes and the FAB replace navigation.
4. **Forms never leave the list.** They open as sheets (QDialog) over the page you were on.
5. **Never color-only.** Every status has a color, an icon and a label.
6. **One villa context.** A global villa switcher ("All villas" or one villa) scopes every page. No page has its own villa filter unless it needs a second one. The global villa switcher is built: "All villas" or one villa, choice remembered per device until logout. Add-villa screen is stage B.

---

## 2. Roles and navigation

| Role | Device | Mobile bottom tabs | Desktop |
|---|---|---|---|
| Manager | Phone + laptop | Today · Inbox · Calendar · Finances · Tasks (all five built; non-routable tabs shown disabled until built) | Left QDrawer with the same items, Inbox badge |
| Staff (later, stage C) | Phone only | Today · Calendar | Left QDrawer on desktop (same as other roles) |
| Owner | Phone, read-only | Three tabs: Home · Calendar · Finances. No More tab: top-right avatar menu (profile, language, dark mode, contact manager, log out). Villa switcher in the header (All / each villa); hidden with one villa. | Centered column |

**Header per role:** Manager: villa selector + date + bell (disabled until notifications) + avatar menu. Staff: page title + subtitle + role pill + avatar menu. Owner: villa switcher (All / each villa; hidden with one villa) + month selector + avatar menu (profile, language, dark mode, contact manager, log out).

**FAB per role (mobile only, QFab + QFabAction):** Manager/superuser: Snap receipt · Add cost · Add direct booking · Block dates. Staff (later, stage C): Snap receipt · Add cost. Owner: no FAB.

**Avatar menu items per role:** Manager/superuser: Import statement (when has manageable villa) · Villas · Staff · Profile · Language · Dark mode · Log out. Staff: Profile · Language · Dark mode · Notifications · Contact manager · Log out. Owner: Profile · Language · Dark mode · Contact manager · Log out. On desktop the same menu opens from the sidebar footer button, next to a standalone logout icon.

Layout: `QLayout` with `QHeader`, `QPageContainer`, `QFooter` + `QTabs` on mobile; `QDrawer` on `$q.screen.gt.sm`. From 1024px: centred shell (max 1024px) on a `primary` backdrop; header inside the shell. See `DESIGN.md`.

**Mockups and navigation:** Stitch mockups govern UI and UX (layouts, components, visual patterns). Tab and menu structure is decided separately; mockups are not the authority on where screens live in the navigation.

### Login and access

Every role logs in. All use the same API (Sanctum tokens); the role decides which endpoints a token may call.

| Role | Login | Notes |
|---|---|---|
| Superuser | Email and password | Passes every policy; sees the same empty screen as the manager until features are built. |
| Manager | Email and password (passkey later) | Full access on phone and laptop. |
| Staff (screens at stage C) | Email and password | Logs in now and sees one empty screen. Staff screens (Today, Week, Me) come at stage C. Long-lived device token. |
| Owner | Email and password | Read-only: no write endpoints at all. |

#### Login screen (as built)

App name: **VillaOps**. Fields: email (type `email`, placeholder "Enter email, e.g. gede@villaops.net"), password with show/hide toggle (placeholder "Enter password"). Submit button label: **Sign in**. No "Remember me" checkbox. No "Forgot password?" link.

| State | Message shown |
|---|---|
| Empty field on submit | Below the field: "Email is required" / "Password is required" |
| Wrong credentials | Form level: "Incorrect email or password" |
| Too many attempts (429) | Form level: "Too many attempts. Try again later." |
| Offline | Form level: "You appear to be offline" |
| Server error (5xx) | Form level: "Something went wrong. Please try again." |

All messages are inline, never modal. The screen has four states: default, loading (request in flight), error (failed attempt), offline. See `src/domains/identity/pages/LoginPage.vue`.

---

## 3. Visual system

- Quasar variables (`quasar.variables.scss`): one primary color, a neutral grey scale, semantic status colors.
- One typeface. Money is the key data: large, tabular figures, right-aligned.
- Default field heights on mobile; no `dense` below `md`.
- Dark mode via `$q.dark`, toggle in the avatar menu (user menu).
- Feedback: QSkeleton for loading, Notify toasts with Undo, QLinearProgress for uploads, a visible "N pending sync" chip for the offline queue.

### Status palette (used everywhere)

| Status | Meaning | Color | Icon | Calendar style | Blocks dates |
|---|---|---|---|---|---|
| requested | Guest asked, manager hasn't decided | amber | hourglass | hatched | yes |
| reserved | Accepted/entered, waiting for payment | blue | lock | pale solid | yes |
| booked | Confirmed | green | check | solid | yes |
| expired / declined / cancelled | Released | grey | close | hidden | no |
| task unassigned | Nobody assigned | red | person_off | n/a | n/a |

---

## 4. Booking holds (requested / reserved)

Both `requested` and `reserved` block the website calendar and the outbound iCal feed. Neither counts toward revenue, occupancy, ledger entries or turnover tasks until `booked`.

```
requested ──▶ reserved ──▶ booked ──▶ completed ──▶ settled
    │             │           │
    ▼             ▼           ▼
 declined      expired     cancelled
```

- Every hold has an `expires_at`: short for `requested` (e.g. 12-24h), longer for `reserved` (e.g. 48h or a payment deadline). Configurable.
- A scheduled job expires holds and releases the dates.
- **Extend** is one tap and is logged.
- The website tells the guest the dates are held until a specific time.
- Payment is a separate field (`unpaid / deposit / paid`), not extra statuses.

**Making holds obvious in the UI**

- Pinned at the top of the Inbox, sorted by time left (soonest first).
- Countdown chip (QChip) on each hold: neutral, amber under 6h, red under 1h.
- Today banner: "2 holds expire in 5h".
- Calendar legend for hatched / pale / solid.
- Push before expiry (e.g. 2h) with Extend / Release.
- Add booking form status toggle: `Requested | Reserved | Booked`.

**Rules enforced in the API Actions**

1. No hold or booking over dates already held or booked (transaction + lock).
2. Promoting to `booked` re-checks availability (an OTA booking may have arrived via iCal).
3. An iCal import that conflicts with a hold flags both and notifies the manager; it never overwrites silently.
4. Status changes and extensions go in the audit trail.

---

## 5. Shared patterns (build once)

| Pattern | Quasar components | Behavior |
|---|---|---|
| **ResponsiveList** | `QTable` with `grid` when `$q.screen.lt.md`, `#item` slot with `QCard` | Cards on mobile, table on desktop. One row definition, two views. |
| **Card anatomy** | `QCard`, `QChip` | Line 1 title + amount; line 2 villa + category chips; line 3 status. Max three lines. |
| **Detail / form** | `QDialog position="bottom"` (short) or `maximized` (long) | Desktop: same content in a right `QSplitter` pane. |
| **Swipe actions** | `QSlideItem` | Right = advance/confirm, left = reject/release. Consistent everywhere. |
| **Hold chip** | `QChip` + countdown | Color shifts as expiry nears. |
| **Filters** | `QChip` toggles + bottom `QDialog` | Chips for common filters, sheet for the rest. |
| **Infinite lists** | `QInfiniteScroll` | Cursor pagination from the API. |
| **Refresh** | `QPullToRefresh` | On all lists. |
| **Empty state** | text + `QBtn` | One line plus the primary action. |
| **Confirm** | `ConfirmDialog` via `$q.dialog` | Title, message, Cancel (tinted) + action (primary or error), equal-width buttons; tap outside or Escape = Cancel. |

---

## 6. Page specifications

### 6.1 Manager

| Page | Layout (top to bottom) | Components | Primary action |
|---|---|---|---|
| **Today** | Attention banner (draft costs, receipts being read, last month not closed, failed iCal sync) · 3 KPI cards (income, costs, owner balance this month) · check-ins/outs from iCal | `QBanner`, `QBadge`, `QCard`, `QList`, `QPullToRefresh` | Tap a banner line to open the filtered list |
| **Inbox** | Draft costs with extraction warnings first · other drafts · direct bookings without a payment | `QList`, `QSlideItem`, `QChip` | Swipe to confirm or reject |
| **Calendar** | Villa month from iCal and direct bookings, status legend, overlap flags, selected-day list; list/calendar toggle | `QDate` (events), `QBtnToggle`, `QList` | Select dates, then sheet: add direct booking / block |
| **Direct booking form / detail** | Dates (live conflict banner) · guest · total price · optional: guests, contact, notes · record payment (amount, date received) | `QSelect`, `QDate` range, `QInput`, `QBanner` | Save |
| **Costs** | Month list of cost lines · filter chips by category · receipt thumbnails | `QTable` grid, `QChip`, `QInfiniteScroll` | FAB, then Snap receipt or Add cost |
| **Snap receipt** | Camera opens at once · upload · draft appears with a "reading receipt" chip, then prefilled vendor, amount, date, items, category guess | `QFile` (camera capture), `QChip`, `QSkeleton` | Confirm |
| **Add cost** | Grid of prefilled cost-item chips (laundry, cleaning, pool, garden, electricity, groceries, repairs) · amount (numeric keypad) · date (today) · optional receipt, vendor, note | Chip grid, `QInput` (numeric), `QDate`, `QFile` | Save (confirmed) |
| **Statement import** | Reached from the avatar menu (manager and superuser with a manageable villa; temporary entry point until Finances is built). Route: `/finances/import`. Step 1 pick file. Step 2 preview: rows grouped by check-out month, newest first. Month header: month, counting bookings, net total. Row: guest name or booking number, check-in–check-out, net right-aligned, one badge (New, Changed, Not invoiced, Cancelled, Check payment, Blocked). On tap: booking number, invoice number, final, commission, fee; old/new values if changed; flag UI with receiver toggle and amount input. Filters: Needs attention / All (default All); Show cancelled toggle. Step 3 confirm (with ConfirmDialog when invoiced rows change). | `QFile`, `QList`, `QBtnToggle`, `QInput`, `ConfirmDialog` | Confirm import |
| **Finances** *(not built; replaces Costs, Money and Month close)* | Summary tab · Statements tab · Expenses tab; shared with owner (read-only on owner side). Costs, Money and Month close below are absorbed here. | `QTabs`, `QCard`, `QList` | n/a (not built yet) |
| **Costs** *(not built; planned under Finances tab)* | Month list of cost lines · filter chips by category · receipt thumbnails | `QTable` grid, `QChip`, `QInfiniteScroll` | FAB, then Snap receipt or Add cost |
| **Money** *(not built; planned under Finances tab)* | Month tabs · KPI cards (income, costs, fee, result, balance) · expandable categories · ledger drill-down | `QTabs`, `QCard`, `QExpansionItem` | Drill down |
| **Month close / Statements** *(not built; planned under Finances tab)* | Open items check · statement preview (rebuild any time) · Finalize · invoice PDF · record transfer to owner | `QList`, `QExpansionItem`, `QBtn` | Finalize, Share PDF, Record transfer |
| **More** *(removed; settings moved to avatar menu)* | Villa settings, cost items, recurring costs, vendors, categories, owner access — all moved to avatar menu (user menu) | — | — |
| **Later** | Holds in the Inbox, booking status toggle and rate-plan prices (stage B); Tasks planning and Task form (stage C); notifications; charts | | |

### 6.2 Staff

**Later (stage C).** Not in the MVP.

| Page | Content | Components |
|---|---|---|
| **Today** | Task cards in time order, across all their villas. Each shows villa, map link, access notes, checklist, one big status button (Accept, Start, Done). Done asks for a photo. **"Can't make it"** on each task, plus **"I can't work today"** for the whole day. Staff can log a cost from a task; the cost stays draft until the manager approves it. **"Report problem"** (photo + note) sends the report to the manager's Inbox. | `QCard`, `QCheckbox`, `QBtn`, `QFile`, `QPullToRefresh`, `QBtnToggle` (reason chips) |
| **Calendar** | Month view, any month ahead. Toggle **Mine / Team**. *Mine:* own tasks by day — tap a day for its jobs. *Team:* for the selected day, one section per villa they work at, listing staff on site with role chip and time window, plus guest check-in/out markers (no guest names or money). Holiday requests are made here (manager approves or declines in the Inbox). | `QBtnToggle`, `QDate` (events), `QList` grouped by villa, `QAvatar`, `QChip`; tablet/desktop: week grid per villa (QCalendar extension, verify) |

No Me page. Account is in the header avatar menu (profile, language, dark mode, notifications, contact manager, log out). **"I can't work today"** stays immediate (cancels the whole day's tasks at once). Staff see no money screens except their own draft costs. In the Team view they see colleagues only at villas where they have a task that week, never the whole company.

### 6.3 Owner (read-only)

| Page | Content | Components |
|---|---|---|
| **Home** | Owner balance · alerts · one card per villa (name, provisional result) · tap a card to switch the villa switcher · this month's bookings (villa, dates, nights, source) | `QCard`, `QList` |
| **Calendar** | Month view of bookings and blocks, scoped by villa switcher, no guest financials | `QDate` (events) |
| **Finances** | Summary (income, costs, fee, result, balance) · Statements tab · Expenses tab | `QTabs`, `QCard`, `QList` |
| **Finances – Statements** | Finalized statements, one per villa per month. Statement detail: income lines (per booking, check-out date, amount, source), cost lines, 15% fee, result, transfers, opening/closing balance. Download or share the invoice PDF | `QList`, `QExpansionItem`, `QBtn` |
| **Finances – Expenses** | Cost lines by month with supplier receipt photos | `QList`, `QImg` |

No add, edit, delete or swipe actions anywhere. Owners log in with email and password from the start. The villa switcher (All / each villa) in the owner header scopes Home, Calendar and Finances; hidden when the owner has one villa.

### 6.4 Task flow, staff cancellation (sick or unavailable) and holiday requests

```mermaid
flowchart LR
    A[Created: rule or manual] --> B[Unassigned]
    B --> C[Assigned: alert sent]
    C --> D[Accepted]
    D --> E[Done: photo in]
    D -. cancel .-> F[Cancelled: sick or other]
    C -. decline .-> F
    F --> G[Manager alerted]
    G --> H[Reopened as unassigned]
    H --> B
```

Rules:

1. **Cancel** is a button on the task card, with reason chips (sick, emergency, other). **"I can't work today"** cancels all of that day's tasks at once. Declining a task before accepting it is the same action.
2. The task returns to **Unassigned** automatically. The staff member is unassigned and the reason is logged. Nothing is deleted.
3. The manager gets an **urgent push**, more urgent the closer the task is. Under 24 hours turns red in the unassigned list.
4. **Finding cover is one tap:** the Assign picker lists staff with the right role who are free in that time window, sorted by lightest day. Staff on a day off or already booked are greyed out with the reason.
5. **Holiday requests** are made in the Calendar; the manager approves or declines in the Inbox. Approved holidays feed the same availability check, so the planner warns before assigning someone unavailable.
6. Later, optional: broadcast "cover needed" to free staff, first to accept gets the task.

API additions: `POST /tasks/{id}/cancel` (reason), `POST /me/unavailable-days`, `GET /tasks/{id}/available-staff`, `GET /me/schedule?scope=team&from=&to=` (task windows, assignee name and role only, guest in/out markers per villa).

---

## 7. Direct bookings: where they are added

| Entry point | Behavior |
|---|---|
| Global FAB | Add direct booking |
| Calendar | Select a date range, sheet offers Add direct booking / Block, dates prefilled |
| Website request (later, stage B) | Arrives in Inbox as `requested` (dates already held). Swipe right to reserve, again to book. Swipe left to decline. |

Required fields: dates, guest name, total price. Everything else optional. Direct bookings carry no OTA commission, so the entered amount is the net amount. They are rare (one in July to October); the website API is out of the MVP.

On save: blocks dates on the calendar. Money posts only when a payment is recorded, on the date it was received, never on save. Later: outbound iCal feed (stage B), turnover task (stage C).

---

## 8. Two main templates

### Template A: Dashboard stack (Today, Money, Owner overview)

```
MOBILE                          DESKTOP
┌─────────────────────┐         ┌────┬──────────────────────────────┐
│ [Villa ▾]        🔔 │         │Nav │ [Villa ▾]                 🔔 │
├─────────────────────┤         │    ├──────────┬──────────┬────────┤
│ ⚠ Needs attention   │         │Tod │ Attention│ KPI cards│ KPI    │
│  3 drafts · 2 tasks │         │Cal ├──────────┴──────────┴────────┤
│ [KPI][KPI][KPI] ←→  │         │Tsk │ Check-ins/outs │ Tasks today │
│ Check-ins today     │         │Mny │                │             │
│  ▸ Villa A  14:00   │         │Mor │                │             │
│ Tasks today         │         └────┴──────────────────────────────┘
│  ▸ Clean B · Wayan  │
├─────────────────────┤
│ Today Inbox Cal Fin Tsk │  [+]
└─────────────────────┘
```

Cards stack on mobile and sit in a grid on desktop (`col-12 col-md-4`).

### Template B: List + sheet (Expenses, Bookings, Statements, Tasks, Ledger)

```
MOBILE                          DESKTOP
┌─────────────────────┐         ┌────┬─────────────────┬────────────┐
│ [Villa ▾]  [filter] │         │Nav │ [Villa ▾] [filters]          │
├─────────────────────┤         │    ├─────────────────┼────────────┤
│ ┌─────────────────┐ │         │    │ Table (QTable)  │ Detail     │
│ │Pool Co · 450k   │ │         │    │ row  row  row   │ (QSplitter │
│ │Pool ▪ Villa A   │ │         │    │ row  row  row   │  right     │
│ └─────────────────┘ │         │    │                 │  pane)     │
│ ┌─────────────────┐ │         └────┴─────────────────┴────────────┘
│ │…                │ │
│ └─────────────────┘ │         Tap row: detail in the right pane
│ tap card → sheet ↑  │
├─────────────────────┤
│ Today Inbox Cal Fin Tsk │  [+]
└─────────────────────┘
```

One wrapper (`ResponsiveList`) switches grid/table at `$q.screen.lt.md`. Tap opens a bottom sheet on mobile and fills the right pane on desktop.

### Key components

```
INBOX CARD (hold)                     ADD EXPENSE (maximized sheet)
┌───────────────────────────────┐     ┌───────────────────────────────┐
│ ⏳ Requested · Villa A        │     │ ✕   Add expense        [Save] │
│ Sarah M. · 12–16 Dec          │     ├───────────────────────────────┤
│ 4 nights · Rp 8.400.000       │     │ [📷 Take photo of receipt]    │
│ ⏱ expires in 5h  ← amber chip │     │ Villa      [Villa A      ▾]  │
└───────────────────────────────┘     │ Amount     [Rp 450.000    ]  │
 swipe → reserve    ← decline         │ Category   (Pool)(Clean)(Fix) │
                                      │ Date       [Today        ▾]  │
                                      │ Paid by    [Owner|Manager|Cash]│
                                      └───────────────────────────────┘
```

---

## 9. Tap budgets (targets)

| Flow | Taps |
|---|---|
| Snap a receipt | FAB, Snap receipt, photo (3), confirm later with 1 swipe |
| Add a prefilled cost | FAB, Add cost, cost item, Save (4, plus typing the amount) |
| Confirm a draft | 1 swipe |
| Upload the monthly statement CSV | Finances, Import statement (avatar menu until built), Upload, pick file, Confirm (5) |
| Finalize the month and share the PDF | Finances, Finalize, Share (3) |
| Later: accept a website request, extend a hold, assign a task, staff flows | As before (stages B and C) |

---

## 10. Build approach

Don't draw in Figma first. Build the three most important screens as real Quasar pages with **mock data**, reviewed on a real phone:

1. **Today**
2. **Add cost** (prefilled cost items) and **Snap receipt**
3. **Payout upload** preview

Plus the shared `ResponsiveList` and the status palette. If these feel right, every other page reuses the same patterns. The hold chip waits for stage B.

---

## 11. Notes and open points

- Quasar has no chart component (use Chart.js or ECharts) and, as far as known, no multi-villa timeline in core (QCalendar extension; verify before relying on it).
- Staff push notifications: Android PWAs work well; iOS needs the app installed to the home screen. Keep WhatsApp as a fallback channel behind per-type toggles.
- Open decision: if an OTA booking arrives via iCal for dates already held, default to manual resolution with both flagged.
- Open decision: whether the cancel reason is visible to the manager only (default) or also to colleagues.
- Open decision: whether to build the "cover needed" broadcast in the first version (default: no).
- Staff logging costs from a task is decided: the cost stays draft until the manager approves it (stage C).
- Login logo is centred on screen. The stitch mockup shows it left-aligned; the centred layout is intentional.
- Rule: every element in the mockups is built; whatever is not available yet (no route, no function) is shown disabled.

---

## 12. Flow diagrams

The task flow with staff cancellation is in section 6.4.

### 12.1 Manager: actions by tab

```mermaid
flowchart TD
    M[Manager app] --> T1[Today]
    M --> T2[Inbox]
    M --> T3[Calendar]
    M --> T4[Finances]
    M --> T5[Tasks]
    M --> AV[Avatar menu]
    M --> FAB[Plus button]
    T1 --> A1[Open inbox]
    T1 --> A2[Confirm draft cost]
    T1 --> A3[Reserve a hold]
    T1 --> A4[Release a hold]
    T1 --> A5[Extend a hold]
    T2 --> I1[Draft costs]
    T2 --> I2[Import issues]
    T3 --> B1[Add booking]
    T3 --> B2[Block dates]
    T3 --> B3[Set price]
    T3 --> B4[Edit booking]
    T3 --> B5[Cancel stay]
    T4 --> D1[Add expense]
    T4 --> D2[Import statement CSV]
    T4 --> D3[Finalize statement]
    T4 --> D4[Share PDF]
    T4 --> D5[Create invoice]
    T5 --> C1[Add task]
    T5 --> C2[Assign staff]
    T5 --> C3[Reassign]
    T5 --> C4[Skip a visit]
    T5 --> C5[Check photo]
    AV --> E1[Villas]
    AV --> E2[Staff]
    AV --> E3[Owners]
    AV --> E4[Cost rules]
    AV --> E5[Rate plans]
    FAB --> F1[Snap receipt]
    FAB --> F2[Add cost]
    FAB --> F3[Add direct booking]
    FAB --> F4[Block dates]
```

The global + button (mobile only) opens: Snap receipt · Add cost · Add direct booking · Block dates. Settings (Villas, Staff, Owners, Cost rules, Rate plans) are in the avatar menu.

### 12.2 Manager: website request to settled booking

```mermaid
flowchart LR
    R[Website request] --> RQ[Requested: dates held]
    RQ --> RS[Reserved]
    RS --> B[Booked: payment in]
    B --> C[Completed: after checkout]
    C --> S[Settled: payout entered]
    RQ -- decline or expire --> X[Released]
    RS -- decline or expire --> X
    B -- cancel --> CX[Cancelled]
```

### 12.3 Staff: working a task

```mermaid
flowchart LR
    A[Alert: push or chat] --> T[Today]
    T --> K[Task card]
    K --> AC[Accept]
    AC --> ST[Start]
    ST --> CL[Checklist]
    CL --> P[Photo]
    P --> D[Done]
    D --> LC[Log a cost: optional]
    K -- cannot make it --> CN[Cancel: see 6.4]
```

### 12.4 Owner: read-only paths

```mermaid
flowchart LR
    O[Owner: login] --> VS[Villa switcher: All / one villa]
    O --> AV[Avatar menu: profile, language, dark mode, contact manager, log out]
    O --> HM[Home]
    HM --> HB[Balance and alerts]
    HM --> HC[One card per villa: tap to switch villa]
    HM --> HK[This month's bookings: villa, dates, nights, source]
    O --> CA[Calendar]
    CA --> BK[Bookings and blocks, scoped by villa switcher]
    O --> FN[Finances]
    FN --> FS[Statements: list by villa and month]
    FS --> SD[Statement detail: income lines, costs, fee, transfers, balance]
    SD --> PDF[Download or share PDF]
    FN --> FE[Expenses: cost lines with receipts]
```
