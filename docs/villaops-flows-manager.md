# VillaOps: Manager flows

> **Changed 27 Dec 2026 (navigation, recurring task window, stage C inbox).** Section 2 navigation flowchart updated: Inbox tab added; Costs → Finances; Money → Finances; More → avatar menu; costs sub-actions reattached to + button and Finances; settings sub-actions moved to avatar menu. Section 3: "Money tab" reference updated to Finances. Section 8: recurring task window changed from 4 weeks to 3 months. Section 13: "Money tab" reference updated to Finances. Section 15: "More" updated to "Avatar menu (user menu)". Section 16: notification toggles moved to user menu. Section 18: Inbox additions noted (stage C: staff draft costs, holiday requests, problem reports).
>
> **Changed 24 Dec 2026 (income month rule, payout and transfer wording).** Section 13: revenue from the reservation statements CSV counts in the check-out month of the booking, not on the payout date (decided step 3, 17 Dec 2026, now explicit here). The rule lives only in `Booking/Services/IncomeRules`; changing it there applies to open months only. "Payout" = OTA to manager; "transfer" = manager to owner.
>
> **Changed 24 Dec 2026 (villa selector, import entry point).** Villa selector built: "All villas" or one villa, remembered per device until logout. Statement import entry point moved to the avatar menu (mobile, temporary); final placement comes with the money plan. Add-villa screen stays stage B.
>
> **Changed 29 Nov 2026.** The manager is the villa management company: it holds the money, does all the input, and is the app's main user. The MVP replaces their Google Sheet for Villa Agapanthus. New or rewritten: receipt capture with extraction (12), the simple cost form with prefilled cost items (12), the monthly Booking.com payout CSV upload as the source of income (13), the automatically generated invoice PDF with the 15% fee posted once and the owner balance carried over (13), and iCal as calendar only (14). Holds, website requests, rate plans, tasks, staff and notifications are marked **later** with their roadmap stage; their flows are kept for then. One villa in the MVP: no villa switcher.

All flows for the manager role, in Mermaid. Companion files: `villaops-flows-staff.md`, `villaops-flows-owner.md`. UI details are in `villaops-ux-ui-plan.md`.

Contents

1. Login and session
2. Navigation map
3. Today and attention items
4. Inbox: draft costs and import issues
5. Booking lifecycle (later: holds; MVP: imported and direct bookings)
6. Add a direct booking manually
7. Block dates and set prices (blocks MVP, prices later)
8. Tasks: sources and assignment (later, stage C)
9. Staff cancels or is sick (later, stage C)
10. Staff schedule and planning (later, stage C)
11. Booking changes that affect tasks (later, stage C)
12. Costs: receipt capture and the cost form
13. Month close: payout CSV, statement, invoice PDF, transfer, lock
14. iCal sync problems and conflicts
15. More: settings and access
16. Notifications the manager receives (later)
17. Schedules the manager sees
18. Open decisions

---

## 1. Login and session

```mermaid
flowchart TD
    A["Open app"] --> B{"Valid token on device?"}
    B -->|yes| H["Today"]
    B -->|no| C["Login: email and password"]
    C --> D{"Credentials ok?"}
    D -->|yes| H
    D -->|no| E["Error message"]
    E --> C
    E --> F["Reset password by email"]
    F --> C
    H --> I{"App installed to home screen?"}
    I -->|no| J["Install prompt, shown once"]
    I -->|yes| K["Ready"]
    J --> K
```

- Same API and token system as the owner role; the role decides what the token may call.
- Push permission is asked only once notifications exist (later).
- Passkey login is a later upgrade.
- Villa selector built 24 Dec 2026: "All villas" or one villa, remembered per device until logout. Add-villa screen comes at stage B.

---

## 2. Navigation map

```mermaid
flowchart TD
    M["Manager app"] --> T1["Today"]
    M --> T2["Inbox"]
    M --> T3["Calendar"]
    M --> T4["Finances"]
    M --> T5["Tasks"]
    M --> AV["Avatar menu"]
    M --> FAB["Plus button"]
    T1 --> A1["Open inbox"]
    T1 --> A2["Confirm draft cost"]
    T2 --> I1["Draft costs and import issues"]
    T3 --> B1["Add direct booking"]
    T3 --> B2["Block dates"]
    T3 --> B4["Edit booking"]
    T3 --> B5["Cancel stay"]
    T4 --> C1["Snap a receipt"]
    T4 --> C2["Tap a preset, type the amount"]
    T4 --> C3["Month's cost list"]
    T4 --> D2["Import statement CSV"]
    T4 --> D3["Finalize month"]
    T4 --> D4["Share invoice PDF"]
    T4 --> D5["Record transfer to owner"]
    T5 --> TC1["Add task"]
    T5 --> TC2["Assign staff"]
    AV --> E1["Villa settings"]
    AV --> E3["Owner access"]
    AV --> E4["Presets and recurring costs"]
    FAB --> F1["Snap a receipt"]
    FAB --> F2["Add cost"]
    FAB --> F3["Add direct booking"]
    FAB --> F4["Block dates"]
```

