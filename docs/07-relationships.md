# 07 — Relationships & Cross-Reference

This document connects the four preceding parts: which controller uses which models/tables, the domain ERDs, and the lifecycle of the main business objects.

## 1. Route → Controller → Model → Table matrix

Route counts come from `php artisan route:list`. Tables are resolved from each controller's model imports. Models without a live table are omitted from the Tables column.

| Controller | Models used | Tables | API routes | Web routes |
|---|---|---|---:|---:|
| `AccessToken\AccessTokenConroller` | `Token` | `tokens` | 0 | 4 |
| `Admin\AlertController` | `Alert`, `Estate`, `Group`, `Meter`, `User` | `alert_groups`, `alerts`, `estates`, `meters`, `users` | 0 | 6 |
| `Admin\AssetController` | `Asset`, `Estate`, `Organization` | `assets`, `estates`, `organizations` | 0 | 6 |
| `Admin\AuthController` | `Estate`, `User` | `estates`, `users` | 0 | 18 |
| `Admin\BeneficiaryController` | `Bank`, `Beneficiary`, `Estate` | `banks`, `beneficiaries`, `estates` | 0 | 8 |
| `Admin\CustomerImportController` | — | — | 0 | 1 |
| `Admin\DashboardContoller` | `Auditlog`, `Estate`, `Feature`, `KctMeterToken`, `Logger`, `Meter`, `MeterToken`, `ModFeature`, `Organization`, `Setting`, `SpreadPayment`, `Tariff`, `TarrifState`, `Token`, `Transaction`, `User`, `UserUtility`, `UtilitiesPayment`, `Utility`, `UtilityPaymentRecord` | `auditlogs`, `estates`, `features`, `kct_meter_tokens`, `loggers`, `meter_tokens`, `meters`, `mod_features`, `organizations`, `settings`, `spread_payments`, `tariffs`, `tarrif_states`, `tokens`, `transactions`, `user_utilities`, `users`, `utilities`, `utilities_payments`, `utility_payment_records` | 0 | 53 |
| `Admin\EstateController` | `Estate`, `EstateModFeature`, `Logger`, `Marketer`, `Meter`, `ModFeature`, `Setting`, `Tariff`, `User`, `Utility` | `estate_mod_features`, `estates`, `loggers`, `marketers`, `meters`, `mod_features`, `settings`, `tariffs`, `users`, `utilities` | 0 | 14 |
| `Admin\ExportControler` | — | — | 0 | 4 |
| `Admin\MarketerController` | `Estate`, `Marketer` | `estates`, `marketers` | 0 | 8 |
| `Admin\MeterImportController` | `Estate`, `Meter` | `estates`, `meters` | 1 | 3 |
| `Admin\TariffController` | `Auditlog`, `Estate`, `Logger`, `Meter`, `MeterToken`, `Tariff`, `TarrifState`, `Token`, `Transaction`, `User` | `auditlogs`, `estates`, `loggers`, `meter_tokens`, `meters`, `tariffs`, `tarrif_states`, `tokens`, `transactions`, `users` | 0 | 17 |
| `Admin\TokenController` | `Auditlog`, `ClearcreditToken`, `CompensationToken`, `CreditToken`, `Estate`, `KctToken`, `Meter`, `MeterToken`, `Setting`, `TamperToken`, `Tariff`, `TarrifState`, `TokenLedger`, `Transaction`, `User`, `UtilitiesPayment`, `PostpaidAccumulationPayment`, `Logger` | `auditlogs`, `clearcredit_tokens`, `compensation_tokens`, `credit_tokens`, `estates`, `kct_tokens`, `loggers`, `meter_tokens`, `meters`, `postpaid_accumulation_payments`, `settings`, `tamper_tokens`, `tariffs`, `tarrif_states`, `token_ledgers`, `transactions`, `users`, `utilities_payments` | 0 | 50 |
| `Alert\UserAlertController` | — | — | 5 | 0 |
| `AnalyticController` | `Token`, `Transaction` | `tokens`, `transactions` | 6 | 0 |
| `AppSettingController` | `AppSetting`, `Logger` | `app_settings`, `loggers` | 1 | 0 |
| `AuditlogController` | `Auditlog`, `Estate`, `Transaction` | `auditlogs`, `estates`, `transactions` | 0 | 3 |
| `Auth\LoginController` | `Estate`, `EstateModFeature`, `Logger`, `ModFeature`, `Setting`, `Tariff`, `TarrifState`, `User`, `UtilitiesPayment` | `estate_mod_features`, `estates`, `loggers`, `mod_features`, `settings`, `tariffs`, `tarrif_states`, `users`, `utilities_payments` | 4 | 0 |
| `Auth\RegisterController` | `Estate`, `Logger`, `Meter`, `SecretToken`, `User` | `estates`, `loggers`, `meters`, `secret_tokens`, `users` | 5 | 0 |
| `Bills\BillsController` | `Logger`, `Transaction`, `User` | `loggers`, `transactions`, `users` | 6 | 0 |
| `EmergencyTokenController` | `Logger`, `Meter`, `Tariff` | `loggers`, `meters`, `tariffs` | 2 | 0 |
| `Estate\CustomerImportController` | `Estate`, `Meter`, `User` | `estates`, `meters`, `users` | 0 | 5 |
| `Estate\EstateController` | `Estate`, `Meter`, `Token`, `User` | `estates`, `meters`, `tokens`, `users` | 8 | 0 |
| `Estate\EstateServiceController` | `Comment`, `Estate`, `EstateService`, `Meter`, `MeterToken`, `Service`, `Tariff`, `TarrifState`, `Token`, `Transaction`, `User` | `comments`, `estate_services`, `estates`, `meter_tokens`, `meters`, `services`, `tariffs`, `tarrif_states`, `tokens`, `transactions`, `users` | 0 | 14 |
| `Estate\IssueApiController` | `Estate`, `IssueMessage`, `Logger`, `LoggedIssue`, `Meter` | `estates`, `issue_messages`, `logged_issues`, `loggers`, `meters` | 12 | 0 |
| `Estate\LoggedIssueController` | `Estate`, `IssueMessage`, `LoggedIssue`, `Meter`, `User` | `estates`, `issue_messages`, `logged_issues`, `meters`, `users` | 0 | 7 |
| `Feature\FeatureController` | `EstateModFeature`, `Feature`, `ModFeature`, `Slider` | `estate_mod_features`, `features`, `mod_features`, `sliders` | 2 | 0 |
| `LogController` | — | — | 6 | 0 |
| `Meter\MeterController` | `Auditlog`, `CreditToken`, `Estate`, `KctMeterToken`, `Logger`, `Meter`, `MeterRequest`, `MeterToken`, `Tariff`, `TarrifState`, `Transaction`, `Transformer`, `User`, `UtilitiesPayment`, `Utility` | `auditlogs`, `credit_tokens`, `estates`, `kct_meter_tokens`, `loggers`, `meter_requests`, `meter_tokens`, `meters`, `tariffs`, `tarrif_states`, `transactions`, `transformers`, `users`, `utilities`, `utilities_payments` | 9 | 31 |
| `NotificationController` | `AppSetting` | `app_settings` | 1 | 0 |
| `PosController` | `CreditToken`, `Estate`, `Merchant`, `Meter`, `MeterToken`, `PosLog`, `SpreadPayment`, `Tariff`, `TarrifState`, `Transaction`, `User`, `Logger` | `credit_tokens`, `estates`, `loggers`, `merchants`, `meter_tokens`, `meters`, `pos_logs`, `spread_payments`, `tariffs`, `tarrif_states`, `transactions`, `users` | 4 | 4 |
| `Profile\ProfileController` | — | — | 1 | 0 |
| `Service\ServiceController` | `Job`, `Estate`, `Rating`, `Comment`, `Service`, `Logger`, `EstateService` | `comments`, `estate_services`, `estates`, `jobs`, `loggers`, `ratings`, `services` | 7 | 0 |
| `Transaction\TransactionController` | `CreditToken`, `Estate`, `Logger`, `Meter`, `MeterToken`, `Setting`, `Transaction`, `User`, `UtilitiesPayment`, `VirtualAccountTransaction` | `credit_tokens`, `estates`, `loggers`, `meter_tokens`, `meters`, `settings`, `transactions`, `users`, `utilities_payments`, `virtual_account_transactions` | 14 | 15 |
| `Transformer\TransformerController` | `Estate`, `Meter`, `Tariff`, `Transformer`, `User` | `estates`, `meters`, `tariffs`, `transformers`, `users` | 0 | 8 |

