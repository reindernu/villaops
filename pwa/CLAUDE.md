# VillaOps PWA — Claude Code Rules

Nothing below is built yet. These are the contracts for future code.

## App list (plan section 8)

The PWA (`pwa/`) is a Quasar 2 app (TypeScript, Composition API with script setup, PWA mode).

## Architecture rules

- Use only the typed API client and query hooks in `services/queries`
- Pages never call the API directly and hold no business rules
- The owner role is read-only: no add, edit or delete actions on owner pages

## Where to find what

| What                | Where                           |
| ------------------- | ------------------------------- |
| Pages               | `pages/<role>/`                 |
| UI components       | `components/`                   |
| Server data         | `services/queries/`             |
| Shared behaviour    | `composables/`                  |
| State               | `stores/`                       |
| Constants           | `config/`                       |
| Colors              | `src/css/quasar.variables.scss` |
| Statuses and colors | `config/statuses.ts`            |
| Role navigation     | `config/nav.ts`                 |

## UI rules

- Lists use `ResponsiveList`
- Forms open in dialogs
- No horizontal scrolling at 390px
- Statuses and colors come from `config/statuses.ts` — never color-only

## Code rules

- No raw `fetch` — use the typed API client only
- No `any` TypeScript type
- No hard-coded colors outside `quasar.variables.scss`
- Anything money-affecting requires online; failed uploads show a retry button

## i18n

- English strings live in `src/i18n/en.json`
- Indonesian (`id`) in `src/i18n/id.json` (empty until translation)
- All UI strings go through vue-i18n — no hard-coded English in templates

## Before reporting a task done

Run `npm run check` (ESLint, Stylelint, Prettier, vue-tsc, Vitest). Generated API client output is excluded from lint and format checks.