Header on every screen: `VillaSwitcher` left (shows current villa or "All villas"). Bell present in the header but disabled until notifications exist. Inbox is a tab (also reached from the Today banner). Settings (villa settings, owner access, presets, staff, rate plans) are in the avatar menu. The Tasks tab and staff screens come later (stage C).

---

## 3. Today and attention items

```mermaid
flowchart TD
    T["Today"] --> BN["Attention banner"]
    T --> KP["Month so far: income, costs, owner balance"]
    T --> CI["Check-ins and check-outs today, from iCal"]
    BN --> B1["Draft costs to confirm"]
    B1 --> IN["Inbox: drafts"]
    BN --> B2["Receipts still being read"]
    B2 --> IN
    BN --> B4["Last month not closed yet"]
    B4 --> MC["Month close, section 13"]
    BN --> B5["Failed iCal sync"]
    B5 --> SY["Villa settings: sync status"]
    CI --> BD["Booking detail"]
    KP --> MO["Finances tab"]
```

Every banner line is one tap into the filtered list. Pull to refresh on the whole page. Later: holds expiring, unassigned tasks and staff cancellations join the banner (stages B and C).

---

## 4. Inbox: draft costs and import issues

```mermaid
flowchart TD
    I["Inbox"] --> D["Draft cost from a receipt or a variable recurring cost"]
    I --> P["Direct booking with no payment recorded"]
    D --> D0{"Extraction warnings?"}
    D0 -->|yes| D9["Warning chip: total does not match items, date unclear"]
    D0 -->|no| D1{"Action"}
    D9 --> D1
    D1 -->|swipe right| D2["Confirm"]
    D1 -->|swipe left| D3["Reject"]
    D1 -->|tap| D4["Edit, then confirm"]
    D2 --> D5{"Period locked?"}
    D5 -->|no| D6["Cost confirmed, ledger entry written"]
    D5 -->|yes| D7["Recorded as adjustment in the open period"]
    P --> P1["Record payment: amount, date received"]
    P1 --> P2["Revenue posted on that date"]
```

Order in the Inbox: drafts with warnings first, then other drafts, then direct bookings without a payment. OTA bookings never wait here for money: their income is imported with the reservation statements overview CSV (section 13), so there is no "missing income" item for them.

Later (stage B): website holds return to the top of the Inbox with a countdown chip (neutral, amber under 6h, red under 1h), with advance, release and extend actions.

Later (stage C): staff draft costs (staff logs a cost from a task; it arrives here for manager approval), holiday requests (staff requests time off in the Calendar; manager approves or declines here), and staff problem reports (staff taps "Report problem" on a job with a photo and note; it arrives here).

---

## 5. Booking lifecycle

**MVP:** there are no holds. A booking arrives from iCal (dates only), from the statement import (a row with no matching booking creates one), or by hand (direct booking). It goes `booked`, then `completed` when the checkout date passes, then `settled` once its income has been imported (CSV row or manual payment). No status change posts money: income counts in the check-out month (step 3), with ledger posting in step 5. Cancelling releases the dates; a refund is an adjustment on the date paid back.

**Later (stage B, with the website API):** the full lifecycle below, with holds and expiry. Note that "Ledger entries written" at `booked` no longer applies even then: money still posts only when it arrives.

```mermaid
flowchart TD
    R["Website request or manual hold"] --> RQ["Requested: dates held, short expiry"]
    RQ -->|accept| RS["Reserved: dates held, payment deadline"]
    RQ -->|decline| X["Released"]
    RQ -->|expiry job| X
    RS -->|payment received| B["Booked"]
    RS -->|release| X
    RS -->|expiry job| X
    B --> B1["Blocks website calendar and iCal out"]
    B --> B2["Turnover tasks generated"]
    B --> B3["Ledger entries written"]
    B -->|checkout date passes| C["Completed"]
    C -->|net payout entered or CSV imported| S["Settled"]
    B -->|cancel| CX["Cancelled"]
    CX --> CX1["Dates released"]
    CX --> CX2["Generated tasks cancelled, assignees notified"]
    CX --> CX3["Refund or fee recorded as adjustment"]
```

