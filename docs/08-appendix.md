# 08 — Appendix: Quirks, Legacy Notes & Caveats

This appendix records inconsistencies found while documenting the source and live schema. They are useful when debugging, onboarding, or planning refactors.

## 1. Duplicate route declarations

When the same HTTP method + URI is declared more than once, **Laravel keeps the last registration**. The following duplicates exist:

### `routes/api.php`

| Method | URI | First declaration | Effective declaration (last) |
|---|---|---|---|
| `GET` | `/api/get-estate` | Public `EstateController@get_estate` | Authenticated (`support` feature) `EstateController@get_estate` |
| `POST` | `/api/reset-password` | `LoginController@reset_password` | `RegisterController@reset_password` |
| `POST` | `/api/update-password` | Public `RegisterController@update_password` | Authenticated `RegisterController@update_password` |
| `POST` | `/api/validate` | `MeterController@validate_meter` | `MeterController@validate_mobile_meter` |
| `POST` | `/api/calculate-token-fees-amount` | `calculate_token_fees_by_amount` | `calculate_token_fees_by_amount` (identical) |

### `routes/web.php`

| Method | URI | Declarations |
|---|---|---|
| `ANY` | `/payment-check` | `TransactionController@flutter_verify`, then `TransactionController@paystack_verify` (last wins) |
| `GET` | `/auth-code` | `AuthController@auth_code` twice |
| `POST` | `/admin/update-tariffstate` | `TariffController@update_tariffstate` twice |

Also note near-duplicate aliases: `delete-tariff` / `tariff-delete`, `new-meter` / `add-new-meter`, `edit-delete` / `meter-delete`, `add-new-Tariff` / `add-new-tariff` (case-sensitive URIs).

## 2. Routes pointing to missing/commented controller methods

These route definitions reference controller methods that **do not exist** (or are commented out), so invoking them raises a "method does not exist" error at request time. They are still registered by `route:list`.

| Route | Handler | Status |
|---|---|---|
| `POST /api/register` | `RegisterController@register` | Method commented out |
| `GET /api/get-service` | `ServiceController@get_estate` | Method not found |
| `GET /api/get-token-purchase-by-month` | `AnalyticController@getTokenPurchaseByMonth` | Method commented out |
| `GET /admin/meter-deactivate` | `MeterController@meter_deactivate` | Method commented out |
| `POST /admin/generate-kct-token` | `MeterController@kct_token` | Method not found |
| `POST /admin/add_new_state_Tariff` | `TariffController@add_new_state_Tariff` | Method not found |
| `GET /admin/organization-activate` | `DashboardContoller@organization_activate` | Method not found |
| `GET /admin/organization-deactivate` | `DashboardContoller@organization_deactivate` | Method not found |
| `GET /admin/update_passsword_view` | `DashboardContoller@update_password_view` | Method not found |
| `GET /admin/utility` | `DashboardContoller@utility_index` | Method not found |
| `GET /admin/utility-store` | `DashboardContoller@utility_store` | Method not found |
| `GET /admin/utility-update` | `DashboardContoller@utility_update` | Method not found |
| `GET /admin/utility-delete` | `DashboardContoller@utility_delete` | Method not found |
| `GET /admin/pending-onboarding` (`onboarding-pending`) | `DashboardContoller@pending_onboarding` | Method not found |
| `GET /admin/view-logs` | `TokenController@view_logs` | Method not found |
| `ANY /auth_login` | `AuthController@login.blade.php` | Invalid method name (contains a dot) |
| `ANY /set-2fa` | `AuthController@set_2fa` | Method not found |
| `GET /verifyemail` | `AuthController@verifyemail` | Method not found |

> Note: `route:list` cannot validate that the referenced method is callable; it only records the string. These should be fixed or removed before relying on the routes.

## 3. Models without a backing table

These models extend `Model` but the conventional table does not exist in the live database. They are legacy/aggregate placeholders and will fail on direct query unless a table is added:

| Model | Expected convention table |
|---|---|
| `Analytic` | `analytics` |
| `Charge` | `charges` |
| `Contact` | `contacts` |
| `CustomerArrear` | `customer_arrears` |
| `Oldtransaction` | `oldtransactions` |
| `TariffHistory` | `tariff_histories` |
| `Vending` | `vendings` |
| `PosTransaction` (`App\Models\Agents`) | `pos_transactions` |

## 4. Tables without an Eloquent model

| Table | Note |
|---|---|
| `migrations` | Laravel migration history |
| `failed_jobs` | Laravel queue failures (the `jobs` table here is **service jobs**, not the queue) |
| `oauth_auth_codes`, `oauth_clients`, `oauth_personal_access_clients`, `oauth_refresh_tokens` | Passport internals (only `oauth_access_tokens` has a model) |
| `password_reset_tokens` | Framework default |
| `personal_access_tokens` | Sanctum internals |
| `vfd_banks` | Virtual-account bank directory (used via `BankService`) |

