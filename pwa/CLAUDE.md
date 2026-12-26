# VillaOps PWA — Claude Code Rules

> **Changed 27 Dec 2026 (navigation).** Step 3 `routes.ts` description: `...moneyRoutes` removed (never existed). Section heading "step 4" renamed to "navigation" (step 4 is Expenses).

## App list (plan section 8)

The PWA (`pwa/`) is a Quasar 2 app (TypeScript, Composition API with script setup, PWA mode).

## Architecture rules

- Use only the typed API client and query hooks in `domains/<domain>/queries.ts`
- Pages never call the API directly and hold no business rules
- The owner role is read-only: no add, edit or delete actions on owner pages

## Where to find what

| What             | Where                                                                        |
| ---------------- | ---------------------------------------------------------------------------- |
| Pages            | `domains/<domain>/pages/` (role pages); `pages/` (Today, Overview, 404)      |
| UI components    | `components/`                                                                |
| Server data      | `domains/<domain>/queries.ts`                                                |
| TypeScript types | `domains/<domain>/types/`                                                    |
| Shared behaviour | `composables/`                                                               |
| State            | `stores/` (Pinia) or `domains/*/store.ts`                                    |
| Colors           | `src/css/quasar.variables.scss`                                              |
| Config           | `src/config/nav.ts` (nav items), `src/config/statuses.ts` (booking statuses) |

## What is built (step 2, PWA part)

