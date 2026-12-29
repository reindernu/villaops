---
name: "Bali Villa Ops — Design System"
description: "Calm, sunlight-legible mobile-first design system for Bali villa management and field staff operations, built for Vue + Quasar."
---

> **Changed 27 Dec 2026 (navigation, FAB actions, account menu).** Quick-create FAB: per-role actions documented (manager, staff, owner). Account menu: built as `q-menu` popover anchored to avatar button (mobile and desktop), not a bottom sheet — original spec said `q-dialog position="bottom"` for mobile but `q-menu` was built instead.
>
> **Changed 5 Dec 2026 (desktop framing and account).** From 1024px the app sits in a centred shell, at most `1024px` wide, on a `primary` backdrop, with a white header; Login is a card on that backdrop. Dark backdrop and account rules are recorded for later steps.
>
> **Changed 5 Dec 2026 (login screen components).** Login screen component mapping added to Quasar Component Mapping: filled inputs, unelevated primary button labelled "Sign in", password show/hide via `:type` binding, inline `error` prop for field-level messages.
>
> **Changed 3 Dec 2026 (logins and design files).** This file is the design tokens file. No separate tokens file exists. Cards are allowed from 1024px; the flat-list rule applies below 1024px only.

## Overview

Bali Villa Ops is a calm, flat, sunlight-legible work tool for villa managers and field staff (cleaners, pool technicians, gardeners) working one-handed on phones. Built for **Vue 3 + Quasar**.

## Screen Rules

Follow these rules on every screen without exception:

- **Mobile layout (below 1024px):** Flat, full-width lists, no cards. From 1024px, cards are allowed. Sections are a heading plus `32px` vertical space (`2xl`); list rows use faint `1px` inset dividers (`outline-variant`).
- **Containers:** Use bordered or tinted containers only for bottom sheets, form fields, notices/banners, and staff access notes.
- **Inputs:** Always filled (`surface-container-low`), light tint, `10px` radius, no heavy outline.
- **Chips:** Unselected chips are tinted (`surface-container-low` or semantic `-bg`) with no outline. Selected chips use solid `primary` fill with `on-primary` text and a leading check icon.
- **Destructive or rare actions:** Render as a small text link (`q-btn flat`) or inside an overflow menu (`q-menu`), and always require confirmation (`q-dialog`) before executing.
- **Calendar bars:** All stay bars share the same fixed height (`24px`), `4px` radius, semantic tinted fill (`status-*-bg`), and `1px` border (`status-*`), with `status-*-text` for the label. `Requested` bars use a `1px dashed` border.
- **Status:** Every status indicator must include a text label alongside its colour and icon—never colour alone.
- **Readability & currency:** Staff-facing text is at least `14px` (`body-md` / `label-lg`). Indonesian Rupiah (`Rp 450.000`) uses `tabular-nums` and never wraps (`white-space: nowrap`).
- **Dark mode:** Uses the `dark` colour set verbatim with identical layout, spacing, and content—no new borders or surface containers beyond the desktop shell's side borders. From 1024px the backdrop around the shell is `primary-container` (`#1B5E4A`); the shell is `surface` with `outline-variant` side borders and a `surface-container-low` header. (Later step.)
- **Desktop framing (from 1024px):** The whole shell (header and workspace, later also the `256px` left drawer) is at most `1024px` wide, centred, full window height, on `surface` with a soft shadow. The backdrop around it is `primary` (`#004534`). The header sits inside the shell, white (`surface-container-lowest`) with a `1px` `outline-variant` bottom line.
- **Disabled nav items:** tab bar items and drawer items that are not yet routable render at 0.4 opacity with the default cursor.
- **Account:** Account is never a bottom tab. Mobile places an initials avatar button in the top-right header that opens a `q-menu` popover (original spec: bottom sheet; built as popover); desktop places the same in the sidebar footer button, plus a standalone `logout` icon. `Log out` always asks for confirmation.
- **Login:** Flat and cardless below 1024px. From 1024px a centred `surface` card with `16px` radius and soft shadow on the `primary` backdrop. No sign-up and no social login.
- **Screen states:** Every screen must handle four states: loading (`q-skeleton`), empty, error (with retry action), and offline (with sync status notice).

## Quasar Component Mapping