- `requested` and `reserved` both block the website calendar and the outbound iCal feed. Neither counts as revenue, occupancy, ledger or turnover tasks until `booked`.
- Expiry job runs every few minutes. Extend is one tap and is logged.
- Payment (`unpaid`, `deposit`, `paid`) is a separate field, not a status.
- Promoting to `booked` re-checks availability inside a transaction, because an OTA booking may have arrived via iCal meanwhile.

---

## 6. Add a direct booking manually

Only for the rare direct booking (one in July to October). OTA bookings come from iCal and the payout CSV and are never typed in.

```mermaid
flowchart TD
    A["Plus button or Calendar date range"] --> F["Direct booking form"]
    F --> F1["Dates, guest name, total price"]
    F1 --> V{"Dates free?"}
    V -->|no| W["Conflict banner, cannot save"]
    W --> F1
    V -->|yes| BK["Booked, appears on the calendar"]
    BK --> P{"Money received already?"}
    P -->|yes| P1["Record payment: amount, date received"]
    P1 --> P2["Revenue posted on that date, no OTA commission"]
    P -->|no| P3["Waits in Inbox until the payment is recorded"]
    P2 --> FEE["Counts toward the 15% fee at month close"]
```

Optional fields: guests, contact, notes. A deposit and a balance are two payments, each counted in the month it arrives. Later (stage B): holds and website requests, prices prefilled from rate plans, turnover tasks generated (stage C).

---

## 7. Block dates and set prices

**MVP:** block dates (owner stay, maintenance, other) on the calendar. **Later:** set price and rate tiers (stage B, with the website), the maintenance task offer (stage C), and closing the outbound iCal feed (stage B).

```mermaid
flowchart TD
    A["Calendar: select a date range"] --> S["Bottom sheet"]
    S --> B1["Add booking, see section 6"]
    S --> B2["Block dates"]
    S --> B3["Set price"]
    B2 --> K1["Pick reason: owner stay, maintenance, other"]
    K1 --> K2{"Dates free?"}
    K2 -->|no| K3["Conflict banner"]
    K2 -->|yes| K4["Block saved, website and iCal out closed"]
    K4 --> K5{"Reason is maintenance?"}
    K5 -->|yes| K6["Offer to create a maintenance task"]
    K5 -->|no| K7["Done"]
    B3 --> P1["Enter price per night"]
    P1 --> P2["Saved as rate tier for the range"]
    P2 --> P3{"Overlaps another tier?"}
    P3 -->|yes| P4["Priority rule applied, preview shown"]
    P3 -->|no| P5["Done"]
    P4 --> P5
    P5 --> P6["OTA price view updated: what to set on Airbnb and Booking.com"]
```

---

## 8. Tasks: sources and assignment

**Later (stage C):** staff scheduling on top of the iCal calendar. Not in the MVP. Kept as designed.

```mermaid
flowchart TD
    S1["Booking trigger: checkout clean, mid-stay clean"] --> G["Task created"]
    S2["Recurring rule: pool, garden"] --> G
    S3["Manual: one-off maintenance"] --> G
    G --> D{"Default assignee set?"}
    D -->|yes| A["Assigned, staff alerted"]
    D -->|no| U["Unassigned list"]
    U --> M["Manager taps Assign"]
    M --> AV{"Staff free and not on a day off?"}
    AV -->|yes| A
    AV -->|no| WN["Warning shown, manager may override"]
    WN --> A
    A --> ST{"Staff response"}
    ST -->|accept| AC["Accepted"]
    ST -->|decline| U
    AC --> DN["Started, checklist, photo, done"]
    DN --> CK["Manager checks photo"]
```

- Generated tasks only notify staff once assigned, never on generation.
- Recurring rules: skip one visit (rain, guests in), edit this or all future, pause a rule. Occurrences are created in a rolling 3-month window.
- Manual task form: villa, type, date and window, assignee, notes, photos. It can also be created from a cost.

---

## 9. Staff cancels or is sick (cover flow)

**Later (stage C).** Not in the MVP.

