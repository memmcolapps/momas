# 01 — System Overview

## 1. What the system does

**Momaspay** is a multi-tenant platform for prepaid/postpaid electricity vending and estate utility management. An *estate* is the tenant. Estate administrators configure tariffs, meters, utilities and payment gateways; residents (customers) use a mobile API to buy electricity tokens, pay bills and utility arrears, manage access tokens, log issues and receive alerts.

Core capabilities:

- **Metering & vending** — meter validation, token fee calculation, meter-token generation (including KCT, tamper, clear-credit, compensation and emergency tokens).
- **Payments** — wallet funding, energy/bill payments, arrears and gateway webhooks (Paystack, Flutterwave, Remita, Enkpay, etc.).
- **Utilities** — estate-defined utility types, per-customer subscriptions, arrears and payment ledgers.
- **Bills** — airtime, data and cable subscriptions via VTU providers.
- **Estate access tokens** — generation/approval workflow for web/app access tokens.
- **Services & issues** — artisan/service catalogue, ratings/comments, customer support issue tracking.
- **Alerts** — targeted estate notices/promotions with acknowledgement tracking.
- **Admin portal** — Blade-based back office for users, estates, meters, tariffs, tokens, reports, exports, audit.

## 2. Tech stack

| Layer | Technology |
|---|---|
| Language | PHP 8.1 / 8.2 |
| Framework | Laravel 10 |
| API auth | Laravel Passport 12 (`auth:api`) |
| Other auth | Session guard + Google2FA (`pragmarx/google2fa-laravel`), Sanctum tokens |
| Database | MySQL |
| Excel | `maatwebsite/excel` (imports/exports) |
| Auditing | `owen-it/laravel-auditing` + custom `auditlogs` table |
| QR codes | `simplesoftwareio/simple-qrcode`, `bacon/bacon-qr-code` |
| Monitoring | `sentry/sentry-laravel` |
| Cache/queue | Predis; Laravel queue |
| Front end (admin) | Blade views under `resources/views` |

## 3. Architecture & request lifecycle

```
Mobile app / POS ──HTTP──▶ routes/api.php
Admin browser ─────HTTP──▶ routes/web.php
                              │
                    middleware (auth / acess / feature_control / 2fa)
                              │
                        Controllers (app/Http/Controllers)
                         │        │            │
                    Services   Models      Exports/Imports
                 (app/Services) (app/Models)
                         │        │
                    External gateways   MySQL (72 tables)
                 (Paystack, Flutterwave, Remita,
                  Enkpay, Paybeta, CoralPay/VFD)
```

Business logic frequently lives in **models** (notably `Meter`, which contains the whole token-calculation/generation flow) and in **services** (`TokenGenerationService`, `UtilityManagementService`, `LedgerService`, payment services).

## 4. Authentication & authorization

### API (mobile/POS)

- `POST /api/login` accepts `email` + `password` **or** `meterNo` + `password`.
- Issues a **Laravel Passport** access token with a **2-hour** TTL (`LoginController`).
- Protected routes use the middleware stack `feature_control`, `auth:api`, `acess`.
- `acess` (`App\Http\Middleware\Acess`) rejects malformed/expired `Authorization: Bearer` headers.
- Estates with `ptype = WEB_ONLY` (2) cannot use app login.

### Web/admin

- Session guard `auth` plus `blockaccess`, `prevent-back-history`.
- Optional e-mail OTP + Google2FA (`LoginSecurityMiddleware`, alias `2fa`).
- `AuthController` handles login, OTP resend/verify, 2FA, forgot/reset password and logout.

### Roles

`App\Models\User` defines role constants:

| Constant | Value | Meaning |
|---|---|---|
| `SUPER_ADMIN` | 0 | Platform super administrator |
| `CUSTOMER` | 2 | Resident/customer |
| `ESTATE_ADMIN` | 3 | Estate administrator |
| `ESTATE_STAFF` | 4 | Estate staff |

> The `users.role` column comment in the live DB carries a legacy legend (`Admin=0, Agent=1, Customer=2, Business=3`). The model constants above are what the code uses; see [08-appendix](./08-appendix.md).

## 5. Multi-tenancy (estate scoping)

Almost all business data is scoped by `estate_id`:

- `users.estate_id` → `estates.id`
- `meters.estate_id`, `transactions.estate_id`, `credit_tokens.estate_id`, `utilities_payments.estate_id`, etc.
- `Token::scopeByUser` limits non-super-admins to their own estate.
- `EstateModFeature` controls which feature modules an estate has subscribed to.

## 6. Feature gating

Routes in `routes/api.php` can declare a default feature:

```php
Route::group(['defaults' => ['feature' => Feature::MOMAS_METER]], function () { ... });
```

`FeatureControlMiddleware` then verifies:

1. `mod_features.slug` exists and is available, and
2. the authenticated user's estate has an available `estate_mod_features` row.

Otherwise it returns HTTP 403 `Feature not available` / `Your Estate is not Subscribed To This Feature`.

### Feature slugs (`App\Constants\Feature`)