| UI element | Quasar component | Rule |
| --- | --- | --- |
| Page shell & top bar | `q-layout`, `q-header`, `q-page` | Flat `surface` background, `16px` horizontal padding, no header drop shadow. From 1024px: centred shell, max `1024px`, white header with bottom line. |
| Bottom navigation | `q-footer`, `q-tabs`, `q-tab` | Fixed bottom bar on `surface`, active tab uses `primary` ink and icon. |
| Account & log out | `q-avatar`, `q-menu`, `q-dialog` | Mobile top-right avatar button opens a `q-menu` popover anchored to the button (original spec said `q-dialog position="bottom"` bottom sheet, but `q-menu` was built); desktop sidebar footer button opens a `q-menu` popover plus a standalone `logout` icon button; `Log out` always opens a confirmation `q-dialog`. Role-based menu items: manager/superuser — Import statement (when has manageable villa), Villas, Staff, Profile, Language, Dark mode, Log out; staff — Profile, Language, Dark mode, Notifications, Contact manager, Log out; owner — Profile, Language, Dark mode, Contact manager, Log out. |
| Section list & rows | `q-list`, `q-item`, `q-separator` | Full-width flat rows (`min-height: 44px`) below 1024px, no cards; cards allowed from 1024px. Use `q-separator inset` (`outline-variant`). |
| Form inputs & selects | `q-input`, `q-select` (`filled`) | Always `filled` on `surface-container-low`, `10px` radius, no `outlined` prop or heavy border. |
| Filter & choice chips | `q-chip` | Unselected: tinted fill, no border. Selected: solid `primary` fill, `on-primary` text, check icon. |
| Primary action button | `q-btn` (`unelevated`) | Solid `primary` fill, `on-primary` text, `10px` radius, `min-height: 44px`, verb-first label. |
| Buttons (all) | `q-btn` | Normal case, not uppercase; `text-transform: none` set globally in `app.scss`. |
| Destructive / rare action | `q-btn` (`flat`) or `q-menu` + `q-dialog` | Text link or overflow menu item only; always open a confirmation `q-dialog` before acting. |
| Quick-create "+" button | `q-fab`, `q-fab-action` | Floating bottom-right `primary` FAB, mobile only (`.vo-fab` CSS class). Actions per role: manager/superuser — Snap receipt · Add cost · Add direct booking · Block dates; staff (later, stage C) — Snap receipt · Add cost; owner — no FAB shown. |
| Bottom sheets & forms | `q-dialog` (`position="bottom"` or `maximized`) | `16px` top radius on `surface`, `16px` padding, sticky primary action at bottom. |
| Notices & access notes | `q-banner` | Tinted container (`surface-container-low` or semantic `-bg`), `12px` radius, `14px+` text. |
| Calendar stay bars | Evaluate QCalendar before building a custom component (check half-day bars) | Fixed `24px` height, `4px` radius, `status-*-bg` fill, `status-*-text` label, `1px` `status-*` border (`dashed` for `Requested`). |
| Loading, empty, error, offline | `q-skeleton`, `q-banner`, `q-btn` | Every screen implements all 4 states; error/offline banners include a retry or sync action. |
| Login screen | `q-input` (filled, with password toggle via `:type` binding and an icon-slot button), `q-btn` (unelevated primary, label "Sign in") | No "Remember me" checkbox. No "Forgot password?" link. Field-level errors use `q-input` `:error` and `:error-message` props. Form-level errors (wrong credentials, 429, server error, offline) render as plain text above the submit button. Flat below 1024px; card from 1024px. No sign-up or social login. |

## Colors

The palette pairs warm limestone neutrals with a botanical green primary (`#004534` light, `#93D4BA` dark) for primary actions and active navigation. Status colours are strictly semantic and always paired with a text label.

```yaml
colors:
  light:
    primary: "#004534"
    on-primary: "#FFFFFF"
    primary-container: "#1B5E4A"
    on-primary-container: "#FFFFFF"
    secondary: "#4C6359"
    on-secondary: "#FFFFFF"
    secondary-container: "#CEE9DC"
    on-secondary-container: "#1E352C"
    error: "#B91C1C"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#7F1D1D"
    background: "#F7F6F1"
    on-background: "#191C1B"
    surface: "#F7F6F1"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F0EFE8"
    surface-container: "#EAE8E0"
    surface-container-high: "#E3E1D8"
    surface-container-highest: "#DCDAD0"
    on-surface: "#191C1B"
    on-surface-variant: "#404944"
    outline: "#707974"
    outline-variant: "#D6D4CA"
    status-requested: "#B45309"
    status-requested-bg: "#FEF3C7"
    status-requested-text: "#78350F"
    status-reserved: "#1D4ED8"
    status-reserved-bg: "#DBEAFE"
    status-reserved-text: "#1E3A8A"
    status-booked: "#047857"
    status-booked-bg: "#D1FAE5"
    status-booked-text: "#064E3B"
    status-closed: "#57534E"
    status-closed-bg: "#E7E5E4"
    status-closed-text: "#292524"
    status-unassigned: "#B91C1C"
    status-unassigned-bg: "#FEE2E2"
    status-unassigned-text: "#7F1D1D"
  dark:
    primary: "#93D4BA"
    on-primary: "#003829"
    primary-container: "#1B5E4A"
    on-primary-container: "#AEF0D6"
    secondary: "#B2CCC0"
    on-secondary: "#1E352C"
    secondary-container: "#344B42"
    on-secondary-container: "#CEE9DC"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#111412"
    on-background: "#E1E3E0"
    surface: "#111412"
    surface-container-lowest: "#0B0F0D"
    surface-container-low: "#191C1B"
    surface-container: "#1D201E"
    surface-container-high: "#272B29"
    surface-container-highest: "#323633"
    on-surface: "#E1E3E0"
    on-surface-variant: "#BFC9C3"
    outline: "#89938D"
    outline-variant: "#404944"
    status-requested: "#FBBF24"
    status-requested-bg: "#451A03"
    status-requested-text: "#FDE68A"
    status-reserved: "#60A5FA"
    status-reserved-bg: "#172554"
    status-reserved-text: "#BFDBFE"
    status-booked: "#34D399"
    status-booked-bg: "#022C22"
    status-booked-text: "#A7F3D0"
    status-closed: "#A8A29E"
    status-closed-bg: "#292524"
    status-closed-text: "#E7E5E4"
    status-unassigned: "#F87171"
    status-unassigned-bg: "#450A0A"
    status-unassigned-text: "#FECACA"
```