- `src/boot/api.ts` — typed fetch client (`request<T>`), `ApiError`, `queryClient`; registers Vue Query; only place `fetch` is used
- `src/boot/auth.ts` — loads token, last user, last villa from IndexedDB before first route guard runs
- `src/boot/i18n.ts` — sets up vue-i18n with `en.json` and fully translated `id.json`
- `src/platform/storage.ts` — IndexedDB via idb-keyval: token, last\_user, last\_villa; objects are stored as plain copies (JSON round-trip) to avoid Vue Proxy cloning errors
- `src/domains/identity/store.ts` — Pinia session store (`useIdentityStore`): token, user, setSession, clearSession, updateUser, setFromStorage
- `src/domains/identity/api.ts` — login, logout, getMe
- `src/domains/identity/queries.ts` — `useMe()` Vue Query hook
- `src/domains/identity/pages/LoginPage.vue` — login screen (four states: default, loading, error, offline)
- `src/domains/property/api.ts` — getProperties
- `src/domains/property/queries.ts` — `usePropertiesQuery()` Vue Query hook
- `src/domains/identity/types/login.ts` — `LoginResource` TypeScript type
- `src/domains/identity/types/user.ts` — `UserResource` TypeScript type
- `src/domains/property/types/property.ts` — `PropertyResource` TypeScript type
- `src/domains/identity/routes.ts` — identity route definitions
- `src/composables/useVilla.ts` — `useVilla()`: shared module-level `_chosenVilla` (null = "All villas"); returns `{ villa, properties, isLoading, isError, refetch, chooseVilla, locked, lockVilla, unlockVilla }`; loading never auto-selects; watch clears an inaccessible stored villa on list load; `initStoredVilla`, `clearStoredVilla` (called by boot and logout/401)
- `src/router/guards.ts` — `homeForRole(role)`, `registerGuards(router)`; guards `/today` (superuser, manager, staff) and `/home` (owner)
- `src/layouts/AuthLayout.vue` — shell for `/login`
- `src/layouts/MainLayout.vue` — authenticated shell: AppHeader, router-view, AppTabBar or AppDrawer (when role has ≥ 2 visible nav items); passes `user` and `navItems` to both; handles logout via ConfirmDialog; refreshes `/me` on mount
- `src/pages/TodayPage.vue` — home for superuser, manager, staff (empty state)
- `src/pages/OverviewPage.vue` — home for owner at route `/home` (empty state)
- `src/components/AppHeader.vue` — props: `user: User`, `navItems: NavItem[]`; emits `logout`; role-aware header (manager: VillaSwitcher + date + bell + AppUserMenu; staff: title/subtitle + role pill + AppUserMenu; owner: portfolio title + optional VillaSwitcher when >1 villa + month selector + AppUserMenu); manager mobile toolbar hidden on desktop; staff/owner toolbars show on both mobile and desktop; desktop top bar (page title + VillaSwitcher chip + disabled "Add expense"/"New booking") rendered for manager/superuser only
- `src/components/AppUserMenu.vue` — two variants controlled by `drawer?: boolean` prop; header variant: round avatar q-btn + q-menu (anchor bottom-right); drawer variant: full-width button with avatar + name/role + q-menu (anchor top-left); role-based `menuItems` shared by both variants (manager/superuser: optional Import statement when `canImport`, then Villas/Staff/Profile/Language/Dark mode/Log out; staff: Profile/Language/Dark mode/Notifications/Contact manager/Log out; owner: Profile/Language/Dark mode/Contact manager/Log out); only Import statement and Log out are enabled
- `src/components/AppFab.vue` — q-fab with disabled actions (manager/superuser: Snap receipt/Add cost/Add direct booking/Block dates; staff: Snap receipt/Add cost; owner: no button); mobile only via CSS `.vo-fab`
- `src/components/AppTabBar.vue` — mobile bottom tab bar (prop: `items: NavItem[]`); visible below 1024px; disabled items (no route) render as `<button disabled>` with 0.4 opacity; active tab uses primary colour, icons always unfilled
- `src/components/AppDrawer.vue` — desktop left drawer (props: `items: NavItem[]`, `user: User`); emits `logout`; 256px wide, logo-hor + role label at top, active item has secondary-container pill, disabled items show muted, bottom section has `AppUserMenu` drawer variant (clickable popover with same role-based items) and a separate logout icon button; shown above 1024px via Quasar `show-if-above`
- `src/components/ScreenState.vue` — shared loading/empty/error/offline display
- `src/components/ErrorPage.vue` — shared full-page error layout: logo (25% wide, height auto), title, message, button; full-page errors use ErrorPage
- `src/components/ConfirmDialog.vue` — base confirmation dialog, opened with `$q.dialog`
- `src/domains/property/components/VillaSwitcher.vue` — dropdown (`q-btn` + `q-menu`); props: `manageableOnly?` (hides "All villas", shows only manage-access villas), `iconClass?`, `nameClass?`, `disable?`; uses `useVilla()` internally; fallthrough attrs go to `q-btn`; label = villa name, "All villas", or "Choose a villa" (manageableOnly, nothing chosen)
- `src/platform/storage.ts` — added `clearVilla()` to delete `last_villa` from IndexedDB without touching token or user
- `tests/guards.spec.ts` — route guard tests
- `tests/storage.spec.ts` — storage plain-copy test
- `tests/villa.spec.ts` — useVilla unit tests: default null, choice persisted, cleared on logout, inaccessible villa falls back

## What is built (step 3, PWA part)

- `src/boot/api.ts` — changed: skip `Content-Type: application/json` when `options.body instanceof FormData`
- `src/css/app.scss` — font imports + partial imports; `.vo-text-num` (tabular-nums, nowrap) is in `base/_typography.scss`
- `src/utils/money.ts` — new: `formatMoney(minor: number, currency: string): string` using `Intl.NumberFormat('id-ID', { style: 'currency', currency })` with `maximumFractionDigits = 0` default
- `src/domains/booking/api.ts` — new: `previewImport(propertyId, file)` and `confirmImport(propertyId, file, token, answers)` using FormData
- `src/domains/booking/queries.ts` — new: `usePreviewImport()` and `useConfirmImport()` useMutation hooks
- `src/domains/booking/routes.ts` — new: route `/finances/import` under MainLayout (renamed from `/money/import`)
- `src/domains/booking/types/StatementImport.ts` — TypeScript types matching both Resources
- `src/domains/booking/pages/StatementImportPage.vue` — full import screen: VillaSwitcher (manageable-only) above file picker; auto-selects if exactly one manageable villa; villa change resets to idle and ignores in-flight previews; switcher disabled while confirm runs; redirects to /today if no manageable villas; idle → preview → confirmed states, filters, month groups, flagged-row answers, ConfirmDialog for invoiced changes.
- `src/domains/booking/components/StatementImportRow.vue` — always-visible summary + badge, expand on tap, old values, block reason, flag UI with receiver toggle and amount input
- `src/pages/TodayPage.vue` — changed: removed Import statement button
- `src/router/routes.ts` — changed: `...bookingRoutes` added; `home` route (OverviewPage at `/home`) replaces former `overview` route at `/overview`

