# VillaOps frontend base: proposed spec v2 (before step 4)

Status: proposed. v1 decisions Q1 to Q12 approved 19 Dec 2026. v2 adds the facts from `frontend-base-report.md` (19 Dec). Decisions still pending are in section 8. No build prompt before they are answered.

## 1. Goal and smallest version

A solid base so later screens only compose: a layered SCSS hierarchy, the app shell, two config files, seven shared components, and all existing screens moved onto it so there is one token system. Proof: Today and Overview restyled on the base. No new features, no new API.

## 2. Facts from the report (observed unless marked)

- Branch `dev`, clean. Step 3 was committed directly to `dev`; no step 3 branch exists. Base work goes on a new `feature/frontend-base` off `dev`.
- Quasar prepends `@import '@/css/quasar.variables.scss'` to EVERY scss file and every SFC `<style lang="scss">` block. So: no `@use` anywhere (it must precede `@import`); partials are loaded with `@import` from `app.scss`; variables, maps and mixins in `quasar.variables.scss` are available everywhere.
- `quasar.variables.scss` (75 lines) today also holds a `:root { --color-* }` block. Because the file is injected into every scss file, that block is compiled into each of them (follows from the injection; not seen in built CSS; check: count `--color-primary:` in the built CSS). It moves to `_tokens.scss`, which `app.scss` loads once. The variables file becomes values only.
- Existing names in use: CSS variables `--color-*` (DESIGN.md token names, plus `--color-autofill-bg`), Sass variables `$spacing-*` and `$rounded-*`. 72 raw px lines across 10 files (LoginPage 14, StatementImportRow 17, StatementImportPage 11, app.scss 15, ConfirmDialog 4, MainLayout 5, AuthLayout 3, ScreenState 1, TodayPage 1, OverviewPage 1). Zero raw hex.
- Existing global classes in `app.scss`: `.page-layout` (also redefined, scoped, in Today and Overview), `.text-on-surface-variant`, `.text-body-lg`, `.text-num`. Global rules: box-sizing, body font, normal-case `q-btn`, dark-green body from 1024px, dense inputs 48px, autofill colour, placeholder colour.
- `$spaces`, `$space-base` and `$breakpoint-md-min` (1024px) are `!default` in Quasar, so they can be overridden. `body.body--dark` exists in Quasar.
- Material Symbols is a static font: no FILL axis (from the CSS; binary not inspected). Active-tab icons cannot be filled.
- Router: no route names, paths only, and a `/:catchAll(.*)` route. A path-based "does this page exist" check always matches the catch-all, so nav needs route names.
- `src/utils/money.ts` has `formatMoney(minor, currency)` (Intl id-ID, divides by the currency's fraction digits). `MoneyText` wraps it.
- `src-pwa/manifest.json`: `theme_color` #027be3 (Quasar default), `background_color` #ffffff, no name.
- Stylelint 18.1 with `scale-unlimited/declaration-strict-value` (v1.13) currently checks colour properties only. `selector-class-pattern` is off.
- Unknown: sass version (not a direct dependency), whether the woff2 is a variable font internally.

## 3. SCSS hierarchy (`pwa/src/css/`)

```text
quasar.variables.scss   LEVEL 1  values only, no CSS output:
                                 primitives (palette light/dark, type scale, spacing, radius, shadow, motion)
                                 semantic roles (control-h, row-h, tap-min, control radius, band surface, divider)
                                 breakpoint md = 1024px, mixins (bp-up, bp-down, vo-card), $spaces override
_tokens.scss            LEVEL 2  level 1 -> CSS variables: light in :root, dark in body.body--dark;
                                 points --q-primary etc. at them. Only place with body--dark. Loaded once.
base/                   LEVEL 3  _reset, _typography (vo-text-<token> classes; mobile sizes below 1024px)
layout/                 LEVEL 4  _shell (desktop frame, header/tab/drawer), _page (vo-page, 32px sections),
                                 _surfaces (flat below 1024px, card from 1024px)
components/             LEVEL 5  _buttons _forms _chips _lists _nav _overlays _feedback (_calendar later)
app.scss                fonts, then @import levels 2 to 5 in that order, nothing else
LEVEL 6                 page/feature styles: scoped <style> in the .vue file, tokens only, never global
```

Rules:
1. A level uses only variables from levels above it. No raw colours, px sizes or radii below level 1.
2. Components use semantic variables, never primitives.
3. `body--dark` appears only in `_tokens.scss`.
4. Level 6 never overrides level 5; change the token or the component instead.
5. Global classes (in `src/css/`) use `vo-` plus BEM. Scoped classes in a .vue file keep BEM named after the component (decision 12). No custom button classes: `q-btn` only.
6. A partial over about 150 lines is split by concern. Every partial starts with a comment: what belongs here, what does not.
7. Dark tokens are defined now (DESIGN.md dark set verbatim). The toggle and dark screens are a later step.
8. Quasar's `$spaces` is overridden to the DESIGN scale (xs 4, sm 8, md 12, lg 16, xl 24, plus a `2xl` 32 key), so `q-pa-*` and DESIGN spacing are one scale. Done in prompt 4, together with migrating every existing use of Quasar's spacing and gutter classes, because the override changes them app-wide (`q-pa-lg` 24px to 16px, `q-pa-xl` 48px to 24px) and also the paragraph margin and the gutter classes. Quasar uses `$spaces` in `core/size.sass`, `flex-addon.sass` and `core/typography.sass` (report from Claude Code, 19 Dec).
9. `@import` only (Quasar's injection forbids `@use`). Sass deprecation warnings for `@import` are accepted.

Where today's `app.scss` content goes: box-sizing and body to `base/_reset`; `.text-*` to `base/_typography` as `vo-text-*`; `.page-layout` to `layout/_page` as `vo-page` (the three copies become one); dark-green body from 1024px and the desktop shell (now scoped in MainLayout and AuthLayout) to `layout/_shell`; normal-case `q-btn` to `components/_buttons`; dense 48px inputs, autofill and placeholder to `components/_forms`.

## 4. Tokens

From DESIGN.md as is: colours (light and dark), 11 type styles, spacing xs to 2xl, radius, motion, tap-min 44px. Already in code and kept: `--color-autofill-bg`.
New semantic tokens from the mockups (values read from the Stitch token config, reported before use): row-h 64px, control-h 48px, amount-field-h 56px, divider opacity 60% and 40% on outline-variant, shadow sm/md/lg, icon sizes, calendar week row 52px.

## 5. Vue

```text
layouts/MainLayout.vue   CHANGE  shell only: AppHeader, router-view, AppTabBar (<1024px) or AppDrawer (>=1024px)
layouts/AuthLayout.vue   CHANGE  desktop card styles move to layout/_shell
router/ routes files     CHANGE  add a `name` to the 4 routes (login, today, overview, money import)
config/nav.ts            NEW     per-role nav from the Stitch mockup `role_navigation_top_bottom_bars` (manager 5 tabs, staff 2, owner none); all entries always shown, an entry without a route is muted and does nothing (hasRoute only decides enabled/disabled)
config/statuses.ts       NEW     status -> label, icon, token names (requested, reserved, booked, closed, unassigned)
components/              NEW     AppHeader, AppTabBar, AppDrawer, StatusChip, MoneyText (wraps utils/money.ts),
                                 ResponsiveList (with ListRow as a thin q-item wrapper), NoticeBanner
pages/TodayPage, OverviewPage         CHANGE  restyled on the base
ConfirmDialog, ScreenState, LoginPage, StatementImportPage, StatementImportRow   CHANGE  tokens only, no raw px
dev style guide          NEW     route and page, present only when import.meta.env.DEV
assets/logos/            NEW     logo-hor, logo-icon and their dark versions
src-pwa/manifest.json    CHANGE  theme_color and background_color from DESIGN.md (name untouched)
```

A page composes shared components and never styles Quasar directly. A shared component sets no colours or sizes of its own. Not in the base: FormSheet, ChoiceChips and KpiBand (built with the first screen that uses them), account menu, notifications, dark toggle.

## 6. Lint and docs rules

- `.stylelintrc.json`, prompt 1: a `vo-` class pattern for `src/css/**` only; no `body--dark` outside `_tokens.scss`.
- `.stylelintrc.json`, prompt 4 (after the screens are migrated, otherwise `npm run check` fails on the 72 existing px lines): extend `declaration-strict-value` to size properties (font-size, line-height, padding, margin, gap, width, height, border-radius and similar; values 0, 1px, 100%, auto allowed) with the level 1 file exempt. Exact option behaviour is tested in that step.
- `pwa/CLAUDE.md`: the rules in sections 3 and 5.

## 7. Plan (estimate, not a promise; stop and ask at 7)

1 SCSS levels 1 to 3; the existing `app.scss` rules moved into their levels with no visual change (so `app.scss` is final: fonts plus imports); the three `.text-*` classes renamed to `vo-text-*` everywhere; Stylelint class pattern and dark ban; `pwa/CLAUDE.md`. 2 shell (MainLayout, AuthLayout to `layout/_shell`), config, route names, manifest. 3 components, Today and Overview, style guide page. 4 migrate the remaining screens and dialogs/states, override `$spaces` and fix the affected spacing and gutter classes, then the Stylelint size rule. 5 /sync-context.

## 8. Decisions pending (recommendation first)

1. Control height: inputs are already 48px in code (dense override). Recommendation: `control-h` 48px for q-btn and q-input; tap-min 44px stays the minimum for icon buttons, rows, chips and tabs. DESIGN.md is updated.
2. (CHANGED 20 Dec) AppHeader follows the mockups: villa selector ("All villas" default), date, bell, avatar. Bell and avatar are shown from the start even before their functionality exists; bell badge only when count > 0. Avatar opens a menu with Log out (existing ConfirmDialog). Per-screen header content and the desktop top bar: pending answers (section 10).
3. Desktop drawer 256px inside the 1024px shell, 768px for content. Recommendation: yes.
4. (CHANGED 20 Dec) Nav entries come from the mockups and are all shown; entries without a route are muted. The earlier choice of the UX plan's tab set (Today, Calendar, Costs, Money, More) is dropped; mockups lead.
5. Step 2 styles move into the hierarchy with no visual change; you check Login and Today at 390px and 1280px. Recommendation: yes.
6. Style guide page absent from the production build (checked by build and grep). Recommendation: yes.
7. New Stylelint rules: violations in files this base migrates are fixed; violations elsewhere are reported. Recommendation: yes.
8. Token names: keep `--color-*` and add `--space-*`, `--radius-*`, `--size-*`, `--shadow-*`, instead of renaming everything to `--vo-*` (a rename touches every file for no gain). Recommendation: keep.
9. Migrate all existing screens and global classes in this base, not only Today (adds prompt 4). Otherwise two token systems stay. Recommendation: yes.
10. Add `name` to the 4 routes so nav can use `hasRoute`. Recommendation: yes.
11. Active-tab icons stay unfilled (static font); active state is shown by primary colour (plus a tinted pill in the drawer). Switching to a variable icon font adds a package and size. Recommendation: accept.
12. `vo-` class pattern enforced for `src/css/**` only; scoped classes in .vue files keep component-name BEM (`today-page__actions`). Recommendation: yes.
13. Manifest: set `theme_color` and `background_color` to the DESIGN.md values; leave the name for later. Recommendation: yes.
14. `src/utils/` is not in the technical plan's frontend tree. Keep `utils/money.ts` and document the folder at sync (moving it is churn). Recommendation: keep.

## 9. Docs to update at /sync-context

DESIGN.md (new tokens, control height, white bands, flat/card rule), villaops-ux-ui-plan.md (sections 5 and 8: ResponsiveList flat/card; tab set), villaops-technical-plan.md (section 6 css tree and `utils/`, `Money` renamed `MoneyText`, D24 Stylelint rules, section 8 pwa rules), villaops-step2-spec.md ("noted for later" items done), pwa/CLAUDE.md.

## 10. Changes after the prompt 3a review (20 Dec 2026)

Decided:
- Mockups lead over the UX plan and over the earlier tab choice. Nav per role: manager Today, Inbox, Calendar, Tasks, Villas; staff Today, Week; owner no bottom bar.
- All header elements and all nav entries exist from the start, even without functionality, so layout friction shows early.
- The villa selector is a menu ("All villas" until a villa is chosen); the app is multi-villa.

Pending answers before the 3a fix prompt: per-screen header content (page-driven or fixed); where the logos go (mockups show none); desktop follows the mockup (sidebar log out icon, top bar title plus villa chip); muted entries versus a "coming soon" page; Claude Code's read-only report on `useVilla`, the API filters and roles.

To brainstorm later, put in the docs at /sync-context (flows-owner and UX plan): the owner gets a ledger page and a bookings page per villa, including future bookings. The mockups give the owner no bottom bar and one read-only overview. Not in this base.

Docs to update at sync, added: villaops-flows-owner.md (owner ledger and bookings per villa: open for discussion), villaops-ux-ui-plan.md (nav per role from the mockups, header variants), DESIGN.md (header height, tab bar height, drawer width, icon sizes 22/20px).