## Typography

A single typeface—**Plus Jakarta Sans**—is used across all roles. All Indonesian Rupiah amounts (`Rp 450.000`), KPI metrics, and timers use `font-variant-numeric: tabular-nums`, never wrap (`white-space: nowrap`), and are right-aligned in list rows. Staff-facing copy is always `14px` (`body-md` / `label-lg`) or larger.

Icons: Material Symbols Rounded

```yaml
typography:
  display-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
    letterSpacing: -0.4px
  display-lg-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 32px
    letterSpacing: -0.25px
  headline-lg-mobile:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 24px
    fontWeight: 700
    lineHeight: 30px
    letterSpacing: -0.2px
  title-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 18px
    fontWeight: 700
    lineHeight: 24px
    letterSpacing: 0px
  title-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 22px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  body-sm:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 13px
    fontWeight: 400
    lineHeight: 18px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.2px
```

## Layout & Spacing

Mobile screens target `390px` width with `16px` horizontal page padding and a `4px` base grid (`4px`, `8px`, `12px`, `16px`, `24px`, `32px`). All interactive tap targets (buttons, list rows, chips, tab items) are at least `44px` tall. From 1024px a centred shell, at most `1024px` wide, is framed by `primary` in light mode and `primary-container` in dark mode. Later, the shell holds a persistent `256px` left navigation drawer (`q-drawer`) paired with a two-column grid (`24px` gutter).

```yaml
spacing:
  xs: 4px
  sm: 8px
  md: 12px
  lg: 16px
  xl: 24px
  2xl: 32px
  tap-min: 44px

shell:
  header-h: 60px       # app header
  tab-bar-h: 52px      # mobile bottom tab bar
  drawer-w: 256px      # desktop left drawer
  logo-h: 28px         # horizontal logo (drawer)
  logo-vert-h: 88px    # vertical logo (login screen)
  control-h: 48px      # standard input and button height

icons:
  nav-tab: 22px        # tab bar icons
  nav-drawer: 20px     # drawer nav icons
  nav-header-sm: 18px  # small expand/chevron icons in header
```

## Elevation & Depth

Screens below 1024px are flat on `surface` with full-width list rows separated by faint `1px` inset dividers (`outline-variant`) and `32px` section spacing—no cards and no drop shadows on page content. Cards are allowed from 1024px, and the desktop shell and login card have a soft shadow. Below 1024px, only floating action buttons (`q-fab`), bottom sheets (`q-dialog`), and sticky action bars use subtle ambient elevation.

## Shapes

Bottom sheets, notices, and access notes use `12px`–`16px` radius; buttons and filled form inputs use `10px`; calendar stay bars use `4px`; chips and status badges use `full` (`9999px`) or `8px`.

```yaml
rounded:
  sm: 6px
  DEFAULT: 10px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Transitions are brisk and grounded (`120ms` for tap feedback and chip toggles; `220ms` decelerating curve for bottom sheets and FAB expansion). Swipe actions on list rows reveal the advance or release action smoothly along the horizontal axis without bounce.

```yaml
motion:
  state-change:
    duration: 120ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 160ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

Copy is direct, calm, and action-oriented in sentence case. Use real Bali domain terms (villa names like *Villa Ombak*, *Villa Sawah*, *Villa Karang*; locations like *Canggu*, *Ubud*, *Sanur*; staff names like *Wayan*, *Made*, *Ketut*, *Putu*; guests like *Sarah M.*, *Liam K.*). Currency is always formatted as `Rp 450.000` (dot-separated thousands, no decimals) on a single line (`white-space: nowrap`). Staff-facing copy is at least `14px` (`body-md` / `label-lg`). Action labels start with verbs (*Assign*, *Accept*, *Start*, *Done*, *Add booking*, *Set price*).

Names, villas, amounts and dates in the mockups are examples only. Never hard-code them in the app; seeders may use them, locally and on staging.
