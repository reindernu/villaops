# VillaOps: Owner flows

> **Changed 24 Dec 2026 (owner navigation, villa switcher, Finances, income month, open decisions).** Owner tabs are now Home · Calendar · Finances (replaces Overview · Calendar · Costs · Statements). No More tab: top-right avatar menu opens profile, language, dark mode, contact the manager and log out. A villa switcher (All / each villa) in the header scopes Home, Calendar and Finances; hidden when the owner has only one villa. Home shows balance, alerts, one card per villa and this month's bookings. Finances has Statements (the manager's monthly invoice, one per villa per month, with the PDF, transfers and the 15% fee as one line) and Expenses (cost lines with supplier receipts). OTA statements are the source of income lines; the owner sees per-booking amounts in the statement detail, not the raw OTA file. Wording: "payout" = OTA to manager, "transfer" = manager to owner. Open decisions updated (section 9).
>
> **Changed 3 Dec 2026 (logins and design files).** Login is email and password for all roles. Signed owner links and magic-link login removed; passkeys remain a later option.
>
> **Changed 29 Nov 2026.** The owner view is mostly **read-only**. The management company holds the money and does all the input; the owner (Reinder, for Agapanthus) supervises. The owner sees all confirmed expenses of their villas with receipts, the running owner balance, transfers and finalized statements with the invoice PDF. The owner adds, edits and deletes their own owner-paid expenses; everything else is read-only. Login is email and password. One villa in the MVP; the multi-villa overview is kept for stage B. The separate management invoice is gone from the MVP: the 15% fee is one line on the monthly statement PDF.

All flows for the villa owner role (read-only), in Mermaid. Owners use a phone mostly and never see input screens, staff tools or other owners' data. Companion files: `villaops-flows-manager.md`, `villaops-flows-staff.md`.

Contents

1. Access and login
2. Navigation map
3. Home
4. Calendar and schedule
5. Finances: Statements and Expenses
6. Questions about a statement
7. Notifications
8. Access problems
9. Open decisions

---

## 1. Access and login

```mermaid
flowchart TD
    A["Manager invites the owner from More: Owner access"] --> B["Owner gets an email, sets a password"]
    B --> H["Overview, read-only"]
    R["Returning: open app"] --> R1{"Token valid?"}
    R1 -->|yes| H
    R1 -->|no| R2["Login: email and password"]
    R2 --> H
```

- The owner role has write access only for their own owner-paid expenses; the policy matrix tests this. All other owner endpoints are read-only.
- An owner sees only their own villas. A test checks that one villa's owner never sees another villa.
- Later: passkeys.

---

## 2. Navigation map

```mermaid
flowchart TD
    O["Owner app, read-only"] --> VS["Villa switcher: All / one villa (hidden with one villa)"]
    O --> AV["Top-right avatar menu"]
    O --> T1["Home"]
    O --> T2["Calendar"]
    O --> T3["Finances"]
    AV --> AV1["Profile and language"]
    AV --> AV2["Dark mode"]
    AV --> AV3["Contact the manager"]
    AV --> AV4["Log out"]
    T1 --> H1["Owner balance and alerts"]
    T1 --> H2["One card per villa"]
    T1 --> H3["This month's bookings"]
    T2 --> B2["Month view of stays, scoped by villa switcher"]
    T3 --> F1["Finances summary"]
    T3 --> F2["Statements"]
    T3 --> F3["Expenses"]
    F2 --> C1["Statement list (one per villa per month, finalized only)"]
    F2 --> C2["Statement detail: income lines, costs, 15% fee, result, transfers"]
    F2 --> C4["Download or share invoice PDF"]
    F3 --> D1["Cost lines by month, with supplier receipts"]
```

No plus button, no edit, no delete, no swipe actions anywhere in the owner app, except for their own owner-paid expenses. Tapping a villa card on Home switches the villa switcher to that villa.

---

## 3. Home

```mermaid
flowchart TD
    A["Home"] --> B["Owner balance: what the management company holds for you"]
    A --> C["Alerts"]
    A --> D["One card per villa: name, this month's provisional result"]
    D --> E["Tap a villa card: switches the villa switcher to that villa"]
    A --> F["This month's bookings: villa, check-in/out dates, nights, source"]
```

- Figures come from the ledger and match the statements exactly.
- Income counts in the calendar month of the check-out date, not on the payout date. The rule lives in `Booking/Services/IncomeRules` and can later switch to payout date; the change applies to open months only, and no booking may be counted twice or skipped.
- Months not yet finalized are labelled as provisional; the fee shown is an estimate until finalized.
- The detailed money breakdown (income lines, costs by category, fee, result) is in Finances, not on Home.
- The villa switcher scopes Home, Calendar and Finances. "All villas" shows totals and all villa cards; selecting one villa shows Home for that villa only.

---

## 4. Calendar and schedule

