# VillaOps PWA — Claude Code Rules

## App list (plan section 8)

The PWA (`pwa/`) is a Quasar 2 app (TypeScript, Composition API with script setup, PWA mode).

## Architecture rules

- Use only the typed API client and query hooks in `services/queries`
- Pages never call the API directly and hold no business rules
- The owner role is read-only: no add, edit or delete actions on owner pages

## Where to find what

| What                | Where                                     |
| ------------------- | ----------------------------------------- |
| Pages               | `pages/<role>/`                           |
| UI components       | `components/`                             |
| Server data         | `domains/<domain>/queries.ts`             |
| Shared behaviour    | `composables/`                            |
| State               | `stores/` (Pinia) or `domains/*/store.ts` |
| Constants           | `config/`                                 |
| Colors              | `src/css/quasar.variables.scss`           |
| Statuses and colors | `config/statuses.ts`                      |
| Role navigation     | `config/nav.ts`                           |

## What is built (step 2, PWA part)

- `src/boot/api.ts` — typed fetch client (`request<T>`), `ApiError`, `queryClient`; registers Vue Query; only place `fetch` is used
- `src/boot/auth.ts` — loads token, last user, last villa from IndexedDB before first route guard runs
- `src/platform/storage.ts` — IndexedDB via idb-keyval: token, last\_user, last\_villa
- `src/domains/identity/store.ts` — Pinia session store (`useIdentityStore`): token, user, setSession, clearSession, updateUser, setFromStorage
- `src/domains/identity/api.ts` — login, logout, getMe
- `src/domains/identity/queries.ts` — `useMe()` Vue Query hook
- `src/domains/identity/pages/LoginPage.vue` — login screen (four states: default, loading, error, offline)
- `src/domains/property/api.ts` — getProperties
- `src/domains/property/queries.ts` — `usePropertiesQuery()` Vue Query hook
- `src/composables/useVilla.ts` — `useVilla()`: first property or stored last villa; `initStoredVilla`, `clearStoredVilla`
- `src/router/guards.ts` — `homeForRole(role)`, `registerGuards(router)`
- `src/layouts/AuthLayout.vue` — shell for `/login`
- `src/layouts/MainLayout.vue` — authenticated shell: villa name header, logout with confirm dialog, refreshes `/me` on mount
- `src/pages/TodayPage.vue` — home for superuser, manager, staff (empty state)
- `src/pages/OverviewPage.vue` — home for owner (empty state)
- `src/components/ScreenState.vue` — shared loading/empty/error/offline display

## Desktop layout (≥ 1024px)

Dark-green body, centred surface box, and sticky header are set in `src/layouts/MainLayout.vue` (authenticated) and `src/layouts/AuthLayout.vue` (login card); the body background override is in `src/css/app.scss`.

## UI rules

- Lists use `ResponsiveList`
- Forms open in dialogs
- Every confirmation uses `ConfirmDialog` via `$q.dialog` — never an inline `q-dialog`
- No horizontal scrolling at 390px
- Statuses and colors come from `config/statuses.ts` — never color-only

## Code rules

- No raw `fetch` — use the typed API client only (`@/boot/api` → `request<T>`)
- No `any` TypeScript type
- No hard-coded colors outside `quasar.variables.scss`
- Anything money-affecting requires online; failed uploads show a retry button

## i18n

- English strings live in `src/i18n/en.json`
- Indonesian (`id`) in `src/i18n/id.json` (empty until translation)
- All UI strings go through vue-i18n — no hard-coded English in templates

## Before reporting a task done

Run `npm run check` (ESLint, Stylelint, Prettier, vue-tsc, Vitest). Generated API client output is excluded from lint and format checks.
