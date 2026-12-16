# 02 — API Reference

**Base URL:** `/api`  
**Auth:** Laravel Passport Bearer token — `Authorization: Bearer <access_token>`  
**Content type:** `application/json`  
**Response envelope:** most endpoints return `{"status": true|false, "message"?: string, "data"?: ...}`; legacy endpoints return arbitrary JSON objects.

Authentication is enforced by `auth:api` + the custom `acess` middleware; feature-gated groups additionally pass through `feature_control`, which checks `mod_features` and `estate_mod_features` for the authenticated user's estate.

> Route resolution note: where the same method+URI is declared twice, the **last** declaration wins. `reset-password` → `RegisterController`, `validate` → `validate_mobile_meter`, and `get-estate`/`update-password` are authenticated. See [08-appendix](./08-appendix.md).

## Table of contents

- [Public and Unauthenticated](#public-and-unauthenticated)
- [POS Point of Sale](#pos-point-of-sale)
- [Authenticated Account Alerts and Issues](#authenticated-account-alerts-and-issues)
- [Authenticated Meter Feature momas_meter](#authenticated-meter-feature-momas_meter)
- [Authenticated Other Meter Feature other_meter](#authenticated-other-meter-feature-other_meter)
- [Authenticated Print Token Feature print_token](#authenticated-print-token-feature-print_token)
- [Authenticated Access Tokens Feature access_token](#authenticated-access-tokens-feature-access_token)
- [Authenticated Services Feature services](#authenticated-services-feature-services)
- [Authenticated Bill Payment Feature bill_payment](#authenticated-bill-payment-feature-bill_payment)
- [Authenticated Support Feature support](#authenticated-support-feature-support)
- [Authenticated Analysis Feature analysis](#authenticated-analysis-feature-analysis)
- [Webhooks App Version and Logs](#webhooks-app-version-and-logs)

---

## Public and Unauthenticated


| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `GET` | `/api/get-all-estate` | `Estate/EstateController@get_estate` | Public | — | List all estates (public). |
| `GET` | `/api/get-estate-tariff` | `Meter/MeterController@get_estate_tariff` | Public | `estate_id` | Return tariff rates for an estate. |
| `POST` | `/api/login` | `Auth/LoginController@login` | Public | `email` or `meterNo`, `password` | Authenticate by email or meter number and issue a Passport token. |
| `POST` | `/api/check-email` | `Auth/RegisterController@check_user` | Public | `action`, `email` or `meterNo` | Check whether a user/e-mail exists. |
| `POST` | `/api/validate-email` | `Auth/RegisterController@validate_email` | Public | `code`, `email` or `meterNo` | Validate/verify an e-mail for registration. |
| `POST` | `/api/register` | `Auth/RegisterController@register` | Public | `first_name`, `last_name`, `email`, `phone`, `password`, `meterNo`, `address`, `city`, `state` | Register a new app user. **Note:** `RegisterController@register` is commented out, so this route currently errors — see Appendix. |
| `POST` | `/api/reset-password` | `Auth/RegisterController@reset_password` | Public | `reset_token`, `password` | Reset a user password. |
| `POST` | `/api/delete-user` | `Auth/LoginController@delete_user` | Public | `email` | Soft-delete (deactivate) a user. |
| `POST` | `/api/validate` | `Meter/MeterController@validate_mobile_meter` | Public | `meterNo` | Validate a mobile/prepaid meter. |
| `POST` | `/api/validate-cable` | `Bills/BillsController@validate_cable` | Public | `decoder_no`, `decoder_type` | Validate a cable/smartcard number. |
| `GET` | `/api/get-existing-meters` | `Admin/MeterImportController@get_existing_meters` | Public | — | List meters that already exist (import helper). |
| `ANY` | `/api/e-fund` | `Transaction/TransactionController@enkpay_webhook` | Public | `account_no`, `amount`, `order_id`, `session_id` | Enkpay e-fund webhook. |
| `POST` | `/api/enkpay_webhook` | `Transaction/TransactionController@enkpay_webhook` | Public | `account_no`, `amount`, `order_id`, `session_id` | Enkpay payment webhook. |
| `GET` | `/api/support` | `Auth/LoginController@support` | Public | — | Return support contact numbers. |
| `GET, POST` | `/api/track-issue` | `Estate/IssueApiController@track` | Public | `ticket_id` | Public issue tracking lookup. |

## POS Point of Sale

**Auth:** none

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `ANY` | `/api/pos/validate` | `PosController@validate_meter` | Public | `estateId`, `meterNo` | POS meter validation. |
| `ANY` | `/api/pos/buy-token` | `PosController@buy_meter_token` | Public | `RRN`, `STAN`, `UserID`, `acquiringInstitutionIdCode`, `authCode`, `cardCardSequenceNum`, `cardExpireData`, `cardName`, `…` | POS token purchase. |
| `ANY` | `/api/pos/retry-meter-token` | `PosController@retry_meter_token` | Public | `amount`, `meterNo`, `trxref` | POS token retry. |
| `ANY` | `/api/pos/eod` | `PosController@get_all_transaction` | Public | `endofday`, `rrn`, `startofday` | POS end-of-day transactions. |

## Authenticated Account Alerts and Issues

**Auth:** Bearer token (`auth:api`, `acess`)

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `POST` | `/api/update-password` | `Auth/RegisterController@update_password` | Bearer | `current_password`, `password` | Change the authenticated user password. |
| `POST` | `/api/balance` | `Profile/ProfileController@balance` | Bearer | — | Return wallet/account balance. |
| `GET` | `/api/features` | `Feature/FeatureController@features` | Bearer | — | Features available to the user. |
| `GET` | `/api/promotion` | `Feature/FeatureController@promotion` | Bearer | — | Active promotions/sliders. |
| `GET` | `/api/getUser` | `Auth/LoginController@get_user` | Bearer | — | Return authenticated user profile, meter and token. |
| `GET` | `/api/get-account` | `Transaction/TransactionController@get_account_details` | Bearer | `account_no` | Return account details. |
| `ANY` | `/api/admin-fee-check` | `Transaction/TransactionController@check_admin_fee` | Bearer | — | Check monthly admin-fee payment status. |
| `GET` | `/api/alerts` | `Alert/UserAlertController@index` | Bearer | — | List alerts for the user. |
| `GET` | `/api/alerts/active` | `Alert/UserAlertController@active` | Bearer | — | List active alerts. |
| `GET` | `/api/alerts/active/display` | `Alert/UserAlertController@display` | Bearer | — | Alerts to display. |
| `GET` | `/api/alerts/unacknowledged/count` | `Alert/UserAlertController@unacknowledgedCount` | Bearer | — | Count unacknowledged alerts. |
| `POST` | `/api/alerts/{alert}/acknowledge` | `Alert/UserAlertController@acknowledge` | Bearer | — | Acknowledge an alert. |
| `POST` | `/api/app-version` | `AppSettingController@updateAppVersion` | Bearer | `app_appstore_url`, `app_last_update_date`, `app_latest_version`, `app_minimum_version`, `app_playstore_url`, `app_size`, `app_update_description` | Update app-version setting. |
| `POST` | `/api/pay` | `Transaction/TransactionController@make_payment` | Bearer | `amount`, `service`, `service_type`, `pay_type`, `tariff_id`, gateway metadata | Make a payment (energy/bill/wallet). |
| `GET` | `/api/get-transactions` | `Transaction/TransactionController@all_transactions` | Bearer | — | List transaction history. |
| `GET` | `/api/arrears` | `Transaction/TransactionController@arrears` | Bearer | — | Get user arrears. |
| `POST` | `/api/arrears/breakdown` | `Transaction/TransactionController@utilitiesBreakdown` | Bearer | `amount`, `estate_id`, `type` | Utility arrears breakdown. |
| `POST` | `/api/pay_arrears` | `Transaction/TransactionController@pay_arrears` | Bearer | `id`, `ref`, `service_type`, `type` | Pay arrears. |
| `GET` | `/api/get-trx` | `Transaction/TransactionController@get_trx` | Bearer | `transaction_id` | Get a single transaction. |
| `GET` | `/api/failed-credit-token-transactions` | `Transaction/TransactionController@failed_credit_token_transactions` | Bearer | — | List failed token transactions. |
| `GET` | `/api/issue-categories` | `Estate/IssueApiController@categories` | Bearer | — | Issue categories/priorities. |
| `POST` | `/api/log-issue` | `Estate/IssueApiController@store` | Bearer | `attachment_base64`, `category`, `customer_email`, `customer_name`, `customer_phone`, `description`, `estate_id`, `house_no`, `…` | Create a support issue. |
| `GET` | `/api/my-issues` | `Estate/IssueApiController@myIssues` | Bearer | `category`, `per_page`, `priority`, `search`, `status` | List my issues. |
| `GET` | `/api/issue-details` | `Estate/IssueApiController@show` | Bearer | `id`, `ticket_id` | Show issue details. |
| `POST` | `/api/close-issue` | `Estate/IssueApiController@close` | Bearer | `id`, `reason`, `ticket_id` | Close an issue. |
| `GET, POST` | `/api/issues` | `Estate/IssueApiController@myIssues<br>Estate/IssueApiController@store` | Bearer | `category`, `per_page`, `priority`, `search`, `status` | List/create issues (REST). |
| `GET` | `/api/issues/categories` | `Estate/IssueApiController@categories` | Bearer | — | Issue categories (REST). |
| `GET` | `/api/issues/{id}` | `Estate/IssueApiController@show` | Bearer | `id`, `ticket_id` | Show issue (REST). |
| `POST` | `/api/issues/{id}/close` | `Estate/IssueApiController@close` | Bearer | `id`, `reason`, `ticket_id` | Close issue (REST). |
| `POST` | `/api/issues/{id}/messages` | `Estate/IssueApiController@storeMessage` | Bearer | `message` | Post a message on an issue. |

## Authenticated Meter Feature momas_meter

**Auth:** Bearer token · **Feature gate:** `momas_meter`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `POST` | `/api/buy-meter` | `Meter/MeterController@buy_meter_token` | Bearer | `ref`, `tariff_id`, `trxref` | Buy a credit token for own meter. |
| `POST` | `/api/calculate-token-fees-amount` | `Meter/MeterController@calculate_token_fees_by_amount` | Bearer | `amount`, `meterNo`, `receiver_meterNo`, `tariff_id`, `type` | Calculate token fees/units for an amount. |
| `POST` | `/api/request-meter` | `Meter/MeterController@request_meter` | Bearer | `address`, `email`, `fullName`, `phoneNumber` | Request a new meter. |
| `POST` | `/api/retry-credit-token` | `Transaction/TransactionController@retry_credit_token` | Bearer | `trx_id` | Retry a failed credit-token generation. |
| `GET` | `/api/vending-properties` | `Meter/MeterController@vending_properties` | Bearer | — | Return vending properties/config. |
| `GET` | `/api/emergency-token-eligibility` | `EmergencyTokenController@checkEligibility` | Bearer | — | Check emergency-token eligibility. |
| `POST` | `/api/generate-emergency-token` | `EmergencyTokenController@generateEmergencyToken` | Bearer | `amount`, `tariff_id` | Generate an emergency token. |

## Authenticated Other Meter Feature other_meter

**Auth:** Bearer token · **Feature gate:** `other_meter`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `POST` | `/api/buy-meter-others` | `Meter/MeterController@pay_for_others_meter_token` | Bearer | `receiver_meterNo`, `ref`, `tariff_id`, `trxref`, `utility_amount` | Buy a token for another meter. |

## Authenticated Print Token Feature print_token

**Auth:** Bearer token · **Feature gate:** `print_token`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `POST` | `/api/reprint-token` | `Meter/MeterController@reprint_meter_token` | Bearer | — | Reprint/expose an existing token. |
| `POST` | `/api/get-token` | `Meter/MeterController@get_token` | Bearer | `token_id` | Get token details. |

## Authenticated Access Tokens Feature access_token

**Auth:** Bearer token · **Feature gate:** `access_token`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `POST` | `/api/generate-token` | `Estate/EstateController@estate_token` | Bearer | `can_send_mail`, `email`, `expires_at`, `qty` | Generate an access token. |
| `POST` | `/api/approve-token` | `Estate/EstateController@approve_token` | Bearer | `token_id` | Approve an access token. |
| `POST` | `/api/disapprove-token` | `Estate/EstateController@disapprove_token` | Bearer | `token_id` | Disapprove an access token. |
| `POST` | `/api/delete-token` | `Estate/EstateController@delete_token` | Bearer | `token_id` | Delete an access token. |
| `GET` | `/api/token-list` | `Estate/EstateController@token_list` | Bearer | — | List access tokens. |
| `GET` | `/api/electricity-tokens` | `Transaction/TransactionController@electricityTokens` | Bearer | — | List electricity tokens. |

## Authenticated Services Feature services

**Auth:** Bearer token · **Feature gate:** `services`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `GET` | `/api/service-properties` | `Service/ServiceController@service_properties` | Bearer | — | Service properties/config. |
| `GET` | `/api/get-artisan-by-id` | `Service/ServiceController@get_artisan_by_id` | Bearer | `service_id` | Get artisan/provider by id. |
| `GET` | `/api/fetch-services` | `Service/ServiceController@fetch_services` | Bearer | — | Fetch services. |
| `GET` | `/api/get-artisans-by-service` | `Service/ServiceController@get_artisans_by_service` | Bearer | `service_id` | Artisans for a service. |
| `POST` | `/api/get-comment` | `Service/ServiceController@get_comment` | Bearer | `job_id` | Get comments. |
| `POST` | `/api/save-comment` | `Service/ServiceController@save_comment` | Bearer | `comment`, `job_id`, `rate` | Save a comment. |
| `GET` | `/api/get-service` | `Service/ServiceController@get_estate` | Bearer | — | Estate service details. **Note:** handler `ServiceController@get_estate` does not exist (see Appendix). |

## Authenticated Bill Payment Feature bill_payment

**Auth:** Bearer token · **Feature gate:** `bill_payment`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `POST` | `/api/buy-airtime` | `Bills/BillsController@buy_airtime` | Bearer | `phone`, `ref`, `service_id`, `trx_id` | Buy airtime. |
| `GET` | `/api/get-data` | `Bills/BillsController@get_data` | Bearer | `service_id` | List data plans. |
| `POST` | `/api/buy-data` | `Bills/BillsController@buy_data` | Bearer | `phone`, `ref`, `service_id`, `trx_id`, `variation_code` | Buy data bundle. |
| `POST` | `/api/buy-cable` | `Bills/BillsController@buy_cable` | Bearer | `decoder_no`, `decoder_type`, `phone`, `ref`, `service_id`, `trx_id`, `variation_code` | Pay cable subscription. |
| `GET` | `/api/cable-plan` | `Bills/BillsController@get_cable_plan` | Bearer | `service_id` | List cable plans. |

## Authenticated Support Feature support

**Auth:** Bearer token · **Feature gate:** `support`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `GET` | `/api/get-estate` | `Estate/EstateController@get_estate` | Bearer | — | Estate(s) for the authenticated user. |
| `POST` | `/api/set-default` | `Estate/EstateController@set_default_estate` | Bearer | `address`, `estate_id`, `hno` | Set default estate. |

## Authenticated Analysis Feature analysis

**Auth:** Bearer token · **Feature gate:** `analysis`

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `GET` | `/api/get-token-purchase-by-month` | `AnalyticController@getTokenPurchaseByMonth` | Bearer | — | Token purchases grouped by month. **Note:** handler is commented out (see Appendix). |
| `GET` | `/api/get-analysis` | `AnalyticController@getAnalyticsPage` | Bearer | `month`, `year` | Analytics page data. |
| `GET` | `/api/get-trx-chart` | `AnalyticController@filterTransactionChartData` | Bearer | `year` | Transaction chart data. |
| `GET` | `/api/get-analysis-summary` | `AnalyticController@getAnalyticsSummary` | Bearer | `month`, `year` | Analytics summary. |
| `GET` | `/api/get-utility-metrics` | `AnalyticController@filterUtilityMetrics` | Bearer | `year` | Utility metrics. |
| `GET` | `/api/get-token-report` | `AnalyticController@filterAccessTokens` | Bearer | `year` | Access-token report. |

## Webhooks App Version and Logs

**Auth:** none

| Method | Endpoint | Handler | Auth | Key inputs | Purpose |
|---|---|---|---|---|---|
| `GET` | `/api/check-app-version` | `NotificationController@checkAppVersion` | Public | — | Public app-version check. |
| `POST` | `/api/paystack-webhook` | `Transaction/TransactionController@paystackWebhook` | Public | — | Paystack payment webhook. |
| `GET` | `/api/logs` | `LogController@getAllLogs` | Public | `page`, `per_page` | List application logs. |
| `GET` | `/api/logs/query` | `LogController@queryLogs` | Public | `end_date`, `level`, `message`, `page`, `per_page`, `sort_by`, `sort_order`, `start_date` | Query logs. |
| `GET` | `/api/logs/stats` | `LogController@getStats` | Public | `end_date`, `start_date` | Log statistics. |
| `DELETE` | `/api/logs/clear` | `LogController@clearLogs` | Public | — | Clear logs. |
| `GET, DELETE` | `/api/logs/{id}` | `LogController@getLog<br>LogController@deleteLog` | Public | — | Get or delete a log entry. |

---

## Notes on selected flows

### Authentication

- `POST /api/login` accepts either `email` + `password` or `meterNo` + `password`. Returns `{status,user,features}` where `user.token` is the Passport access token (2-hour TTL). Estate `ptype=WEB_ONLY` rejects app login.

### Meter vending

- `POST /api/calculate-token-fees-amount` accepts `meterNo`, `tariff_id`, `amount`, `type`; returns fee/estate-fee/arrears/utility/VAT/unit breakdown.

- `POST /api/buy-meter` accepts `ref`/`trxref` and `tariff_id`; verifies payment then generates/stores the token and returns it. `POST /api/buy-meter-others` adds `receiver_meterNo`.

### Payments

- `POST /api/pay` accepts `amount`, `service`, `service_type`, `pay_type`, `tariff_id` (optional) and gateway metadata; creates a transaction and returns payment instructions.

- `POST /api/arrears/breakdown` returns the utility breakdown; `POST /api/pay_arrears` settles arrears.

### Issues

- `POST /api/log-issue` / `POST /api/issues` accept `title`, `description`, `category`, `priority`, `meter_no`, `estate_id`, `customer_name`, `customer_email`, `customer_phone`, `house_no`, optional base64 attachment. Messages use `POST /api/issues/{id}/messages`.

### Alerts

- `GET /api/alerts/active/display` returns alerts to show; acknowledgement is `POST /api/alerts/{alert}/acknowledge`.

### Webhooks

- `POST /api/paystack-webhook` and `POST /api/enkpay_webhook` are public gateway callbacks; `POST /api/e-fund` is a catch-all Enkpay endpoint.