## What is built (navigation, PWA part)

- `src/domains/shared/initials.ts` — new: `userInitials(name)` shared helper; replaces duplicated computation in AppHeader (via AppUserMenu) and AppDrawer
- `src/config/nav.ts` — changed: manager/superuser tabs are Today, Inbox, Calendar, Finances, Tasks; staff tabs are Today, Calendar; owner tabs are Home, Calendar, Finances; `villas` and `week` entries removed
- `src/router/guards.ts` — changed: `homeForRole` returns `/home` for owner (was `/overview`)
- `src/router/routes.ts` — changed: `home` route at `/home` (OverviewPage); `...bookingRoutes` spread
- `src/domains/booking/routes.ts` — changed: import path moved from `/money/import` to `/finances/import`, route name `finances-import`
- `src/components/AppUserMenu.vue` — new: two-variant component (header + drawer); `canImport?: boolean` prop shows Import statement item for manager/superuser with manage-access villa; `drawer?: boolean` prop switches to full-width button with popover for the sidebar footer
- `src/components/AppFab.vue` — new: q-fab with disabled create actions; shown phone-only via `.vo-fab` CSS; owner has no button
- `src/components/AppHeader.vue` — changed: uses AppUserMenu; passes `canImport` for manager/superuser; owner header now has optional VillaSwitcher (hidden when ≤ 1 villa)
- `src/components/AppDrawer.vue` — changed: footer uses `AppUserMenu` with `drawer` prop instead of static avatar row; `userInitials` import removed
- `src/css/components/_drawer.scss` — changed: added `.vo-drawer__user-trigger` rule (button reset + flex + hover state)
- `src/layouts/MainLayout.vue` — changed: FAB placed via `q-page-sticky lt-md`; `/home` check replaces `/overview`; drawer shown for all roles with ≥ 2 nav items (owner now qualifies)
- `tests/guards.spec.ts` — updated: `/home` replaces `/overview`; owner login redirect test added; finances staff redirect tests removed
- `tests/nav.spec.ts` — new: `navItemsForRole` coverage for all four roles (entries, order, disabled state)

## Styles

### Hierarchy (6 levels)

| Level | File(s)                                                                                                                                                                           | Contains                                                                                                               |
| ----- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| 1     | `src/css/quasar.variables.scss`                                                                                                                                                   | Sass variables, palette maps, type scale, breakpoint map, mixins — values only, no CSS rules                           |
| 2     | `src/css/_tokens.scss`                                                                                                                                                            | `:root` CSS custom properties (`--color-*`, `--space-*`, `--radius-*`, `--size-*`); `body.body--dark` overrides        |
| 3     | `src/css/base/_reset.scss`, `base/_typography.scss`                                                                                                                               | Box-sizing reset, body defaults; `.vo-text-*` utility classes                                                          |
| 4     | `src/css/layout/_page.scss`, `layout/_shell.scss`                                                                                                                                 | `.page-layout` centring; desktop body backdrop; `vo-shell` (MainLayout); `vo-auth-wrapper`/`vo-auth-card` (AuthLayout) |
| 5     | `src/css/components/_buttons.scss`, `components/_forms.scss`, `components/_header.scss`, `components/_header-desktop.scss`, `components/_tab-bar.scss`, `components/_drawer.scss` | Global Quasar component overrides; `_header` = mobile/shared rules; `_header-desktop` = desktop top bar rules          |
| —     | `src/css/app.scss`                                                                                                                                                                | Font imports + `@import` of all partials; nothing else                                                                 |

### Rules

