# 04 — Controllers

All 37 controllers under `app/Http/Controllers`, grouped by module. Each entry lists the controller's responsibilities, key dependencies and public methods. The **Routes** column shows endpoints exposed by `routes/api.php` (API) and `routes/web.php` (WEB); `—` means the method is internal or not directly routed.

> Summaries are functional and derived from method names/behaviour. This is a map, not a line-by-line trace; consult the source for exact validation and side effects.

## Table of contents

- **Authentication & Account** — [`LoginController`](#logincontroller), [`RegisterController`](#registercontroller), [`AuthController`](#authcontroller), [`ProfileController`](#profilecontroller)
- **Features, Settings, Notifications, Logs & Analytics** — [`FeatureController`](#featurecontroller), [`AppSettingController`](#appsettingcontroller), [`NotificationController`](#notificationcontroller), [`LogController`](#logcontroller), [`AnalyticController`](#analyticcontroller), [`AuditlogController`](#auditlogcontroller)
- **Metering & Tariffs** — [`MeterController`](#metercontroller), [`EmergencyTokenController`](#emergencytokencontroller), [`MeterImportController`](#meterimportcontroller), [`TariffController`](#tariffcontroller)
- **Tokens & Access Tokens** — [`TokenController`](#tokencontroller), [`AccessTokenConroller`](#accesstokenconroller), [`TokenLedgerController`](#tokenledgercontroller)
- **Transactions, Payments, Bills & POS** — [`TransactionController`](#transactioncontroller), [`BillsController`](#billscontroller), [`PosController`](#poscontroller)
- **Estates & Estate Services** — [`Estate/EstateController`](#estateestatecontroller), [`EstateServiceController`](#estateservicecontroller), [`Estate/CustomerImportController`](#estatecustomerimportcontroller)
- **Admin Management** — [`DashboardContoller`](#dashboardcontoller), [`Admin/EstateController`](#adminestatecontroller), [`AssetController`](#assetcontroller), [`BeneficiaryController`](#beneficiarycontroller), [`MarketerController`](#marketercontroller), [`Admin/CustomerImportController`](#admincustomerimportcontroller), [`ExportControler`](#exportcontroler)
- **Services & Issues** — [`ServiceController`](#servicecontroller), [`IssueApiController`](#issueapicontroller), [`LoggedIssueController`](#loggedissuecontroller)
- **Alerts** — [`UserAlertController`](#useralertcontroller), [`AlertController`](#alertcontroller)
- **Transformers** — [`TransformerController`](#transformercontroller)
- **Base / Placeholder** — [`Controller`](#controller)

---

## Authentication & Account

### `LoginController`

**File:** `app/Http/Controllers/Auth/LoginController.php`  
**Extends:** `Controller`

App (API) authentication: email or meter-number login, Passport token issuance, deletes/resets users, returns user profile and support contacts.

**Key dependencies:** `Feature`, `EstatePaytype`, `Estate`, `EstateModFeature`, `Logger`, `ModFeature`, `Setting`, `Tariff`, `TarrifState`, `User`, `UtilitiesPayment`

| Public method | Routes | Summary |
|---|---|---|
| `login()` | API `POST` `/api/login` | Login |
| `delete_user()` | API `POST` `/api/delete-user` | Delete user |
| `reset_password()` | — | Reset password |
| `get_user()` | API `GET` `/api/getUser` | Get user |
| `support()` | API `GET` `/api/support` | Support |

---

### `RegisterController`

**File:** `app/Http/Controllers/Auth/RegisterController.php`  
**Extends:** `Controller`

Registration/email verification and password update/reset for app users.

**Key dependencies:** `SecretTokenType`, `Estate`, `Logger`, `Meter`, `SecretToken`, `User`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `reset_password()` | API `POST` `/api/reset-password` | Reset password |
| `update_password()` | API `POST` `/api/update-password` | Update password |
| `check_user()` | API `POST` `/api/check-email` | Check user |
| `validate_email()` | API `POST` `/api/validate-email` | Validate email |

---

### `AuthController`

**File:** `app/Http/Controllers/Admin/AuthController.php`  
**Extends:** `Controller`

Web (Blade) admin authentication: login, e-mail OTP, Google2FA verification, forgot/reset password, logout.

**Key dependencies:** `EstatePaytype`, `Estate`, `User`

| Public method | Routes | Summary |
|---|---|---|
| `admin_login()` | — | Admin login |
| `login_now()` | WEB `POST` `/login-now` | Login now |
| `resend_email_code()` | WEB `GET` `/resend_email_code` | Resend email code |
| `code()` | WEB `ANY` `/code`<br>WEB `GET` `/code` | Code |
| `auth_code()` | WEB `GET` `/auth-code` | Auth code |
| `verify_code()` | WEB `POST` `/verify-code`<br>WEB `ANY` `/verify_code` | Verify code |
| `resend_code()` | WEB `ANY` `/resend_code` | Resend code |
| `log_out()` | WEB `ANY` `/logout` | Log out |
| `admin_dashboard()` | — | Admin dashboard |
| `verify2fa_view()` | WEB `ANY` `/verify2fa-code` | Verify2fa view |
| `verify2fa()` | WEB `ANY` `/verify2fa` | Verify2fa |
| `forgot_password()` | WEB `GET` `/forget-password` | Forgot password |
| `email_forgot_password()` | WEB `POST` `/email-forget-password` | Email forgot password |
| `reset_password()` | WEB `GET` `/resetpassword` | Reset password |
| `reset_password_now()` | WEB `POST` `/resetpasswordnow` | Reset password now |

---

### `ProfileController`

**File:** `app/Http/Controllers/Profile/ProfileController.php`  
**Extends:** `Controller`

Returns the authenticated customer's wallet/account balance.

| Public method | Routes | Summary |
|---|---|---|
| `balance()` | API `POST` `/api/balance` | Balance |

---

## Features, Settings, Notifications, Logs & Analytics

### `FeatureController`

**File:** `app/Http/Controllers/Feature/FeatureController.php`  
**Extends:** `Controller`

Returns module features available to the user and active promotions/sliders.

**Key dependencies:** `EstateModFeature`, `Feature`, `ModFeature`, `Slider`

| Public method | Routes | Summary |
|---|---|---|
| `features()` | API `GET` `/api/features` | Features |
| `promotion()` | API `GET` `/api/promotion` | Promotion |

---

### `AppSettingController`

**File:** `app/Http/Controllers/AppSettingController.php`  
**Extends:** `Controller`

Updates application version settings used by mobile clients.

**Key dependencies:** `AppSetting`, `Logger`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `updateAppVersion()` | API `POST` `/api/app-version` | UpdateAppVersion |

---

### `NotificationController`

**File:** `app/Http/Controllers/NotificationController.php`  
**Extends:** `Controller`

Public app-version check endpoint.

**Key dependencies:** `AppSetting`, `ConfigManagementService`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `checkAppVersion()` | API `GET` `/api/check-app-version` | CheckAppVersion |

---

### `LogController`

**File:** `app/Http/Controllers/LogController.php`  
**Extends:** `Controller`

Read/query/delete application logs (for support/ops).

**Key dependencies:** `Logger as AppLogger`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `getAllLogs()` | API `GET` `/api/logs` | GetAllLogs |
| `queryLogs()` | API `GET` `/api/logs/query` | QueryLogs |
| `getStats()` | API `GET` `/api/logs/stats` | GetStats |
| `getLog()` | API `GET` `/api/logs/{id}` | GetLog |
| `deleteLog()` | API `DELETE` `/api/logs/{id}` | DeleteLog |
| `clearLogs()` | API `DELETE` `/api/logs/clear` | ClearLogs |

---

### `AnalyticController`

**File:** `app/Http/Controllers/AnalyticController.php`  
**Extends:** `Controller`

Aggregated analytics for transactions, token purchases, utilities and access tokens.

**Key dependencies:** `ServiceTypeConstants`, `TransactionConstants`, `Token`, `Transaction`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `getAnalyticsPage()` | API `GET` `/api/get-analysis` | GetAnalyticsPage |
| `getAnalyticsSummary()` | API `GET` `/api/get-analysis-summary` | GetAnalyticsSummary |
| `filterTransactionChartData()` | API `GET` `/api/get-trx-chart` | FilterTransactionChartData |
| `filterUtilityMetrics()` | API `GET` `/api/get-utility-metrics` | FilterUtilityMetrics |
| `filterAccessTokens()` | API `GET` `/api/get-token-report` | FilterAccessTokens |

---

### `AuditlogController`

**File:** `app/Http/Controllers/AuditlogController.php`  
**Extends:** `Controller`

Renders audit reports for tariffs, utility payments and general changes.

**Key dependencies:** `Auditlog`, `Estate`, `Transaction`, `Audit`

| Public method | Routes | Summary |
|---|---|---|
| `tariff_audit()` | WEB `GET` `/admin/tariff_audit` | Tariff audit |
| `utility_payment_audit()` | WEB `GET` `/admin/utility_pay_audit` | Utility payment audit |
| `general_audit()` | WEB `GET` `/admin/general_audit` | General audit |

---

## Metering & Tariffs

### `MeterController`

**File:** `app/Http/Controllers/Meter/MeterController.php`  
**Extends:** `Controller`

Meter lifecycle and vending: validate/search meters, calculate fees, buy/reprint tokens, request meters, admin meter CRUD, reports.

**Key dependencies:** `Auditlog`, `CreditToken`, `Estate`, `KctMeterToken`, `Logger`, `Meter`, `MeterRequest`, `MeterToken`, `Tariff`, `TarrifState`, `Transaction`, `Transformer`, `User`, `UtilitiesPayment`, `Utility`, `EmergencyTokenService`, `StandardResponse`, `TokenGenerationService`

| Public method | Routes | Summary |
|---|---|---|
| `get_estate_tariff()` | WEB `GET` `/admin/get-estate-tariffs`<br>API `GET` `/api/get-estate-tariff` | Return tariffs for an estate. |
| `searchMeters()` | WEB `GET` `/search-meters` | SearchMeters |
| `searchMeter()` | WEB `GET` `/search-meter` | SearchMeter |
| `validate_mobile_meter()` | API `POST` `/api/validate` | Validate mobile meter |
| `validate_meter()` | — | Validate meter |
| `calculate_token_fees()` | — | Calculate token fees |
| `calculate_token_fees_by_amount()` | API `POST` `/api/calculate-token-fees-amount` | Calculate token fees by amount |
| `buy_meter_token()` | API `POST` `/api/buy-meter` | Buy meter token |
| `getEmergencyToken()` | WEB `POST` `/admin/emergency-meter-token` | GetEmergencyToken |
| `emergency_token_index()` | WEB `GET` `/admin/emergency-token` | Emergency token index |
| `retry_meter_token()` | — | Retry meter token |
| `pay_for_others_meter_token()` | API `POST` `/api/buy-meter-others` | Pay for others meter token |
| `reprint_meter_token()` | API `POST` `/api/reprint-token` | Reprint meter token |
| `get_token()` | API `POST` `/api/get-token` | Get token |
| `filter_by_estate()` | WEB `GET|POST` `/admin/filter-meter` | Filter by estate |
| `list_meter()` | WEB `GET` `/admin/meter-list` | List meter |
| `new_meter()` | WEB `GET` `/admin/new-meter` | New meter |
| `add_new_meter()` | WEB `POST` `/admin/add-new-meter` | Add new meter |
| `view_meter()` | WEB `GET` `/admin/view-meter` | View meter |
| `fetchMeterTariffs()` | WEB `GET` `/admin/fetch-meter-tariffs` | FetchMeterTariffs |
| `delete_meter()` | WEB `GET` `/admin/edit-delete`<br>WEB `GET` `/admin/meter-delete` | Delete meter |
| `update_meter_info()` | WEB `POST` `/admin/update-meter-info` | Update meter info |
| `migrate_meter_estate()` | WEB `POST` `/admin/migrate-meter-estate` | Migrate meter estate |
| `update_meter()` | WEB `POST` `/admin/update-meter` | Update meter |
| `meter_activate()` | WEB `GET` `/admin/meter-activate` | Meter activate |
| `meter_block()` | WEB `GET` `/admin/meter-block` | Meter block |
| `meter_unblock()` | WEB `GET` `/admin/meter-unblock` | Meter unblock |
| `vending_properties()` | API `GET` `/api/vending-properties` | Vending properties |
| `generate_kct_token()` | — | Generate kct token |
| `generate_meter_token()` | WEB `POST` `/admin/generate-token` | Generate meter token |
| `detach_meter()` | WEB `GET` `/admin/detach-meter` | Detach meter |
| `fetchTariff()` | WEB `GET` `/fetch-tariff` | FetchTariff |
| `request_meter()` | API `POST` `/api/request-meter` | Request meter |
| `meter_report()` | WEB `GET` `/admin/report-meters` | Meter report |
| `meter_transaction_report()` | WEB `GET` `/admin/meter-transaction-report` | Meter transaction report |
| `search_meter_transactions_report()` | WEB `GET` `/admin/search-meter-trx` | Search meter transactions report |
| `search_meter_transactions()` | WEB `POST` `/admin/search-meter-transactions` | Search meter transactions |
| `non_vended_customers_report()` | WEB `GET` `/admin/non-vended-customers-report` | Non vended customers report |
| `search_non_vended_customers_report()` | WEB `GET` `/admin/search-non-vended-customers-report` | Search non vended customers report |
| `search_non_vended_customers()` | WEB `POST` `/admin/search-non-vended-customers` | Search non vended customers |

---

### `EmergencyTokenController`

**File:** `app/Http/Controllers/EmergencyTokenController.php`  
**Extends:** `Controller`

Checks eligibility and generates emergency tokens within estate limits.

**Key dependencies:** `Logger`, `Meter`, `Tariff`, `EmergencyTokenService`, `StandardResponse`, `UtilityManagementService`

| Public method | Routes | Summary |
|---|---|---|
| `checkEligibility()` | API `GET` `/api/emergency-token-eligibility` | CheckEligibility |
| `generateEmergencyToken()` | API `POST` `/api/generate-emergency-token` | GenerateEmergencyToken |

---

### `MeterImportController`

**File:** `app/Http/Controllers/Admin/MeterImportController.php`  
**Extends:** `Controller`

Bulk meter import preview/save and existing-meter lookup.

**Key dependencies:** `Estate`, `Meter`

| Public method | Routes | Summary |
|---|---|---|
| `import()` | WEB `POST` `/admin/import-meters` | Import |
| `bulk_upload_preview()` | WEB `GET` `/admin/bulk-upload-preview` | Bulk upload preview |
| `get_existing_meters()` | API `GET` `/api/get-existing-meters` | Get existing meters |
| `bulk_save_meters()` | WEB `POST` `/admin/bulk-save-meters` | Bulk save meters |

---

### `TariffController`

**File:** `app/Http/Controllers/Admin/TariffController.php`  
**Extends:** `Controller`

Tariff and tariff-state CRUD, grid/generator linkage, activation and index updates.

**Key dependencies:** `Auditlog`, `Estate`, `Logger`, `Meter`, `MeterToken`, `Tariff`, `TarrifState`, `Token`, `Transaction`, `User`

| Public method | Routes | Summary |
|---|---|---|
| `tariff_list()` | WEB `GET` `/admin/tariff-list` | Tariff list |
| `new_tariff()` | WEB `GET` `/admin/new-tariff` | New tariff |
| `add_new_Tariff()` | WEB `ANY` `/admin/add-new-Tariff` | Add new Tariff |
| `delete_tariff()` | WEB `GET` `/admin/delete-tariff`<br>WEB `GET` `/admin/tariff-delete` | Delete tariff |
| `view_tariff()` | WEB `GET` `/admin/view-tariff` | View tariff |
| `add_state_tariff()` | WEB `POST` `/admin/add-new-tariffstate` | Add state tariff |
| `update_the_tariff()` | WEB `POST` `/admin/update-the-tariff` | Update the tariff |
| `update_nepa()` | WEB `POST` `/admin/update-nepa` | Update nepa |
| `update_gen()` | WEB `POST` `/admin/update-gen` | Update gen |
| `detach_gen_tariff()` | WEB `GET` `/admin/detach-gen-tariff` | Detach gen tariff |
| `detach_nepa_tariff()` | WEB `GET` `/admin/detach-nepa-tariff` | Detach nepa tariff |
| `update_tariffstate()` | WEB `POST` `/admin/update-tariffstate` | Update tariffstate |
| `update_tariff_index()` | WEB `POST` `/admin/update-tariff-index` | Update tariff index |
| `tariff_deactivate()` | WEB `GET` `/admin/tariff-deactivate` | Tariff deactivate |
| `tariff_activate()` | WEB `GET` `/admin/tariff-activate` | Tariff activate |

---

## Tokens & Access Tokens

### `TokenController`

**File:** `app/Http/Controllers/Admin/TokenController.php`  
**Extends:** `Controller`

Web token workflows: credit/compensation/tamper/KCT/clear-credit/postpaid tokens, gateway verification, retries and accumulation payments.

**Key dependencies:** `Auditlog`, `ClearcreditToken`, `CompensationToken`, `CreditToken`, `Estate`, `KctToken`, `Meter`, `MeterToken`, `Setting`, `TamperToken`, `Tariff`, `TarrifState`, `TokenLedger`, `Transaction`, `User`, `UtilitiesPayment`, `PostpaidAccumulationPayment`, `LedgerService`, `PaystackPaymentService`, `RemitaPaymentService`, `StandardResponse`, `VatCalculator`, `Logger`

| Public method | Routes | Summary |
|---|---|---|
| `credit_token_index()` | WEB `GET` `/admin/credit-token` | Credit token index |
| `search_credit_token()` | WEB `GET` `/admin/search-credit-token` | Search credit token |
| `retry_token_transactions_index()` | WEB `GET` `/admin/retry-token-transactions` | Retry token transactions index |
| `retry_credit_token_web()` | WEB `ANY` `/admin/retry-generate-token-web` | Retry credit token web |
| `clear_credit_token_index()` | WEB `GET` `/admin/clear-credit-token` | Clear credit token index |
| `compensation_index()` | WEB `GET` `/admin/compensation-token` | Compensation index |
| `tamper_index()` | WEB `GET` `/admin/tamper-token` | Tamper index |
| `kct_token_index()` | WEB `GET` `/admin/kct-token` | Kct token index |
| `check_meter_dual_tariff()` | WEB `GET` `/admin/check-meter-dual-tariff` | Check meter dual tariff |
| `validate_compensation_meter()` | WEB `GET|POST` `/admin/validate-compensation-meter` | Validate compensation meter |
| `validate_clear_credit_meter()` | WEB `GET|POST` `/admin/validate-clear-credit-meter` | Validate clear credit meter |
| `validate_meter()` | WEB `GET|POST` `/admin/validate-meter` | Validate meter |
| `validate_kct_meter()` | WEB `GET|POST` `/admin/validate-kct-meter` | Validate kct meter |
| `validate_tamper_meter()` | WEB `GET|POST` `/admin/validate-tamper-meter` | Validate tamper meter |
| `generate_credit_meter_token()` | WEB `POST` `/admin/generate-credit-meter-token` | Generate credit meter token |
| `generate_tamper_meter_token()` | WEB `POST` `/admin/generate-tamper-meter-token` | Generate tamper meter token |
| `generate_kctclear_token()` | WEB `POST` `/admin/generate-kctclear-token` | Generate kctclear token |
| `generate_clear_credit_meter_token()` | WEB `POST` `/admin/generate-clear-credit-meter-token` | Generate clear credit meter token |
| `generate_compensation_meter_token()` | WEB `POST` `/admin/generate-compensation-meter-token` | Generate compensation meter token |
| `paystack_verify_web()` | WEB `ANY` `/admin/paystack-check-web` | Paystack verify web |
| `retry_generate_credit_token()` | WEB `ANY` `/admin/retry-generate-credit-token`<br>WEB `GET` `/admin/retry-generate-token` | Retry generate credit token |
| `retry_generate_tamper_token()` | WEB `ANY` `/admin/retry-generate-tamper-token` | Retry generate tamper token |
| `retry_generate_kct_token()` | WEB `ANY` `/admin/retry-generate-kct-token` | Retry generate kct token |
| `retry_generate_clear_credit_token()` | WEB `ANY` `/admin/retry-generate-clear-credit-token` | Retry generate clear credit token |
| `paystack_verify_kct()` | WEB `ANY` `/admin/paystack-check-kct` | Paystack verify kct |
| `paystack_verify_web_tamper()` | WEB `ANY` `/admin/paystack-check-web-tamper` | Paystack verify web tamper |
| `paystack_clear_credit()` | WEB `ANY` `/admin/paystack-clear-credit` | Paystack clear credit |
| `remita_pay()` | WEB `GET` `/admin/pay-remita` | Remita pay |
| `remita_payment_result()` | WEB `ANY` `/admin/remita-payment-result` | Remita payment result |
| `remita_verify_web()` | WEB `ANY` `/admin/remita-check-web` | Remita verify web |
| `remita_verify_web_tamper()` | WEB `ANY` `/admin/remita-check-web-tamper` | Remita verify web tamper |
| `remita_verify_kct()` | WEB `ANY` `/admin/remita-check-kct` | Remita verify kct |
| `remita_clear_credit()` | WEB `ANY` `/admin/remita-clear-credit` | Remita clear credit |
| `flutter_verify_web()` | WEB `ANY` `/admin/pay-flutter-web` | Flutter verify web |
| `flutter_verify_web_tamper()` | WEB `ANY` `/admin/flutter-verify-tamper` | Flutter verify web tamper |
| `flutter_verify_clear_credit()` | WEB `ANY` `/admin/flutter-verify-clear-credit` | Flutter verify clear credit |
| `flutter_verify_kct()` | WEB `ANY` `/admin/flutter-verify-kct` | Flutter verify kct |
| `payment()` | WEB `ANY` `/payment` | Payment |
| `recepit()` | WEB `ANY` `/admin/recepit` | Recepit |
| `postpaid_token_index()` | WEB `GET` `/admin/postpaid-token` | Postpaid token index |
| `search_postpaid_token()` | WEB `GET` `/admin/search-postpaid-token` | Search postpaid token |
| `postpaid_validate_meter()` | WEB `GET|POST` `/admin/postpaid-validate-meter` | Postpaid validate meter |
| `postpaid_generate_token()` | WEB `POST` `/admin/postpaid-generate-token` | Postpaid generate token |
| `accumulation_due()` | WEB `GET` `/admin/postpaid-accumulation-due/{estate}` | Accumulation due |
| `clear_accumulation()` | WEB `POST` `/admin/postpaid-accumulation-clear` | Clear accumulation |
| `clear_accumulation_partial()` | WEB `POST` `/admin/postpaid-accumulation-clear-partial` | Clear accumulation partial |
| `init_accumulation_payment()` | WEB `POST` `/admin/postpaid-accumulation-pay` | Init accumulation payment |
| `accumulation_callback()` | WEB `GET` `/admin/postpaid-accumulation-callback` | Accumulation callback |

---

### `AccessTokenConroller`

**File:** `app/Http/Controllers/AccessToken/AccessTokenConroller.php`  
**Extends:** `Controller`

Lists and activates/deactivates access tokens generated by customers.

**Key dependencies:** `Token`

| Public method | Routes | Summary |
|---|---|---|
| `index()` | WEB `GET` `/admin/access-token` | List records (module index/view). |
| `delete_token()` | WEB `GET` `/admin/token-delete` | Delete token |
| `activate_token()` | WEB `GET` `/admin/token-activate` | Activate token |
| `deactivate_token()` | WEB `GET` `/admin/token-deactivate` | Deactivate token |

---

### `TokenLedgerController`

**File:** `app/Http/Controllers/TokenLedgerController.php`  
**Extends:** `Controller`

Postpaid token ledger report over `TokenLedger`, scoped to all estates for superadmins (role `0`) and to the signed-in estate for estate admins (role `3`).

| Public method | Routes | Summary |
|---|---|---|
| `index()` | WEB `GET` `/admin/report-postpaid-tokens` | Postpaid token report |
| `search()` | WEB `GET` `/admin/search-postpaid-token-report` | Filter postpaid token report |
| `export()` | WEB `GET` `/admin/export-postpaid-tokens` | Export filtered postpaid token ledger to Excel |

---

## Transactions, Payments, Bills & POS

### `TransactionController`

**File:** `app/Http/Controllers/Transaction/TransactionController.php`  
**Extends:** `Controller`

All payment flows: wallet funding, energy/bill payment, arrears, transaction history/search, reports and gateway webhooks.

**Key dependencies:** `Feature`, `ServiceTypeConstants`, `CreditToken`, `Estate`, `Logger`, `Meter`, `MeterToken`, `Setting`, `Transaction`, `User`, `UtilitiesPayment`, `VirtualAccountTransaction`, `FlutterwavePaymentService`, `PaystackPaymentService`, `RemitaPaymentService`, `RequestActionHandler`, `StandardResponse`, `UtilityManagementService`

| Public method | Routes | Summary |
|---|---|---|
| `arrears()` | API `GET` `/api/arrears` | Arrears |
| `utilitiesBreakdown()` | API `POST` `/api/arrears/breakdown` | UtilitiesBreakdown |
| `pay_arrears()` | API `POST` `/api/pay_arrears` | Pay arrears |
| `flutter_payment()` | WEB `ANY` `/pay-flutter` | Flutter payment |
| `make_payment()` | API `POST` `/api/pay` | Make payment |
| `retry_credit_token()` | API `POST` `/api/retry-credit-token` | Retry credit token |
| `all_transactions()` | API `GET` `/api/get-transactions` | All transactions |
| `all_transactions_v2()` | — | All transactions v2 |
| `electricityTokens()` | API `GET` `/api/electricity-tokens` | ElectricityTokens |
| `failed_credit_token_transactions()` | API `GET` `/api/failed-credit-token-transactions` | Failed credit token transactions |
| `get_trx()` | API `GET` `/api/get-trx` | Get trx |
| `estate_transactions()` | — | Estate transactions |
| `enkpay_payment_verify()` | WEB `GET` `/enkpay-payment` | Enkpay payment verify |
| `enkpay_payment()` | WEB `GET|POST` `/admin/enkpay-payment`<br>WEB `ANY` `/admin/enkpay-payment` | Enkpay payment |
| `enkpay_payment_report()` | — | Enkpay payment report |
| `search_enkpay_trx()` | WEB `POST` `/admin/enkpay-payment-trx` | Search enkpay trx |
| `flutter_verify()` | — | Flutter verify |
| `paystack_verify()` | WEB `ANY` `/payment-check`<br>WEB `ANY` `/paystack-check` | Paystack verify |
| `transaction_reports()` | WEB `GET` `/admin/report-transaction` | Transaction reports |
| `search_transactions()` | WEB `GET` `/admin/search-transactions` | Search transactions |
| `search_trx()` | WEB `POST` `/admin/search-trx` | Search trx |
| `get_account_details()` | API `GET` `/api/get-account` | Get account details |
| `check_admin_fee()` | API `ANY` `/api/admin-fee-check` | Check admin fee |
| `enkpay_webhook()` | API `ANY` `/api/e-fund`<br>API `POST` `/api/enkpay_webhook` | Enkpay webhook |
| `utility_payment()` | WEB `GET` `/admin/utility-payment` | Utility payment |
| `uncomplete_payment()` | WEB `GET` `/admin/uncomplete-payment` | Uncomplete payment |
| `complete_payment()` | WEB `GET` `/admin/complete-payment` | Complete payment |
| `search_utility_trx()` | WEB `POST` `/admin/search-utility-trx` | Search utility trx |
| `fund_wallet()` | WEB `ANY` `/fund_wallet` | Fund wallet |
| `retry()` | — | Retry |
| `paystackWebhook()` | API `POST` `/api/paystack-webhook` | PaystackWebhook |
| `triggerPaystackWebhook()` | — | TriggerPaystackWebhook |

---

### `BillsController`

**File:** `app/Http/Controllers/Bills/BillsController.php`  
**Extends:** `Controller`

Airtime, data and cable bill purchase/validation via VTU providers.

**Key dependencies:** `ServiceTypeConstants`, `TransactionConstants`, `Logger`, `Transaction`, `User`, `PaybetaService`, `StandardResponse`, `VTUService`

| Public method | Routes | Summary |
|---|---|---|
| `__construct()` | — | /construct |
| `buy_airtime()` | API `POST` `/api/buy-airtime` | Buy airtime |
| `get_data()` | API `GET` `/api/get-data` | Get data |
| `get_cable_plan()` | API `GET` `/api/cable-plan` | Get cable plan |
| `validate_cable()` | API `POST` `/api/validate-cable` | Validate cable |
| `buy_cable()` | API `POST` `/api/buy-cable` | Buy cable |
| `buy_data()` | API `POST` `/api/buy-data` | Buy data |

---

### `PosController`

**File:** `app/Http/Controllers/PosController.php`  
**Extends:** `Controller`

POS merchant/terminal flows: meter validation, token purchase, retry, end-of-day transaction export.

**Key dependencies:** `CreditToken`, `Estate`, `Merchant`, `Meter`, `MeterToken`, `PosLog`, `SpreadPayment`, `Tariff`, `TarrifState`, `Transaction`, `User`, `Logger`

| Public method | Routes | Summary |
|---|---|---|
| `index()` | WEB `GET` `/admin/pos-index` | List records (module index/view). |
| `new_merchant()` | WEB `GET` `/admin/new-merchant` | New merchant |
| `add_merchant()` | WEB `POST` `/admin/add-merchant` | Add merchant |
| `delete_merchant()` | WEB `GET` `/admin/delete-merchant` | Delete merchant |
| `validate_meter()` | API `ANY` `/api/pos/validate` | Validate meter |
| `buy_meter_token()` | API `ANY` `/api/pos/buy-token` | Buy meter token |
| `retry_meter_token()` | API `ANY` `/api/pos/retry-meter-token` | Retry meter token |
| `get_all_transaction()` | API `ANY` `/api/pos/eod` | Get all transaction |

---

## Estates & Estate Services

### `Estate/EstateController`

**File:** `app/Http/Controllers/Estate/EstateController.php`  
**Extends:** `Controller`

App-facing estate data and access-token lifecycle (generate/approve/disapprove/delete/set default).

**Key dependencies:** `Estate`, `Meter`, `Token`, `User`, `Audit`

| Public method | Routes | Summary |
|---|---|---|
| `get_estate()` | API `GET` `/api/get-all-estate`<br>API `GET` `/api/get-estate` | Return estate(s) for the user. |
| `estate_token()` | API `POST` `/api/generate-token` | Estate token |
| `approve_token()` | API `POST` `/api/approve-token` | Approve token |
| `token_list()` | API `GET` `/api/token-list` | Token list |
| `disapprove_token()` | API `POST` `/api/disapprove-token` | Disapprove token |
| `delete_token()` | API `POST` `/api/delete-token` | Delete token |
| `set_default_estate()` | API `POST` `/api/set-default` | Set default estate |
| `estate_deactivate()` | — | Estate deactivate |
| `estate_activate()` | — | Estate activate |

---

### `EstateServiceController`

**File:** `app/Http/Controllers/Estate/EstateServiceController.php`  
**Extends:** `Controller`

Estate service catalogue management and estate billing settings (VAT, minimum purchase, fees, payment gateways).

**Key dependencies:** `Comment`, `Estate`, `EstateService`, `Meter`, `MeterToken`, `Service`, `Tariff`, `TarrifState`, `Token`, `Transaction`, `User`, `Audit`

| Public method | Routes | Summary |
|---|---|---|
| `index()` | WEB `GET` `/admin/estate-service` | List records (module index/view). |
| `add_new_service()` | WEB `POST` `/admin/add-new-service-list` | Add new service |
| `view_service()` | WEB `GET` `/admin/view-service` | View service |
| `service_update()` | WEB `POST` `/admin/service-update` | Service update |
| `delete_comment()` | WEB `GET` `/admin/delete-comment` | Delete comment |
| `delete_service()` | WEB `GET` `/admin/service-delete` | Delete service |
| `deactivate_service()` | WEB `GET` `/admin/service-deactivate` | Deactivate service |
| `activate_service()` | WEB `GET` `/admin/service-activate` | Activate service |
| `estate_update_vat()` | WEB `POST` `/admin/estate-update-vat` | Estate update vat |
| `estate_update_minpur()` | WEB `POST` `/admin/estate-update-minpur` | Estate update minpur |
| `estate_update_fee_accumulation()` | WEB `POST` `/admin/estate-update-fee-accumulation` | Estate update fee accumulation |
| `estate_update_transaction_fee()` | WEB `POST` `/admin/estate-update-transaction-fee` | Estate update transaction fee |
| `estate_update_payment_gateways()` | WEB `POST` `/admin/estate-update-payment-gateways` | Estate update payment gateways |
| `create_service()` | WEB `GET` `/admin/new-service` | Create service |

---

### `Estate/CustomerImportController`

**File:** `app/Http/Controllers/Estate/CustomerImportController.php`  
**Extends:** `Controller`

Estate-admin customer bulk import (preview, existing/available/assigned meters, save).

**Key dependencies:** `Estate`, `Meter`, `User`

| Public method | Routes | Summary |
|---|---|---|
| `bulk_upload_preview()` | WEB `GET` `/admin/customer-bulk-upload` | Bulk upload preview |
| `get_existing_customers()` | WEB `GET` `/admin/estate/get-existing-customers` | Get existing customers |
| `get_available_meters()` | WEB `GET` `/admin/estate/get-available-meters` | Get available meters |
| `get_assigned_meters()` | WEB `GET` `/admin/estate/get-assigned-meters` | Get assigned meters |
| `bulk_save_customers()` | WEB `POST` `/admin/estate/bulk-save-customers` | Bulk save customers |

---

## Admin Management

### `DashboardContoller`

**File:** `app/Http/Controllers/Admin/DashboardContoller.php`  
**Extends:** `Controller`

Admin dashboard and management actions.

**Key dependencies:** `UserUtilityStatus`, `Auditlog`, `Estate`, `Feature`, `KctMeterToken`, `Logger`, `Meter`, `MeterToken`, `ModFeature`, `Organization`, `Setting`, `SpreadPayment`, `Tariff`, `TarrifState`, `Token`, `Transaction`, `User`, `UserUtility`, `UtilitiesPayment`, `Utility`, `UtilityPaymentRecord`

| Public method | Routes | Summary |
|---|---|---|
| `pay_utility()` | WEB `GET` `/admin/pay-utility` | Pay utility |
| `unpay_utility()` | WEB `GET` `/admin/unpay-utility` | Unpay utility |
| `customer_debt_payment()` | WEB `POST` `/admin/customer-debt-payment` | Customer debt payment |
| `index()` | WEB `GET` `/admin/admin-dashboard` | List records (module index/view). |
| `list_users()` | WEB `GET` `/admin/users-list` | List users |
| `list_customers()` | WEB `GET` `/admin/customers` | List customers |
| `new_user()` | WEB `GET` `/admin/new-user` | New user |
| `new_customer()` | WEB `GET` `/admin/new-customer` | New customer |
| `get_unassigned_meters()` | WEB `GET` `/admin/get-unassigned-meters` | Get unassigned meters |
| `add_new_customer()` | WEB `POST` `/admin/add-new-customer` | Add new customer |
| `add_new_user()` | WEB `POST` `/admin/add-new-user` | Add new user |
| `delete_user()` | WEB `GET` `/admin/user-delete` | Delete user |
| `settings()` | WEB `GET` `/admin/settings` | Settings |
| `clearUtilityPaymentByEstate()` | WEB `POST` `/admin/clear-utility-payment-by-estate` | ClearUtilityPaymentByEstate |
| `clearSingleUtilityPayment()` | WEB `POST` `/admin/clear-single-utility-payment` | ClearSingleUtilityPayment |
| `editUtilityPayment()` | WEB `POST` `/admin/edit-utility-payment` | EditUtilityPayment |
| `update_utility()` | WEB `GET` `/admin/update-utility` | Update utility |
| `delete_utility()` | WEB `GET` `/admin/delete-utility` | Delete utility |
| `detach_customer_utility()` | WEB `GET` `/admin/delete-customer-utility` | Detach customer utility |
| `update_pay()` | WEB `POST` `/admin/payment-keys` | Update pay |
| `admin_fee_update()` | WEB `POST` `/admin/admin-fee-update` | Admin fee update |
| `support_set()` | WEB `POST` `/admin/support-set` | Support set |
| `update_config_values()` | WEB `POST` `/admin/config-values-update` | Update config values |
| `update_feat()` | WEB `POST` `/admin/features` | Update feat |
| `organization_index()` | WEB `GET` `/admin/organization` | Organization index |
| `organization_new()` | WEB `GET` `/admin/new-organization` | Organization new |
| `organization_store()` | WEB `POST` `/admin/organization-store` | Organization store |
| `organization_view()` | WEB `GET` `/admin/view-organization` | Organization view |
| `organization_update()` | WEB `POST` `/admin/organization-update` | Organization update |
| `organization_delete()` | WEB `GET` `/admin/organization-delete` | Organization delete |
| `set_percentage()` | WEB `POST` `/admin/set-percentage` | Set percentage |
| `view_user()` | WEB `GET` `/admin/view-user` | View user |
| `send_token_email()` | WEB `GET` `/admin/send-token-email` | Send token email |
| `update_user()` | WEB `POST` `/admin/update-user` | Update user |
| `update_user_email()` | WEB `POST` `/admin/update_user_email` | Update user email |
| `user_deactivate()` | WEB `GET` `/admin/user-deactivate` | User deactivate |
| `user_activate()` | WEB `GET` `/admin/user-activate` | User activate |
| `onboarding_estate()` | WEB `GET` `/onboarding` | Onboarding estate |
| `register_now()` | WEB `POST` `/estate-onboarding` | Register now |
| `onboarding_email()` | WEB `GET` `/admin/onboarding-email` | Onboarding email |
| `update_password_now()` | WEB `POST` `/admin/update-passsword-now` | Update password now |
| `resolve_account()` | WEB `ANY` `/resolve-account` | Resolve account |
| `setup_paystack()` | WEB `POST` `/admin/setup_paystack` | Setup paystack |
| `filter_customers()` | WEB `GET` `/admin/filter-customer` | Filter customers |
| `searchUnassignedMeters()` | WEB `GET` `/admin/search-unassigned-meters` | SearchUnassignedMeters |

---

### `Admin/EstateController`

**File:** `app/Http/Controllers/Admin/EstateController.php`  
**Extends:** `Controller`

Admin estate CRUD, feature subscriptions, tariffs, utilities and activation/deactivation.

**Key dependencies:** `Estate`, `EstateModFeature`, `Logger`, `Marketer`, `Meter`, `ModFeature`, `Setting`, `Tariff`, `User`, `Utility`, `Audit`

| Public method | Routes | Summary |
|---|---|---|
| `estate_index()` | WEB `GET` `/admin/estate` | Estate index |
| `estate_new()` | WEB `GET` `/admin/new-estate` | Estate new |
| `estate_store()` | WEB `POST` `/admin/estate-store` | Estate store |
| `estate_view()` | WEB `GET` `/admin/view-estate` | Estate view |
| `estate_update()` | WEB `POST` `/admin/estate-update-info` | Estate update |
| `estate_delete()` | WEB `GET` `/admin/estate-delete` | Estate delete |
| `estate_update_tariff()` | WEB `POST` `/admin/estate-update-tariff` | Estate update tariff |
| `estate_update_utilities()` | WEB `POST` `/admin/estate-update-utilities` | Estate update utilities |
| `update_duration()` | WEB `POST` `/admin/update-duration` | Update duration |
| `estate_deactivate()` | WEB `GET` `/admin/estate-deactivate` | Estate deactivate |
| `estate_activate()` | WEB `GET` `/admin/estate-activate` | Estate activate |
| `estate_feature_update()` | WEB `POST` `/admin/estate-feature-update` | Estate feature update |
| `feature_update()` | WEB `POST` `/admin/feature-update` | Feature update |
| `customer_store_utility()` | WEB `POST` `/admin/customer-store-utility` | Customer store utility |

---

### `AssetController`

**File:** `app/Http/Controllers/Admin/AssetController.php`  
**Extends:** `Controller`

Asset CRUD (organization/estate assets).

**Key dependencies:** `Asset`, `Estate`, `Organization`

| Public method | Routes | Summary |
|---|---|---|
| `asset_index()` | WEB `GET` `/admin/asset` | Asset index |
| `asset_new()` | WEB `GET` `/admin/new-asset` | Asset new |
| `asset_store()` | WEB `POST` `/admin/asset-store` | Asset store |
| `asset_view()` | WEB `GET` `/admin/view-asset` | Asset view |
| `asset_update()` | WEB `POST` `/admin/asset-update` | Asset update |
| `asset_delete()` | WEB `GET` `/admin/asset-delete` | Asset delete |

---

### `BeneficiaryController`

**File:** `app/Http/Controllers/Admin/BeneficiaryController.php`  
**Extends:** `Controller`

Beneficiary bank-account CRUD and activation.

**Key dependencies:** `Bank`, `Beneficiary`, `Estate`

| Public method | Routes | Summary |
|---|---|---|
| `beneficiary_index()` | WEB `GET` `/admin/beneficiary` | Beneficiary index |
| `beneficiary_new()` | WEB `GET` `/admin/new-beneficiary` | Beneficiary new |
| `beneficiary_store()` | WEB `POST` `/admin/beneficiary-store` | Beneficiary store |
| `beneficiary_view()` | WEB `GET` `/admin/view-beneficiary` | Beneficiary view |
| `beneficiary_update()` | WEB `POST` `/admin/beneficiary-update` | Beneficiary update |
| `beneficiary_delete()` | WEB `GET` `/admin/beneficiary-delete` | Beneficiary delete |
| `beneficiary_activate()` | WEB `GET` `/admin/beneficiary-activate` | Beneficiary activate |
| `beneficiary_deactivate()` | WEB `GET` `/admin/beneficiary-deactivate` | Beneficiary deactivate |

---

### `MarketerController`

**File:** `app/Http/Controllers/Admin/MarketerController.php`  
**Extends:** `Controller`

Marketer CRUD and estate attach/detach.

**Key dependencies:** `Estate`, `Marketer`

| Public method | Routes | Summary |
|---|---|---|
| `index()` | WEB `GET` `/admin/marketer` | List records (module index/view). |
| `create()` | WEB `GET` `/admin/new-marketer` | Show create form. |
| `store()` | WEB `POST` `/admin/marketer-store` | Create record. |
| `fetch()` | WEB `GET` `/admin/view-marketer` | Fetch |
| `update()` | WEB `POST` `/admin/marketer-update` | Update record. |
| `delete()` | WEB `GET` `/admin/marketer-delete` | Delete |
| `attachToEstate()` | WEB `POST` `/admin/marketer-attach-estate` | AttachToEstate |
| `detachFromEstate()` | WEB `POST` `/admin/marketer-detach-estate` | DetachFromEstate |

---

### `Admin/CustomerImportController`

**File:** `app/Http/Controllers/Admin/CustomerImportController.php`  
**Extends:** `Controller`

Customer import entry point for admins.

| Public method | Routes | Summary |
|---|---|---|
| `import()` | WEB `POST` `/admin/import-users` | Import |

---

### `ExportControler`

**File:** `app/Http/Controllers/Admin/ExportControler.php`  
**Extends:** `Controller`

Excel exports for meter transactions, non-vended customers, transactions and meters.

| Public method | Routes | Summary |
|---|---|---|
| `exportmetertransactions()` | WEB `GET` `/admin/export-metertransactions` | Exportmetertransactions |
| `exportnonvendedcustomers()` | WEB `GET` `/admin/export-non-vended-customers` | Exportnonvendedcustomers |
| `exporttransactions()` | WEB `GET` `/admin/export-transactions` | Exporttransactions |
| `exportmeters()` | WEB `GET` `/admin/export-meters` | Exportmeters |

---

## Services & Issues

### `ServiceController`

**File:** `app/Http/Controllers/Service/ServiceController.php`  
**Extends:** `Controller`

Artisan/service discovery, ratings/comments and estate service lookup for app users.

**Key dependencies:** `Job`, `Estate`, `Rating`, `Comment`, `Service`, `Logger`, `EstateService`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `get_artisan_by_id()` | API `GET` `/api/get-artisan-by-id` | Get artisan by id |
| `service_properties()` | API `GET` `/api/service-properties` | Service properties |
| `fetch_services()` | API `GET` `/api/fetch-services` | Fetch services |
| `get_artisans_by_service()` | API `GET` `/api/get-artisans-by-service` | Get artisans by service |
| `get_comment()` | API `POST` `/api/get-comment` | Get comment |
| `save_comment()` | API `POST` `/api/save-comment` | Save comment |

---

### `IssueApiController`

**File:** `app/Http/Controllers/Estate/IssueApiController.php`  
**Extends:** `Controller`

Mobile app issue tracking: categories, create/list/show/close issues, threaded messages, public tracking.

**Key dependencies:** `Estate`, `IssueMessage`, `Logger`, `LoggedIssue`, `Meter`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `categories()` | API `GET` `/api/issue-categories`<br>API `GET` `/api/issues/categories` | Categories |
| `store()` | API `POST` `/api/issues`<br>API `POST` `/api/log-issue` | Create record. |
| `myIssues()` | API `GET` `/api/issues`<br>API `GET` `/api/my-issues` | MyIssues |
| `show()` | API `GET` `/api/issue-details`<br>API `GET` `/api/issues/{id}` | Show record detail. |
| `close()` | API `POST` `/api/close-issue`<br>API `POST` `/api/issues/{id}/close` | Close |
| `storeMessage()` | API `POST` `/api/issues/{id}/messages` | StoreMessage |
| `track()` | API `GET|POST` `/api/track-issue` | Track |

---

### `LoggedIssueController`

**File:** `app/Http/Controllers/Estate/LoggedIssueController.php`  
**Extends:** `Controller`

Estate-admin issue queue: list, resolved, create, view, assign resolver, update status, delete.

**Key dependencies:** `Estate`, `IssueMessage`, `LoggedIssue`, `Meter`, `User`

| Public method | Routes | Summary |
|---|---|---|
| `index()` | WEB `GET` `/admin/logged-issues` | List records (module index/view). |
| `store()` | WEB `POST` `/admin/store-issue` | Create record. |
| `show()` | WEB `GET` `/admin/view-issue` | Show record detail. |
| `selectForResolution()` | WEB `POST` `/admin/select-issue-resolver` | SelectForResolution |
| `updateStatus()` | WEB `POST` `/admin/update-issue-status` | UpdateStatus |
| `resolved()` | WEB `GET` `/admin/resolved-issues` | List resolved issues. |
| `destroy()` | WEB `GET` `/admin/delete-issue` | Delete record. |

---

## Alerts

### `UserAlertController`

**File:** `app/Http/Controllers/Alert/UserAlertController.php`  
**Extends:** `Controller`

App-facing alerts: list active/displayed alerts, unacknowledged count, acknowledge.

**Key dependencies:** `AlertUserService`, `StandardResponse`

| Public method | Routes | Summary |
|---|---|---|
| `index()` | API `GET` `/api/alerts` | List records (module index/view). |
| `active()` | API `GET` `/api/alerts/active` | Active |
| `display()` | API `GET` `/api/alerts/active/display` | Display |
| `unacknowledgedCount()` | API `GET` `/api/alerts/unacknowledged/count` | UnacknowledgedCount |
| `acknowledge()` | API `POST` `/api/alerts/{alert}/acknowledge` | Acknowledge |

---

### `AlertController`

**File:** `app/Http/Controllers/Admin/AlertController.php`  
**Extends:** `Controller`

Admin alert creation, customer search, targeting, stats and detail view.

**Key dependencies:** `Alert`, `Estate`, `Group`, `Meter`, `User`, `AlertImageService`, `AlertUserService`

| Public method | Routes | Summary |
|---|---|---|
| `create()` | WEB `GET` `/admin/new-alert` | Show create form. |
| `searchCustomers()` | WEB `GET` `/admin/search-alert-customers` | SearchCustomers |
| `store()` | WEB `POST` `/admin/alert-store` | Create record. |
| `stats()` | WEB `GET` `/admin/alert-stats` | Stats |
| `index()` | WEB `GET` `/admin/alerts` | List records (module index/view). |
| `show()` | WEB `GET` `/admin/view-alert` | Show record detail. |

---

## Transformers

### `TransformerController`

**File:** `app/Http/Controllers/Transformer/TransformerController.php`  
**Extends:** `Controller`

Transformer CRUD and activation/deactivation.

**Key dependencies:** `Estate`, `Meter`, `Tariff`, `Transformer`, `User`

| Public method | Routes | Summary |
|---|---|---|
| `list_transformer()` | WEB `GET` `/admin/transformer-list` | List transformer |
| `new_transformer()` | WEB `GET` `/admin/new-transformer` | New transformer |
| `add_new_transformer()` | WEB `POST` `/admin/add-new-transformer` | Add new transformer |
| `update_transformer()` | WEB `POST` `/admin/update-transformer` | Update transformer |
| `delete_transformer()` | WEB `GET` `/admin/transformer-delete` | Delete transformer |
| `view_transformer()` | WEB `GET` `/admin/view-transformer` | View transformer |
| `transformer_deactivate()` | WEB `GET` `/admin/transformer-deactivate` | Transformer deactivate |
| `transformer_activate()` | WEB `GET` `/admin/transformer-activate` | Transformer activate |

---

## Base / Placeholder

### `Controller`

**File:** `app/Http/Controllers/Controller.php`  
**Extends:** `BaseController`

Base controller adding authorizes/validates traits only.

| Public method | Routes | Summary |
|---|---|---|

---
