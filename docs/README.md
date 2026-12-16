# Momaspay — System Documentation

Comprehensive documentation of the **Momaspay** energy-vending and estate-utility platform: its HTTP API, web admin routes, controllers, Eloquent models and database tables.

> Generated from the source tree and the **live MySQL schema** (`momas`) on 2026-12-04. Code is the source of truth; this documentation maps and summarises it.

## Documentation map

| # | Document | What it covers |
|---|---|---|
| 01 | [Overview](./01-overview.md) | Purpose, tech stack, architecture, auth, multi-tenancy, feature gating, enums and status codes, integrations |
| 02 | [API Reference](./02-api.md) | Every `routes/api.php` endpoint grouped by feature, with auth, key inputs and purpose |
| 03 | [Web Routes](./03-web-routes.md) | Every `routes/web.php` route (Blade portal + admin), grouped by module |
| 04 | [Controllers](./04-controllers.md) | All 37 controllers, their dependencies, public methods and route mappings |
| 05 | [Models](./05-models.md) | All 71 Eloquent models: tables, fillables, casts, constants, relationships, scopes, domain methods |
| 06 | [Database Tables](./06-tables.md) | All 72 live tables with columns, types, keys, indexes and foreign keys |
| 07 | [Relationships & Cross-Reference](./07-relationships.md) | Domain model / ERD, route→controller→model→table matrix, payment & token lifecycles |
| 08 | [Appendix](./08-appendix.md) | Legacy quirks, duplicate routes, framework tables, models without tables |

## Quick facts

| Item | Value |
|---|---|
| Application | `Momaspay` (Laravel) |
| Framework | Laravel 10 (`laravel/framework ^10.10`) |
| PHP | 8.1 / 8.2 |
| Database | MySQL (`momas`) — 72 tables |
| API auth | Laravel Passport (`auth:api`, Bearer tokens) |
| Web auth | Session (`auth`) + custom `acess`/`blockaccess` middleware and optional Google2FA |
| Feature gating | `feature_control` middleware → `mod_features` + `estate_mod_features` |
| Modules | 94 API endpoints (101 declarations) · 305 web routes · 37 controllers · 71 models · 72 tables |

## How to read the docs

- **API first:** start with [02-api.md](./02-api.md). Endpoints are grouped exactly as gated in `routes/api.php` (public, POS, authenticated, feature modules, webhooks, logs).
- **Behaviour:** use [04-controllers.md](./04-controllers.md) to see which controller method handles a route and what it depends on.
- **Data:** use [05-models.md](./05-models.md) for relationships/scopes and [06-tables.md](./06-tables.md) for exact column definitions.
- **Joining the dots:** [07-relationships.md](./07-relationships.md) provides the cross-reference matrix and domain ERD.

## Conventions

- Paths are shown relative to the application root. API endpoints are prefixed `/api`.
- `Bearer` means a Passport access token in `Authorization: Bearer <token>`.
- `Feature: <slug>` means the route only works when the module and the user's estate are both subscribed.
- Table columns show `Key` (`PRI`, `UNI`, `MUL`) and `Extra` (`auto_increment`, etc.) directly from `information_schema`.
- Row counts in [06-tables.md](./06-tables.md) are `TABLE_ROWS` estimates and may be stale for InnoDB.

## Regenerating

The docs are static Markdown. To refresh after schema or route changes:

```bash
php artisan route:list --json > /tmp/routes.json
# Re-query information_schema.COLUMNS / STATISTICS / KEY_COLUMN_USAGE for tables
```

No application code is modified by these documents.