### Table → Models

| Table | Models |
|---|---|
| [`alert_buttons`](./06-tables.md#alert_buttons) | `AlertButton` |
| [`alert_groups`](./06-tables.md#alert_groups) | `Group` |
| [`alert_images`](./06-tables.md#alert_images) | `AlertImage` |
| [`alert_users`](./06-tables.md#alert_users) | `AlertUser` |
| [`alerts`](./06-tables.md#alerts) | `Alert` |
| [`app_settings`](./06-tables.md#app_settings) | `AppSetting` |
| [`assets`](./06-tables.md#assets) | `Asset` |
| [`auditlogs`](./06-tables.md#auditlogs) | `Auditlog` |
| [`audits`](./06-tables.md#audits) | `Audit` |
| [`banks`](./06-tables.md#banks) | `Bank` |
| [`beneficiaries`](./06-tables.md#beneficiaries) | `Beneficiary` |
| [`bulks`](./06-tables.md#bulks) | `Bulk` |
| [`clearcredit_tokens`](./06-tables.md#clearcredit_tokens) | `ClearcreditToken` |
| [`comments`](./06-tables.md#comments) | `Comment` |
| [`compensation_tokens`](./06-tables.md#compensation_tokens) | `CompensationToken` |
| [`credit_tokens`](./06-tables.md#credit_tokens) | `CreditToken` |
| [`dyaccounts`](./06-tables.md#dyaccounts) | `Dyaccount` |
| [`estate_mod_features`](./06-tables.md#estate_mod_features) | `EstateModFeature` |
| [`estate_services`](./06-tables.md#estate_services) | `EstateService` |
| [`estates`](./06-tables.md#estates) | `Estate` |
| [`features`](./06-tables.md#features) | `Feature` |
| [`issue_messages`](./06-tables.md#issue_messages) | `IssueMessage` |
| [`jobs`](./06-tables.md#jobs) | `Job` |
| [`kct_meter_tokens`](./06-tables.md#kct_meter_tokens) | `KctMeterToken` |
| [`kct_tokens`](./06-tables.md#kct_tokens) | `KctToken` |
| [`logged_issues`](./06-tables.md#logged_issues) | `LoggedIssue` |
| [`loggers`](./06-tables.md#loggers) | `Logger` |
| [`login_securities`](./06-tables.md#login_securities) | `LoginSecurity` |
| [`marketers`](./06-tables.md#marketers) | `Marketer` |
| [`merchants`](./06-tables.md#merchants) | `Merchant` |
| [`meter_requests`](./06-tables.md#meter_requests) | `MeterRequest` |
| [`meter_tokens`](./06-tables.md#meter_tokens) | `MeterToken` |
| [`meters`](./06-tables.md#meters) | `Meter` |
| [`migration_maps`](./06-tables.md#migration_maps) | `MigrationMap` |
| [`migration_states`](./06-tables.md#migration_states) | `MigrationState` |
| [`mod_features`](./06-tables.md#mod_features) | `ModFeature` |
| [`oauth_access_tokens`](./06-tables.md#oauth_access_tokens) | `OauthAccessToken` |
| [`organizations`](./06-tables.md#organizations) | `Organization` |
| [`pos_logs`](./06-tables.md#pos_logs) | `PosLog` |
| [`postpaid_accumulation_payments`](./06-tables.md#postpaid_accumulation_payments) | `PostpaidAccumulationPayment` |
| [`ratings`](./06-tables.md#ratings) | `Rating` |
| [`secret_tokens`](./06-tables.md#secret_tokens) | `SecretToken` |
| [`services`](./06-tables.md#services) | `Service` |
| [`settings`](./06-tables.md#settings) | `Setting` |
| [`sliders`](./06-tables.md#sliders) | `Slider` |
| [`spread_payments`](./06-tables.md#spread_payments) | `SpreadPayment` |
| [`tamper_tokens`](./06-tables.md#tamper_tokens) | `TamperToken` |
| [`tariffs`](./06-tables.md#tariffs) | `Tariff` |
| [`tarrif_states`](./06-tables.md#tarrif_states) | `TarrifState` |
| [`terminals`](./06-tables.md#terminals) | `Terminal` |
| [`tid_configs`](./06-tables.md#tid_configs) | `TidConfig` |
| [`token_ledgers`](./06-tables.md#token_ledgers) | `TokenLedger` |
| [`tokens`](./06-tables.md#tokens) | `Token` |
| [`transactions`](./06-tables.md#transactions) | `Transaction` |
| [`transformers`](./06-tables.md#transformers) | `Transformer` |
| [`user_utilities`](./06-tables.md#user_utilities) | `UserUtility` |
| [`users`](./06-tables.md#users) | `User` |
| [`utilities`](./06-tables.md#utilities) | `Utility` |
| [`utilities_payments`](./06-tables.md#utilities_payments) | `UtilitiesPayment` |
| [`utility_payment_records`](./06-tables.md#utility_payment_records) | `UtilityPaymentRecord` |
| [`virtual_account_transactions`](./06-tables.md#virtual_account_transactions) | `VirtualAccountTransaction` |
| [`virtual_accounts`](./06-tables.md#virtual_accounts) | `VirtualAccount` |
| [`webaccounts`](./06-tables.md#webaccounts) | `Webaccount` |


## 2. Domain ERD

Core relationships (application-level; most are not enforced by DB foreign keys). A Mermaid-capable renderer will draw this.

```mermaid
erDiagram
    USER ||--o{ METER : owns
    USER }o--|| ESTATE : belongs_to
    ESTATE ||--o{ METER : has
    ESTATE ||--o{ TARIFF : configures
    TARIFF ||--o{ TARRIF_STATE : has_rates
    METER ||--o{ CREDIT_TOKEN : yields
    METER ||--o{ METER_TOKEN : records
    METER ||--o{ KCT_TOKEN : yields
    METER ||--o{ TAMPER_TOKEN : yields
    METER ||--o{ CLEARCREDIT_TOKEN : yields
    METER }o--|| TRANSFORMER : connected_to
    USER ||--o{ TRANSACTION : makes
    ESTATE ||--o{ TRANSACTION : has
    TRANSACTION ||--o| CREDIT_TOKEN : settles
    ESTATE ||--o{ UTILITY : defines
    UTILITY ||--o{ USER_UTILITY : subscribed
    USER_UTILITY ||--o{ UTILITY_PAYMENT_RECORD : ledger
    USER ||--o{ UTILITIES_PAYMENT : owes
    SERVICE ||--o{ ESTATE_SERVICE : offered_as
    ESTATE ||--o{ ESTATE_SERVICE : offers
    ESTATE_SERVICE ||--o{ COMMENT : has
    ESTATE_SERVICE ||--o{ RATING : has
    USER ||--o{ LOGGED_ISSUE : logs
    LOGGED_ISSUE ||--o{ ISSUE_MESSAGE : threads
    ESTATE ||--o{ ALERT : publishes
    ALERT ||--o{ ALERT_GROUP : targets
    ALERT ||--o{ ALERT_USER : delivers
    ALERT ||--o{ ALERT_BUTTON : has
    ALERT ||--o{ ALERT_IMAGE : has
    MOD_FEATURE ||--o{ ESTATE_MOD_FEATURE : enabled_as
    ESTATE ||--o{ ESTATE_MOD_FEATURE : subscribes
    BANK ||--o{ ESTATE : settles_to
    MARKETER ||--o{ ESTATE : manages
    ESTATE ||--o{ BENEFICIARY : pays
```

## 3. Token & payment lifecycles

### 3.1 Prepaid credit token (own meter)

```
validate meter ──▶ calculate-token-fees-amount
      │
      ▼
create Transaction (status 0 = PAYMENT_PENDING, pay_type = gateway)
      │
      ▼
customer pays via Paystack/Flutterwave/Remita/Enkpay
      │
      ▼
verify payment ──▶ Meter::getNewToken()
      │                 ├─ calculateTokenValues()          (fees, estate fee, arrears, utilities, VAT, units)
      │                 ├─ TokenGenerationService::generateMeterToken()
      │                 ├─ create CreditToken (status 2) + MeterToken (if KCT)
      │                 ├─ LedgerService::recordTransactionLedger()
      │                 ├─ update Transaction status 2 (COMPLETE)
      │                 └─ MeterTokenGenerated event → e-mail/push
      ▼
return token
```

- Failure after payment → `Transaction.status = 3` (`SERVICE_PENDING`), wallet refund when `wallet_creditted <= 0`, retry via `retry-credit-token` / admin retry endpoints.
- "Pay for others" adds `receiver_meterNo` and uses `credit_token_others` ledger type.

### 3.2 Postpaid token

```
Meter::getNewPostpaidToken()
  ├─ LedgerService::estateSupportsPostpaid() / estateCanVendPostpaid()
  ├─ calculateTokenValuesByAmount()
  ├─ Transaction created directly as status 2
  ├─ generate token, store CreditToken + MeterToken
  └─ record token ledger
```

Tamper / clear-credit / KCT postpaid variants live on `Meter` (`getNewPostpaidTamperToken`, `getNewPostpaidClearCreditToken`, `getNewPostpaidKctToken`).

### 3.3 Transaction status flow

```
0 PAYMENT_PENDING ──▶ 2 COMPLETE
       │  │
       │  ├──▶ 1 PAYMENT_FAILED
       │  └──▶ 3 SERVICE_PENDING ──(retry)──▶ 2 COMPLETE
       └──▶ 4 PENDING_REVIEW
```

### 3.4 Estate access tokens

```
generate-token ──▶ Token (status pending / expires_at)
   ├─ approve-token    → active
   ├─ disapprove-token → inactive
   └─ delete-token     → removed
Token::is_expired is appended automatically from expires_at
```

### 3.5 Utilities & arrears

```
Utility (type = debt | service_charge)
   └─ UserUtility (per customer, status 0..3)
        └─ UtilityPaymentRecord (payment applications)
Legacy arrears: UtilitiesPayment (type = utilities | admin_fee), status 2 = paid
```

### 3.6 Issue tracking

```
LoggedIssue (status 0 OPEN)
   ├─ assign resolver (resolved_by)
   ├─ 1 IN_PROGRESS
   ├─ 2 RESOLVED
   └─ 3 CLOSED
IssueMessage threads (sender_id / receiver_id)
```

### 3.7 Alerts

```
Alert (type, priority, mode, schedule)
   ├─ AlertGroup  (all_users / estates / users / meter_numbers targeting)
   ├─ AlertButton (CTA)
   ├─ AlertImage  (media)
   └─ AlertUser   (delivery + acknowledged_at)
```

## 4. Feature-gating flow

```
Request with defaults.feature
        │
FeatureControlMiddleware
        │
  ModFeature (slug available?) ──no──▶ 403 Feature not available
        │ yes
  EstateModFeature (user's estate subscribed & available?) ──no──▶ 403 Estate not subscribed
        │ yes
      Controller
```

## 5. Where to look next

- Endpoint details → [02-api.md](./02-api.md)
- Method-level behaviour → [04-controllers.md](./04-controllers.md)
- Relationship definitions → [05-models.md](./05-models.md)
- Exact columns/indexes → [06-tables.md](./06-tables.md)