## 5. Legacy naming & typos (preserved in code/schema)

| Location | Observation |
|---|---|
| `utitlities` → `utilities` | Migration `2026_07_08_000000` renames the old `utitlities` table. `Utility` model explicitly sets `$table = 'utilities'`. |
| `tarrif_states` / `TarrifState` | Intentionally misspelled table and class; references are consistent. |
| `DashboardContoller`, `ExportControler`, `AccessTokenConroller` | Class-name typos preserved throughout routes. |
| `isAcive()` | Typo on `Estate` (alongside the correct `isActive()`). |
| `meterNo`, `NewTariffID`, `NeedKCT`, `Estate_id` | Mixed camel-case/snake-case column names from the legacy schema. |
| `features` vs `mod_features` | `features` is the legacy global flag table; `mod_features` + `estate_mod_features` are the active per-estate feature-gating tables. |
| `utilities_payments` vs `utilities` | `utilities_payments` holds charges/arrears/admin-fee payments; `utilities` defines utility types. |
| `CreditToken.getUnitAttribute` | Accessor coexists with the `unitkwh` column. |

## 6. Role legend mismatch

`User` model constants:

| Constant | Value |
|---|---|
| `SUPER_ADMIN` | 0 |
| `CUSTOMER` | 2 |
| `ESTATE_ADMIN` | 3 |
| `ESTATE_STAFF` | 4 |

`users.role` column comment in MySQL: `['Admin'=>0, 'Agent'=>1, 'Customer'=>2, 'Business'=>3]`.

The **model constants are authoritative** for authorization checks; the DB comment is stale. The middleware/Blade code also references roles `1` and `5` in places, which have no defined constant.

## 7. Security / access notes

Routes registered outside the `auth:api` group (i.e. public) include:

- `POST /api/delete-user` — deactivates a user by e-mail with no authentication.
- `POST /api/reset-password` — protected by a one-time `reset_token`, but the endpoint itself is public (expected).
- `GET/POST/PUT/PATCH/DELETE /api/e-fund`, `POST /api/enkpay_webhook`, `POST /api/paystack-webhook` — public gateway callbacks (expected, but verify signatures).
- `GET /api/get-existing-meters` — exposes meter existence data.
- `GET /api/logs*`, `DELETE /api/logs/*` — application log read/clear/delete endpoints are **not** behind `auth:api`.
- `ANY /api/pos/*` — POS endpoints are public (device-level auth is assumed externally).
- `GET /api/check-app-version`, `GET/POST /api/track-issue` — intentionally public.

Admin web routes are protected by `auth` + `blockaccess` + `prevent-back-history`; API tokens are Passport Bearer tokens with a 2-hour TTL.

## 8. Data integrity

- Only **three** foreign keys are declared at the database level:
  - `alert_images.alert_id → alerts.id`
  - `estates.bank_id → banks.id`
  - `estates.marketer_id → marketers.id`
- All other relations (e.g. `meters.estate_id`, `transactions.user_id`) are enforced only in application code. Deleting rows can orphan related records.
- Many JSON columns (`alerts.estate/users`, `transactions.breakdown`, `app_settings.value`) hold structured data without schema validation.
- `TABLE_ROWS` estimates in [06-tables.md](./06-tables.md) are approximate for InnoDB.

## 9. Response inconsistency

- Helpers `error()` and `success()` return `{"status": bool, "message": ...}`.
- `StandardResponse` returns a different shape (often `status_code`, `status`, `message`, `data`).
- Many controllers return ad-hoc JSON (`{"status": true, "user": ...}`), and some web endpoints return Blade views or redirects.
- Client code should tolerate both `status` and `status_code` fields.

## 10. Schema source & drift

The live database (`momas`) was used for [06-tables.md](./06-tables.md), while `momas.sql` is an older base dump (52 tables). Twenty-one tables are introduced only by migrations (alerts, app_settings, auditlogs, beneficiaries, issue/logged-issue tables, loggers, marketers, migration maps/states, mod features, postpaid accumulation, secret tokens, token ledgers, user utilities, utility payment records). Always treat the **live schema** as authoritative for the deployed environment and migrations as the source for fresh installs.

## 11. Configuration & secrets

- Gateway credentials live in the legacy `settings` table and/or environment config (`config/services.php`, `config/paystack`-style config). They are **not** reproduced in these docs.
- `AppSetting` caches values with prefix `app_setting_` and a 60-second TTL.
- Passport keys are stored under `storage/oauth-private.key` / `storage/oauth-public.key`; never commit or expose these.