```mermaid
flowchart TD
    A["Staff cancels one task or the whole day"] --> B["Tasks reopened as unassigned, reason logged"]
    B --> C["Manager push: urgent if under 24 hours or guest arrives same day"]
    C --> D["Manager opens the alert"]
    D --> E["Assign picker: free staff with the right role, lightest day first"]
    E --> F{"Someone free?"}
    F -->|yes| G["Manager assigns"]
    G --> H["New assignee alerted, cancelled task shows as cancelled for the original staff"]
    F -->|no| I{"Options"}
    I -->|move task| J["Change date or window, assignee re-alerted"]
    I -->|ask someone outside| K["Contact by WhatsApp, assign when confirmed"]
    I -->|broadcast later| L["Cover needed message to free staff, first to accept"]
    I -->|leave| M["Stays red in the unassigned list"]
    M --> N{"Under 24 hours?"}
    N -->|yes| O["Reminder push every few hours until covered"]
    N -->|no| P["Included in the daily summary"]
```

- Staff on a day off, already booked or without the role are greyed out in the picker with the reason.
- Nothing is deleted: the reason and every change go in the audit trail.
- Cancel reason is visible to the manager only (default).

---

## 10. Staff schedule and planning

**Later (stage C).** Not in the MVP.

```mermaid
flowchart TD
    A["Tasks tab"] --> B["Day strip: pick a day"]
    B --> C["Unassigned section on top"]
    B --> D["One section per staff member, with their tasks"]
    A --> E["Team week: staff by day"]
    E --> E1["Shows tasks, days off, load"]
    A --> F["Staff days off list"]
    C --> G["Assign"]
    D --> H["Move task, reassign, skip, cancel"]
    G --> V{"Conflict check"}
    H --> V
    V -->|double booked| W1["Warning: overlapping task"]
    V -->|day off| W2["Warning: marked unavailable"]
    V -->|outside working days| W3["Warning: not a working day"]
    V -->|turnover after next check-in| W4["Warning: guest arrives first"]
    V -->|ok| OK["Saved, staff alerted with old and new time"]
    W1 --> OV["Manager may override"]
    W2 --> OV
    W3 --> OV
    W4 --> OV
    OV --> OK
```

Mobile: one day at a time, swipe between days. Desktop: columns per day with an unassigned tray.

---

## 11. Booking changes that affect tasks

**Later (stage C).** Not in the MVP.

```mermaid
flowchart TD
    A["Booking moved or cancelled"] --> B{"Task already assigned or manually edited?"}
    B -->|no| C["Task updates or cancels automatically"]
    B -->|yes| D["Task flagged: booking moved, check this task"]
    D --> E["Assignee notified of the change"]
    D --> F["Manager decides: keep, move or cancel"]
```

Generated tasks are keyed by booking and trigger, so regeneration is idempotent and never duplicates.

---

## 12. Costs: receipt capture and the cost form

Two ways in, both short. This is where most of the management company's manual work goes today.

```mermaid
flowchart TD
    A["Plus button"] --> B["Snap a receipt"]
    A --> CF["Add cost: simple form"]
    B --> B1["Photo uploaded, HEIC accepted"]
    B1 --> C["Draft cost created at once, 'reading receipt' chip"]
    C --> X["Extractor reads it in the background"]
    X --> X1{"Read ok?"}
    X1 -->|yes| D["Draft prefilled: vendor, amount, date, line items, category guess"]
    X1 -->|"no, or warnings"| D2["Draft with what was read, warning chip"]
    D --> E["Manager checks and confirms"]
    D2 --> E
    CF --> CI["Tap a preset: laundry, cleaning, pool, garden, electricity, groceries, repairs"]
    CI --> AM["Type only the amount, date defaults to today"]
    AM --> PH{"Add a receipt photo?"}
    PH -->|optional| B1
    PH -->|no| E
    E --> F{"Period locked?"}
    F -->|no| G["Confirmed, ledger entry written"]
    F -->|yes| H["Adjustment in the current open period"]
    R["Recurring cost template"] --> R1{"Amount fixed?"}
    R1 -->|yes| R2["Cost created as confirmed"]
    R1 -->|no| R3["Draft created, confirm the real amount"]
    R3 --> I["Inbox: drafts"]
    FAIL["Upload failed"] --> RT["Retry button, same ID so no duplicates"]
```