```mermaid
flowchart TD
    A["Calendar, scoped by villa switcher"] --> C["Month view"]
    C --> D["Booked days: solid"]
    C --> F["Blocked days: owner stay or maintenance"]
    C --> G["Tap a day"]
    G --> H["Booking dates, nights, source"]
```

- The calendar comes from iCal and direct bookings. No guest financials per booking; money is shown in Finances.
- The villa switcher scopes the calendar to one villa or shows all villas. How multiple villas are shown (stacked rows vs. one at a time) is an open decision (section 9).
- Later: held days (stage B), the work schedule of cleans and maintenance with no staff names (stage C), and owner-stay block requests that go to the manager for approval.

---

## 5. Finances: Statements and Expenses

```mermaid
flowchart TD
    A["Finances"] --> S["Summary: income, costs, fee, result, balance for the selected period"]
    A --> SL["Statements"]
    A --> EX["Expenses"]
    SL --> B["List by villa and month, finalized only"]
    B --> C["Open a statement"]
    C --> D["Opening balance · income · costs · 15% fee · result · transfers · closing balance"]
    D --> E["Expand income: one line per booking with check-out date, amount, source"]
    D --> EE["Expand costs: cost lines by category with receipt thumbnails"]
    C --> F["Download the invoice PDF"]
    C --> G["Share with the phone share sheet"]
    C --> K{"Correction after finalization?"}
    K -->|yes| L["Shown as an adjustment line in a later statement"]
    EX --> EX1["Cost lines by month, with supplier receipt photos"]
```

**Statements**

- The monthly statement is the invoice the management company used to make by hand; it is now generated automatically when they finalize the month. One statement per villa per month.
- Income lines in the statement come from the Booking.com reservation statements overview CSV imported by the manager. The owner sees per-booking income amounts (check-out date, amount, source) in the statement detail. The raw OTA file is not visible to the owner; it is the manager's source data, not a separate owner report.
- The 15% management fee is one line, posted once at finalize. It can never appear twice.
- Result = income minus costs minus the 15% management fee (PB1 is 0% for Agapanthus; the owner pays it via their own NPWP). Closing balance = opening balance plus result minus transfers; it carries into the next month.
- "Transfer" = the manager paying the owner. These are recorded by the manager as transfers that reduce the owner balance.
- Finalized statements never change; corrections appear in the next open month as adjustment lines.
- Amounts are in IDR.

**Expenses**

- All confirmed expense lines for the villa, organized by month, with supplier receipt photos if attached. The owner may add, edit and delete their own owner-paid expenses.

---

## 6. Questions about a statement

```mermaid
flowchart TD
    A["Statement detail"] --> B["Ask a question"]
    B --> C["Opens WhatsApp or email to the manager, statement reference included"]
    C --> D["Manager answers outside the app"]
    D --> E{"Correction needed?"}
    E -->|yes| F["Manager records an adjustment in the next period"]
    E -->|no| G["Done"]
```

Keeping questions outside the app avoids building a messaging feature in version 1.

---

## 7. Notifications

None in the MVP: the owner opens the app or receives the PDF from the manager by WhatsApp or email.

Later:

| Event | Channel | Notes |
|---|---|---|
| New statement ready | Email with a link | Main notification |
| Transfer recorded | Email | Optional |

Push stays optional and off by default for owners.

---

## 8. Access problems

```mermaid
flowchart TD
    A["Owner cannot log in"] --> B{"Why?"}
    B -->|forgot password| C["Reset password by email"]
    B -->|access revoked| D["Message: contact your manager"]
    B -->|lost phone| E["Log in on the new device; manager can revoke the old device token"]
```

---

## 9. Open decisions

- Whether owners see guest first names in the calendar (default: no).
- Whether the provisional month shows the fee estimate or only income and costs (default: shows the estimate, labelled).
- **Closed:** owner adds, edits and deletes their own owner-paid expenses (built in step 4 API; screens later). Notes, flags, block dates and receipts for non-owner-paid expenses: read-only.
- **Taxes screen and who pays PB1 for other villas.** Agapanthus: 0%, owner pays via own NPWP. Open for other villas when added.
- **Download of the original Booking.com file.** The owner sees per-booking income lines in the statement detail. Whether the original OTA file is also downloadable by the owner is open.
- **A separate management fee invoice.** The 15% fee is one line on the statement PDF. A separate management invoice (commission plus reimbursables plus tax on the fee) is later; see `villaops-technical-plan.md` D16.
- **Documents and contract in the app.** Whether the owner can store or access villa documents and the management contract is open.
- **One balance per villa or one total.** With multiple villas, whether the owner balance is one combined total or one per villa is open.
- **Calendar: all villas on one timeline, one row each.** Whether the multi-villa calendar shows all villas stacked (one row per villa) or one villa at a time is open.
- **Ledger view:** whether the owner gets a dedicated ledger view (running balance per entry) is open.
- **Direct booking income date:** whether direct booking income counts on the payment received date or on the check-out date is open (documented as: payment received date per manager flow section 6; left for step 6 to decide).
- Later: the work schedule (stage C), owner-stay block requests.