- A level uses only variables from levels above it. No raw colours, px sizes or radii below level 1.
- `body--dark` is in `_tokens.scss` only — nowhere else in the project.
- Global utility classes use the `vo-` prefix plus BEM (`vo-text-body-lg`). Scoped component classes use BEM named after the component (`import-row__net`). No custom button classes.
- Sizes: use Sass variables (`$control-h`, `$spacing-lg`, `$rounded-md`) in SCSS; CSS custom properties (`--size-control-h`, `--space-lg`) in templates and JS. Spacing scale (DESIGN): xs 4, sm 8, md 12, lg 16, xl 24, 2xl 32 (px). These are also the values of Quasar's `$spaces`, so `q-pa-lg` = 16px. No raw px in size properties — use `$spacing-*`, `$type-scale` map-get, or named variables from level 1; `0`, `1px`, `100%`, `auto`, `inherit`, `1`, `-1px`, and viewport units (`100vh` etc.) are allowed literals. The size lint rule (`scale-unlimited/declaration-strict-value`) enforces this for `src/**` files; `quasar.variables.scss` is exempt.
- Use `@import` for partials, not `@use` — Quasar's vite plugin injects `quasar.variables.scss` via `@import` and mixing the two systems fails in Sass 1.x. Use `map-get()` (not `map.get()`); `scss/no-global-function-names` is disabled for `src/css/**` in `.stylelintrc.json` for this reason.
- A partial over ~150 lines should be split by concern into separate partials.
- Every partial starts with a 2-line comment: what belongs here, what does not.
- Images get a height or a width, the other stays auto. Both fixed (thumbnails, avatars) only with `object-fit: cover` or `contain`, never stretched.
- TODO prompt 4: `.login-*` selectors in `_shell.scss` move into `LoginPage.vue` scoped styles once LoginPage is migrated to `vo-` / `page-` class names.

## Desktop layout (≥ 1024px)

Dark-green body, centred surface box, and sticky header are set in `src/layouts/MainLayout.vue` (authenticated) and `src/layouts/AuthLayout.vue` (login card); the body background override is in `src/css/layout/_shell.scss`.

The authenticated shell uses `q-layout view="lHh lpR fFf"`. The `l` in the top-left position means the left drawer is in the top-left cell; the header (`Hh`) sits only above the content pane, not above the drawer. Below 1024px the drawer is hidden (`show-if-above`) and the header spans the full width as on mobile.

At ≥ 1024px, `_shell.scss` overrides the shell to a CSS Grid (256px drawer column + 1fr content column). Quasar's `q-header` normally uses `position: fixed` relative to the viewport and would escape the 1024px shell. The grid + `position: sticky !important` overrides (which beat Quasar's stylesheet class and inline styles) contain both the header (column 2, sticky) and the drawer container (column 1, full height) inside the shell. `q-page-container` padding-top and padding-left are reset to 0 because the grid handles the offsets.

Manager/superuser see the desktop top bar (page title + villa chip + action buttons) from `_header-desktop.scss`. Staff and owner have no desktop mockup — their role-specific mobile toolbar shows unchanged on desktop.

## UI rules

- `ResponsiveList` is planned and not built yet; until it exists, lists use `q-list` and `q-item` as in `DESIGN.md`. The statement import screen is built without it.
- Forms open in dialogs
- Every confirmation uses `ConfirmDialog` via `$q.dialog` — never an inline `q-dialog`
- No horizontal scrolling at 390px
- Statuses and colors come from `config/statuses.ts` — never color-only

## Code rules

- No raw `fetch` — use the typed API client only (`@/boot/api` → `request<T>`)
- No `any` TypeScript type
- No hard-coded colors outside `quasar.variables.scss`
- Anything money-affecting requires online; failed uploads show a retry button
- Keep it Capacitor-ready: no browser-only API without a capability check

## i18n

- English strings live in `src/i18n/en.json`
- Indonesian (`id`) in `src/i18n/id.json` (fully translated into Indonesian)
- All UI strings go through vue-i18n — no hard-coded English in templates

## Before reporting a task done

Run `npm run check` (ESLint, Stylelint, Prettier, vue-tsc, Vitest). Generated API client output is excluded from lint and format checks.
