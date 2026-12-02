# VillaOps

Villa operations management: payout imports, expenses, ledger, statements and iCal calendar — replacing a Google Sheet. Built for a single management company managing short-term rentals.

## Folder layout

```
villaops/
├── api/        Laravel 13 API (PHP 8.4, PostgreSQL 18)
├── pwa/        Quasar 2 PWA (TypeScript, Vite, Composition API)
├── docs/       Project documentation
└── .ddev/      DDEV local dev environment config
```

## Local setup

Requires [DDEV](https://ddev.com) and Docker (OrbStack recommended on macOS).

```bash
# Start the environment (PostgreSQL, PHP-FPM, nginx)
ddev start

# Install dependencies
ddev composer install          # API dependencies
ddev exec -d /var/www/html/pwa npm install   # PWA dependencies

# Set up local env (copy .env.example → .env, generate APP_KEY)
ddev exec -d /var/www/html/api php artisan key:generate
```

## Single address

Everything runs on **https://villaops.ddev.site**

- `/api/*` → Laravel (PHP-FPM)
- `/*` → Quasar dev server (port 9000, started by DDEV as a daemon)

The PWA dev server starts automatically with `ddev start`.

## Check commands

```bash
# API (run inside container)
ddev exec -d /var/www/html/api composer lint   # Pint style check
ddev exec -d /var/www/html/api composer stan   # PHPStan level 6
ddev exec -d /var/www/html/api composer check  # lint + stan + audit

# PWA (run inside container)
ddev exec -d /var/www/html/pwa npm run lint        # ESLint
ddev exec -d /var/www/html/pwa npm run lint:css    # Stylelint
ddev exec -d /var/www/html/pwa npm run format:check # Prettier
ddev exec -d /var/www/html/pwa npm run typecheck   # vue-tsc
ddev exec -d /var/www/html/pwa npm run check       # all of the above
```

## SSH for private packages

The extractor package is a private GitHub repo. Register your SSH key with DDEV before installing:

```bash
ddev auth ssh
```

This passes your host SSH agent into the container so Composer can clone private repos.

## Deploy / CI

Deploy and CI configuration will be added in a future step. Everything runs inside the container — do not run `composer` or `npm` directly on the host.