- **Cost items** are per villa and carry no price: the manager taps "Pool" and types 450,000. Category, and a default vendor if set, come from the item. The list is edited in More.
- **Receipt reading** uses the `laravel-data-extractor` package. It never confirms a cost on its own; a person always confirms. If the extractor is down, the draft simply stays empty and the manager types the amount.
- Fields on the form: preset or category, amount, date, vendor (optional), note, receipt (optional). Paid by defaults to the management company. Typed tax lines are later.
- Cleaning, laundry, housekeeping, gardener, pool and repairs are owner costs, not part of the fee.
- The cost total for the month is always the sum of the lines, so a printed line that was not counted (September's tukang line) cannot happen.
- Later: offline queue for photos (only if a real failure shows up), staff logging costs from a task (stage C).

**Who sees and can change what (built in step 4 API; screens later):** Manager and staff see all expenses of their villas, including owner-paid and drafts. Neither can add or change an expense with `paid_by = owner`. Manager adds confirmed, edits, deletes, confirms and rejects. Staff add drafts and edit or delete only their own drafts.

---

## 13. Month close

The monthly Booking.com payout CSV is the source of income (Airbnb later, as a second mapping). The manager downloads it from the extranet (the owner has no access) and uploads it here. This replaces typing the income list into the Google Sheet.

```mermaid
flowchart TD
    A["Finances tab: pick the month"] --> B["Overview: income so far, costs, owner balance"]
    B --> C["Upload payout CSV"]
    C --> C1["Pick the Booking.com file"]
    C1 --> C0{"Same file confirmed with no changes?"}
    C0 -->|yes| CX["'Nothing to import' shown; 200 returned; nothing written"]
    C0 -->|no| C2["Preview: rows grouped by check-out month, newest first. Month header: month, counting bookings, net total. Row: guest or booking number, check-in/out, net, badge (New, Changed, Not invoiced, Cancelled, Check payment, Blocked). On tap: booking number, invoice, final, commission, fee, old/new values, flag UI"]
    C2 --> C3["Each row matched to a booking by reservation number"]
    C3 --> C4{"Row has no booking?"}
    C4 -->|yes| C5["Booking created from the row, badged 'new'"]
    C4 -->|no| C6["Matched"]
    C5 --> C7["Rows already imported are greyed out as duplicates"]
    C6 --> C7
    C7 --> C8["Total net shown, to compare with the bank"]
    C8 --> C9["Confirm import"]
    C9 --> C10["Revenue, OTA commission and payment fee posted for each booking's check-out month (step 5)"]
    C10 --> D["Check open items: draft costs, direct bookings without payment"]
    D --> E{"All clear?"}
    E -->|no| F["Resolve in Inbox"]
    F --> D
    E -->|yes| G["Statement preview: can be rebuilt any time, posts nothing"]
    G --> H["Finalize month"]
    H --> H1["15% fee posted once: a second finalize cannot post it again"]
    H1 --> I["Period locked, snapshot saved"]
    I --> J["Invoice PDF generated automatically"]
    J --> K["Share PDF by WhatsApp or email; owner sees it in their read-only view"]
    K --> T["Record transfer to owner: amount, date"]
    T --> T1["Owner balance lowered, rest carries into next month"]
    I --> L["Later changes become adjustments in the next open month"]
```

**Entry point (27 Dec 2026):** Statement import is reached from the avatar menu (manager and superuser with a manageable villa; temporary until Finances tab is built). "Finances tab: pick the month" reflects the planned flow once Finances is built.

The invoice PDF (statement) is what the management company now builds by hand. Every number on it is computed from lines in the app:

| Line | Source |
|---|---|
| Opening balance | Last month's closing balance (carried over, never typed) |
| Income | Reservation statements CSV rows, by check-out month; direct-booking payments by payment received date |
| OTA commission and payment fees | Payout CSV rows (informational if the income line is already net) |
| Costs, itemised | Confirmed costs in the month |
| PB1 | 0% for Agapanthus (the owner pays it via their own NPWP); shown only if the villa's rate is above 0 |
| Management fee | 15% of income, direct bookings included, posted once at finalize |
| Result | Income minus costs minus fee |
| Transfers to owner | Recorded transfers dated in the month |
| Closing balance | Opening plus result minus transfers; the float (5,000,000 IDR) is shown as kept on account |

- Revenue counts in the calendar month of the check-out date (changed 17 Dec 2026). A stay that checks out on 30 October counts in October, regardless of when Booking.com pays. The rule lives in `Booking/Services/IncomeRules` and can later switch to payout date; the change applies to open months only, and no booking may be counted twice or skipped. Direct-booking payments continue to count on the payment received date (open decision). The PDF lists both check-out date and payment date for reference.
- The fee can only be posted at finalize. Building or rebuilding the preview never posts it, which makes September's double fee impossible.
- A separate management invoice (commission plus reimbursables plus tax on the fee) is later, only if it is needed; in the MVP the fee is one line on this PDF.
- First month: the October 2026 closing balance is entered once at go-live as the opening balance.

---

## 14. iCal sync problems and conflicts

iCal is for the calendar only: it shows the stays (and later drives staff planning). It never posts money.

```mermaid
flowchart TD
    A["iCal poll fails"] --> B["Retry with backoff"]
    B --> C{"Recovered?"}
    C -->|yes| D["Sync status ok"]
    C -->|no| E["Attention banner on Today"]
    E --> F["Open villa settings"]
    F --> G["Check feed URL, retry now"]
    G --> H{"Fixed?"}
    H -->|yes| D
    H -->|no| I["Calendar marked possibly stale for that villa"]
```

```mermaid
flowchart TD
    A["iCal import brings a booking"] --> B{"Overlaps another booking or block?"}
    B -->|no| C["Shown on the calendar, dates only, no money"]
    B -->|yes| D["Both flagged on Today"]
    D --> E["Manager resolves manually"]
    C --> F["Its income is imported with the reservation statements overview CSV, matched by reservation number (step 3); ledger posting is step 5"]
```

An imported booking never overwrites another booking or a block silently. There is no "missing payout" inbox item for OTA bookings.

---

## 15. Avatar menu (user menu): settings and access

The More tab is replaced by the avatar menu (top-right header button on mobile, sidebar footer button on desktop). Settings for all roles now live here.

```mermaid
flowchart TD
    A["Avatar menu"] --> B["Villa settings"]
    A --> D["Owner access"]
    A --> E["Cost items and recurring costs"]
    A --> G["Vendors and categories"]
    A --> H["Dark mode"]
    A --> P["Profile"]
    A --> L["Language"]
    B --> B1["Details, fee rule (15% of income), PB1 rate (0%), float (5,000,000), iCal URLs, payout CSV format"]
    D --> D1["Invite the owner: email login, read-only"]
    D --> D2["Revoke access"]
    E --> E1["Add, rename, reorder or archive presets; no prices"]
```

- Fee rule, PB1 rate, float and CSV format are per-villa settings, so villa 2 can differ without code changes. Villa 2 itself is added with a command until the add-villa screen (stage B). Locally, DevSeeder creates Test Villa B and C.
- Later: Staff (stage C), Rate plans (stage B), Notifications (with the staff app).

---

## 16. Notifications the manager receives

**Later**, with the staff app. The MVP sends no notifications; the Today banner shows what needs attention. Planned:

| Event | Urgency | Action offered |
|---|---|---|
| New website request | High | Open Inbox |
| Hold expiring (about 2h before) | High | Extend or Release |
| Staff cancelled a task | Urgent if under 24h | Assign cover |
| Task declined | Normal | Assign again |
| Task done with photo | Low | Check photo |
| iCal sync failed | Normal | Open villa settings |
| iCal conflict with a hold | High | Resolve |
| Drafts waiting | Low (daily summary) | Open Inbox |

All types are toggleable in the avatar menu (user menu), with quiet hours.

---

## 17. Schedules the manager sees

| View | Where | Shows |
|---|---|---|
| Booking calendar | Calendar tab | Bookings from iCal and direct bookings, blocks, overlap flags (MVP). Holds and all villas on desktop later |
| Day planning | Tasks tab | Later (stage C) |
| Team week | Tasks tab | Later (stage C) |
| Staff days off | Tasks tab | Later (stage C) |

---

## 18. Open decisions

- Booking.com reservation statements overview CSV: used in step 3; columns are known. Booking.com payout CSV columns for step 5 payout-date matching: unknown until the management company sends a sample.
- Payout rows with no reservation number on the iCal booking: default is to match on check-in and check-out dates and ask the manager when more than one fits (guess).
- Extractor model: open (free tiers first: Groq, Gemini, GLM; Ollama locally).
- Whether the PDF lists both check-out date and payout date per booking row, with totals by check-out month (guess: list both dates, total by check-out month).
- Later (stage C): iCal overlap with a held date (manual resolution); the "cover needed" broadcast; whether holiday-request approval status is a separate `unavailable_days` kind or a new table (see database-schema open decision 10); where staff problem reports are stored (see database-schema open decision 11). Staff logging costs from a task is decided: cost stays draft until manager approves.