| Slug | Constant | Purpose |
|---|---|---|
| `momas_meter` | `MOMAS_METER` | Own-meter credit-token vending + emergency tokens |
| `other_meter` | `OTHER_METER` | Buy tokens for another meter |
| `print_token` | `PRINT_TOKEN` | Reprint / retrieve tokens |
| `access_token` | `ACCESS_TOKEN` | Estate access-token lifecycle + electricity token list |
| `services` | `SERVICES` | Artisan/service marketplace |
| `bill_payment` | `BILL_PAYMENT` | Airtime, data, cable |
| `support` | `SUPPORT` | Estate selection/default |
| `top_up` | `TOP_UP` | Wallet top-up |
| `analysis` | `ANALYSIS` | Analytics/reporting |

## 7. Response conventions

Helpers in `app/helpers.php`:

```php
error($message, $code)   // {"status": false, "message": "...", "status_code"?: ...}
success($message)        // {"status": true,  "message": "..."}
```

Most endpoints return either this envelope or an ad-hoc object such as `{"status": true, "user": {...}, "features": {...}}`. Some services use `App\Services\StandardResponse`.

## 8. Domain model at a glance

```
Estate 1─* Meter 1─* CreditToken / MeterToken / KctToken ...
  │         │
  │         └─* Tariff 1─* TarrifState
  ├─* Transaction 1─1 CreditToken
  ├─* Utility 1─* UserUtility 1─* UtilityPaymentRecord
  ├─* UtilitiesPayment
  ├─* EstateService ── Service / Comment / Rating / Job
  ├─* LoggedIssue 1─* IssueMessage
  ├─* Alert 1─* AlertGroup / AlertUser / AlertButton / AlertImage
  └─* EstateModFeature *─1 ModFeature
User 1─* Meter / Transaction / Token / CreditToken / UtilitiesPayment
```

A full ERD and cross-reference matrix is in [07-relationships.md](./07-relationships.md).

## 9. Enumerations & status codes

### Transaction status (`App\Constants\TransactionConstants` / `App\Enums\TransactionStatus`)

| Value | Constant | Meaning |
|---|---|---|
| 0 | `PAYMENT_PENDING` | Awaiting payment |
| 1 | `PAYMENT_FAILED` | Payment failed |
| 2 | `TRANSACTION_COMPLETE` | Complete |
| 3 | `SERVICE_PENDING` | Paid, service/token pending (retryable) |
| 4 | `PENDING_REVIEW` | Manual review |

### User utility status (`App\Constants\UserUtilityStatus`)

| Value | Meaning |
|---|---|
| 0 | Inactive |
| 1 | Active |
| 2 | Paid |
| 3 | Deactivated |

### Estate settings

| Enum | Values |
|---|---|
| `EstatePaytype` | 1 = `APP_ONLY`, 2 = `WEB_ONLY`, 3 = `APP_AND_WEB` |
| `EstateMeterVendingType` | 0 = `POSTPAID`, 1 = `PREPAID` |
| `ModFeature` / `EstateModFeature` | 0 = unavailable, 1 = available, 2 = temporary downtime |
| `TransactionFeeType` | `flat`, `percentage` |

### Token ledger types (`App\Models\TokenLedger`)

`credit_token`, `credit_token_others`, `tamper_token`, `clear_credit_token`, `kct_token`

### Secret token types (`App\Constants\SecretTokenType`)

`otp`, `reset_token`, `verify_email`

### Service types (`App\Constants\ServiceTypeConstants`)

`data_top_up`, `airtime_top_up`, `cable_subscription`, `credit_token`, `credit_token_others`

### Issues (`App\Models\LoggedIssue`)

| Status | Meaning |
|---|---|
| 0 | Open |
| 1 | In progress |
| 2 | Resolved |
| 3 | Closed |

Categories: Power/Meter, Token Generation, Billing/Tariff, Water/Utility, Security/Gate, Facility Maintenance, General. Priorities: `low`, `medium`, `high`, `urgent`.

### Alerts (`App\Models\Alert`, `App\Enums\AlertMode`)

| Dimension | Values |
|---|---|
| Type | `text_notice`, `image_notice`, `full_notice` |
| Priority | `low`, `medium`, `high`, `urgent` (weights 1–4) |
| Mode | `promotion`, `celebration`, `notice` |

## 10. External integrations

| Integration | Used for | Service class |
|---|---|---|
| Paystack | Card/transfer payments, verification, webhooks, virtual accounts | `PaystackPaymentService` |
| Flutterwave | Card payments / verification | `FlutterwavePaymentService` |
| Remita | Token payments / verification | `RemitaPaymentService` |
| Enkpay | e-fund / payment webhooks | `TransactionController::enkpay_*` |
| Paybeta / CoralPay VAS | VTU (airtime/data/cable) | `PaybetaService`, `CoralPayVasService` |
| VFD | Virtual account bank directory | `BankService`, `vfd_banks` |
| Vending server | Meter token generation (Stemco-style) | `TokenGenerationService` |
| Google2FA | Admin 2FA | `LoginSecurityMiddleware` |
| Sentry | Error monitoring | `sentry/sentry-laravel` |

## 11. Documentation map

- [02 — API Reference](./02-api.md)
- [03 — Web Routes](./03-web-routes.md)
- [04 — Controllers](./04-controllers.md)
- [05 — Models](./05-models.md)
- [06 — Database Tables](./06-tables.md)
- [07 — Relationships & Cross-Reference](./07-relationships.md)
- [08 — Appendix](./08-appendix.md)
