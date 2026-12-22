# VillaOps: Owner flows

> **Changed 3 Dec 2026 (logins and design files).** Login is email and password for all roles. Signed owner links and magic-link login removed; passkeys remain a later option.
>
> **Changed 29 Nov 2026.** The owner view is now strictly **read-only**. The management company holds the money and does all the input; the owner (Reinder, for Agapanthus) supervises. The owner sees bookings, costs with receipts, the running owner balance, transfers and finalized statements with the invoice PDF, and can change nothing. Login is email and password. One villa in the MVP; the multi-villa overview is kept for stage B. The separate management invoice is gone from the MVP: the 15% fee is one line on the monthly statement PDF.

All flows for the villa owner role (read-only), in Mermaid. Owners use a phone mostly and never see input screens, staff tools or other owners' data. Companion files: `villaops-flows-manager.md`, `villaops-flows-staff.md`.

Contents

1. Access and login
2. Navigation map
3. Overview and villa view
4. Calendar and schedule
5. Statements and the invoice PDF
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

- The owner role has no write endpoints at all; the policy matrix tests this.
- An owner sees only their own villas. A test checks that one villa's owner never sees another villa.
- Later: passkeys.

---

## 2. Navigation map

```mermaid
flowchart TD
    O["Owner app, read-only"] --> T1["Overview"]
    O --> T2["Calendar"]
    O --> T3["Costs"]
    O --> T4["Statements"]
    T1 --> A2["Villa view: this month, balance"]
    T2 --> B2["Month view of stays"]
    T3 --> D1["Cost lines by month, with receipts"]
    T4 --> C1["Statement list"]
    T4 --> C2["Statement detail"]
    T4 --> C4["Download or share invoice PDF"]
```

No plus button, no edit, no delete, no swipe actions anywhere in the owner app.

---

## 3. Overview and villa view

```mermaid
flowchart TD
    A["Overview"] --> B["Owner balance: what the management company holds for you"]
    A --> C["This month so far, provisional: income, costs, 15% fee estimate"]
    A --> D["Last transfer: amount and date"]
    A --> E["Latest finalized statement"]
    C --> F["Month switcher"]
    F --> G["Income lines, costs by category, fee, result"]
```

- Figures come from the ledger, so they match the statements exactly.
- Income counts in the calendar month of the check-out date, not on the payout date. This can switch to the payout date later, when a payout CSV exists.
- Months that are not yet finalized are labelled as provisional; the fee shown there is an estimate until the month is finalized.
- Later (stage B): one card per villa when an owner has more than one.

---

## 4. Calendar and schedule

```mermaid
flowchart TD
    A["Calendar"] --> C["Month view"]
    C --> D["Booked days: solid"]
    C --> F["Blocked days: owner stay or maintenance"]
    C --> G["Tap a day"]
    G --> H["Booking dates, nights, source"]
```

- The calendar comes from iCal and direct bookings. No guest financials per booking; money is shown per month.
- Later: held days (stage B), the work schedule of cleans and maintenance with no staff names (stage C), and owner-stay block requests that go to the manager for approval.

---

## 5. Statements and the invoice PDF

```mermaid
flowchart TD
    A["Statements"] --> B["List by month, finalized only"]
    B --> C["Open a statement"]
    C --> D["Opening balance, income, costs, 15% fee, result, transfers, closing balance"]
    D --> E["Expand: income lines with check-out months, cost lines with receipts"]
    C --> F["Download the invoice PDF"]
    C --> G["Share with the phone share sheet"]
    C --> K{"Correction after finalization?"}
    K -->|yes| L["Shown as an adjustment line in a later statement"]
```

- The invoice PDF is the document the management company used to make by hand; it is now generated automatically when they finalize the month.
- Result = income minus costs minus the 15% management fee (PB1 is 0% for Agapanthus; the owner pays it via their own NPWP). Closing balance = opening balance plus result minus transfers, and it carries into next month.
- The fee is posted once per month, so it can never appear twice.
- Amounts are in IDR. Finalized statements never change; corrections appear in the next open month.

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

Keeping questions outside the app avoids building a messaging feature in version 1, and keeps the owner view read-only.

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
- Later: the work schedule (stage C), owner-stay block requests.
- **Ledger page and bookings per villa (open, to brainstorm):** whether the owner has a dedicated per-villa bookings list (including future bookings) and a ledger view is open and to brainstorm.
- **Conflict — owner navigation:** this doc lists Overview, Calendar, Costs, Statements as owner navigation. The mockup shows no bottom bar for the owner. Mark as conflict to resolve before the owner screens are built.
