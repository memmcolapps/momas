# 05 — Models

Eloquent models under `app/Models` (71 total). For each model: backing table, mass-assignable attributes, casts, hidden fields, constants, relationships, scopes and domain methods.

Relationship table columns: **Method** · **Type** · **Related model** · **Keys / constraints**.

> Table name is `protected $table` when explicitly set, otherwise Laravel's snake_case plural convention. Eight models have **no dedicated live table** (they are legacy/aggregate placeholders) and are flagged.

## Table of contents

- **Identity & Access** — [`User`](#user), [`LoginSecurity`](#loginsecurity), [`SecretToken`](#secrettoken), [`OauthAccessToken`](#oauthaccesstoken)
- **Estates & Organization** — [`Estate`](#estate), [`Organization`](#organization), [`Bank`](#bank), [`Marketer`](#marketer), [`Beneficiary`](#beneficiary), [`Asset`](#asset), [`Transformer`](#transformer), [`Terminal`](#terminal), [`TidConfig`](#tidconfig), [`Merchant`](#merchant), [`Webaccount`](#webaccount), [`Dyaccount`](#dyaccount)
- **Metering & Tariffs** — [`Meter`](#meter), [`MeterRequest`](#meterrequest), [`MeterToken`](#metertoken), [`KctMeterToken`](#kctmetertoken), [`Tariff`](#tariff), [`TarrifState`](#tarrifstate), [`TariffHistory`](#tariffhistory), [`Feature`](#feature), [`ModFeature`](#modfeature), [`EstateModFeature`](#estatemodfeature)
- **Tokens & Vending** — [`Token`](#token), [`CreditToken`](#credittoken), [`CompensationToken`](#compensationtoken), [`TamperToken`](#tampertoken), [`ClearcreditToken`](#clearcredittoken), [`KctToken`](#kcttoken), [`TokenLedger`](#tokenledger), [`PosLog`](#poslog), [`SpreadPayment`](#spreadpayment), [`PosTransaction`](#postransaction), [`Vending`](#vending)
- **Transactions & Payments** — [`Transaction`](#transaction), [`VirtualAccount`](#virtualaccount), [`VirtualAccountTransaction`](#virtualaccounttransaction), [`UtilitiesPayment`](#utilitiespayment), [`PostpaidAccumulationPayment`](#postpaidaccumulationpayment), [`Oldtransaction`](#oldtransaction), [`CustomerArrear`](#customerarrear)
- **Utilities** — [`Utility`](#utility), [`UserUtility`](#userutility), [`UtilityPaymentRecord`](#utilitypaymentrecord), [`Charge`](#charge)
- **Services & Issues** — [`Service`](#service), [`EstateService`](#estateservice), [`Rating`](#rating), [`Comment`](#comment), [`Job`](#job), [`LoggedIssue`](#loggedissue), [`IssueMessage`](#issuemessage), [`Contact`](#contact)
- **Alerts** — [`Alert`](#alert), [`AlertButton`](#alertbutton), [`AlertImage`](#alertimage), [`AlertUser`](#alertuser), [`Group`](#group)
- **Settings, Audit & Infrastructure** — [`Setting`](#setting), [`AppSetting`](#appsetting), [`Slider`](#slider), [`Audit`](#audit), [`Auditlog`](#auditlog), [`Logger`](#logger), [`Analytic`](#analytic), [`Bulk`](#bulk), [`MigrationMap`](#migrationmap), [`MigrationState`](#migrationstate)

---

## Identity & Access

### `User`

**File:** `app/Models/User.php`  
**Extends:** `Authenticatable`  
**Table:** `users`

Authenticatable customer/estate/super-admin account. Owns meters, transactions, tokens, utility subscriptions; exposes wallet credit/debit helpers.

**Fillable:** `first_name`, `last_name`, `email`, `password`, `meterNo`, `meterType`, `address`, `city`, `lga`, `state`, `estate`, `phone`, `state`, `estate`, `phone`, `estate_name`, `estate_id`, `status`, `google2fa_secret`, `nepa_source`, `gen_source`, `tariffidnepa`, `tariffidgen`, `gen_source_amount`, `nepa_source_amount`, `role`

**Casts:** `email_verified_at`→`datetime`, `type`→`integer`, `is_phone_verified`→`integer`, `is_email_verified`→`integer`, `is_bvn_verified`→`integer`, `is_active`→`integer`, `is_identification_verified`→`integer`, `is_kyc_verified`→`integer`, `main_wallet`→`integer`, `bonus_wallet`→`integer`, `status`→`integer`, `role`→`integer`, `code`→`integer`

**Hidden:** `password`, `remember_token`

**Constants:** `SUPER_ADMIN`=0; `CUSTOMER`=2; `ESTATE_STAFF`=4; `ESTATE_ADMIN`=3

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `transactions` | `hasMany` | `Transaction` | `` |
| `terminal` | `hasMany` | `Terminal` | `` |
| `meter` | `hasMany` | `Meter` | `` |
| `estate` | `belongsTo` | `Estate` | `'estate_id'` |
| `token` | `hasMany` | `Token` | `` |
| `estate_service` | `hasMany` | `EstateService` | `` |
| `comment` | `hasMany` | `Comment` | `` |
| `credit_token` | `hasMany` | `CreditToken` | `` |
| `utilities` | `hasMany` | `UtilitiesPayment` | `` |
| `virtual_account_trasnaction` | `hasMany` | `VirtualAccountTransaction` | `` |
| `compensation_token` | `hasMany` | `CompensationToken` | `` |
| `tamper_token` | `hasMany` | `TamperToken` | `` |
| `audit` | `hasMany` | `Audit` | `` |

**Domain methods:** `isSuperAdmin()`, `isCustomer()`, `isEstateStaff()`, `isEstateAdmin()`, `creditWallet()`, `debitWallet()`, `payWithWallet()`

---

### `LoginSecurity`

**File:** `app/Models/LoginSecurity.php`  
**Extends:** `Model`  
**Table:** `login_securities`

Per-user 2FA/login-security state (Google2FA secret, codes).

**Fillable:** `user_id`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |

---

### `SecretToken`

**File:** `app/Models/SecretToken.php`  
**Extends:** `Model`  
**Table:** `secret_tokens`

Short-lived OTP / password-reset / email-verification secrets.

**Fillable:** `user_id`, `token_hash`, `expires_at`, `attempts`, `type`

**Casts:** `expires_at`→`datetime`, `attempts`→`integer`

---

### `OauthAccessToken`

**File:** `app/Models/OauthAccessToken.php`  
**Extends:** `Model`  
**Table:** `oauth_access_tokens`

Laravel Passport access-token model used for `auth:api`.

---

## Estates & Organization

### `Estate`

**File:** `app/Models/Estate.php`  
**Extends:** `Model`  
**Table:** `estates`

An estate/community. Central tenant record owning tariffs, meters, features, utilities, bank/marketer links and fee configuration.

**Fillable:** `legacy_buid`, `paystack_subaccount`, `flutterwave_subaccount`, `account_no`, `account_name`, `bank`, `bank_id`, `marketer_id`, `title`, `address`, `city`, `state`, `lga`, `ptype`, `status`, `min_pur`, `max_pur`, `fee_accumulation_period`, `minimum_vend_per_transaction`, `maximum_vend_per_transaction`, `estate_meter_vending_type`, `transaction_fee_type`, `transaction_fee`, `postpaid_clear_balance`, `emergency_token_max`, `access_token_ttl`, `charge_fee_flat`, `charge_fee_precent`, `pos_tariff_id`, `serial_no`, `admin_fee`, `created_at`, `updated_at`

**Casts:** `status`→`integer`, `minimum_vend_per_transaction`→`boolean`, `maximum_vend_per_transaction`→`boolean`, `estate_meter_vending_type`→`integer`, `transaction_fee`→`decimal:2`, `postpaid_clear_balance`→`decimal:2`, `emergency_token_max`→`integer`, `access_token_ttl`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `asset` | `belongsTo` | `Asset` | `` |
| `bank` | `belongsTo` | `Bank` | `` |
| `marketer` | `belongsTo` | `Marketer` | `` |
| `meter` | `belongsTo` | `Meter` | `` |
| `transformer` | `hasMany` | `Transformer` | `` |
| `token` | `hasMany` | `Token` | `` |
| `meter_token` | `hasMany` | `MeterToken` | `` |
| `kct_token` | `hasMany` | `KctMeterToken` | `` |
| `estate_service` | `hasMany` | `EstateService` | `` |
| `transaction` | `hasMany` | `Transaction` | `` |
| `credit_token` | `hasMany` | `CreditToken` | `` |
| `utilities` | `hasMany` | `UtilitiesPayment` | `` |
| `estateModFeature` | `hasMany` | `EstateModFeature` | `'estate_id'` |

**Scopes:** `scopeByUser`

**Domain methods:** `getAdminFee()`, `isActive()`, `isAcive()`, `getUserMinPur()`, `getUserMaxPur()`, `getBank()`, `getEmergencyTokenMax()`, `getEstateNameAttribute()`

---

### `Organization`

**File:** `app/Models/Organization.php`  
**Extends:** `Model`  
**Table:** `organizations`

Groups estates/assets for reporting and ownership.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `asset` | `belongsTo` | `Asset` | `` |

---

### `Bank`

**File:** `app/Models/Bank.php`  
**Extends:** `Model`  
**Table:** `banks`

Bank directory plus settlement/Paystack metadata.

**Fillable:** `bankName`, `code`, `name`, `slug`, `paystack_code`, `remita_code`, `gateway`, `supports_transfer`, `active`, `country`, `currency`, `type`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estates` | `hasMany` | `Estate` | `` |

---

### `Marketer`

**File:** `app/Models/Marketer.php`  
**Extends:** `Model`  
**Table:** `marketers`

Marketer/sales agent attached to one or more estates.

**Fillable:** `first_name`, `last_name`, `email`, `phone`, `no_of_estate`

**Casts:** `no_of_estate`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estates` | `hasMany` | `Estate` | `` |

---

### `Beneficiary`

**File:** `app/Models/Beneficiary.php`  
**Extends:** `Model`  
**Table:** `beneficiaries`

Estate payout beneficiary bank account.

**Fillable:** `estate_id`, `line_items_id`, `beneficiary_name`, `beneficiary_account`, `bank_code`, `deduct_fee_from`, `status`

**Casts:** `bank_code`→`string`, `line_items_id`→`string`, `beneficiary_account`→`string`, `deduct_fee_from`→`boolean`, `status`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `bank` | `belongsTo` | `Bank` | `'bank_code', 'remita_code'` |

---

### `Asset`

**File:** `app/Models/Asset.php`  
**Extends:** `Model`  
**Table:** `assets`

Physical asset owned by an organization/estate.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `organization` | `belongsTo` | `Organization` | `` |
| `estate` | `belongsTo` | `Estate` | `` |

---

### `Transformer`

**File:** `app/Models/Transformer.php`  
**Extends:** `Model`  
**Table:** `transformers`

Distribution transformer that meters are attached to.

**Fillable:** `legacy_trans_id`, `Estate_id`, `Capacity`, `MDMeterSN`, `CTRatio`, `Multiplier`, `Location`, `Title`, `City`, `State`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `meter` | `belongsTo` | `Meter` | `` |
| `ownEstate` | `belongsTo` | `Estate` | `'Estate_id'` |

---

### `Terminal`

**File:** `app/Models/Terminal.php`  
**Extends:** `Model`  
**Table:** `terminals`

POS terminal assigned to a user.

**Casts:** `accountBalance`→`string`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |

---

### `TidConfig`

**File:** `app/Models/TidConfig.php`  
**Extends:** `Model`  
**Table:** `tid_configs`

Terminal-ID configuration for POS devices.

---

### `Merchant`

**File:** `app/Models/Merchant.php`  
**Extends:** `Model`  
**Table:** `merchants`

POS merchant that owns transaction logs.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `logs` | `hasMany` | `PosLog` | `'merchant_id'` |

---

### `Webaccount`

**File:** `app/Models/Webaccount.php`  
**Extends:** `Model`  
**Table:** `webaccounts`

Legacy web-account record.

---

### `Dyaccount`

**File:** `app/Models/Dyaccount.php`  
**Extends:** `Model`  
**Table:** `dyaccounts`

Legacy dynamic-account record.

---

## Metering & Tariffs

### `Meter`

**File:** `app/Models/Meter.php`  
**Extends:** `Model`  
**Table:** `meters`

Electricity meter (prepaid/postpaid). Holds tariff/KCT config and the token-generation domain logic.

**Fillable:** `user_id`, `meterNo`, `meterType`, `payType`, `meterModel`, `AccountNo`, `estate_id`, `TransformerID`, `isDualTariff`, `NewSGC`, `OldSGC`, `NewTariffID`, `NewTariffDualID`, `OldTariffDualID`, `OldTariffID`, `NewSGCDual`, `OldSGCDual`, `NewTariffDual`, `OldTariffDual`, `KRN1`, `KRN2`, `NeedKCT`, `CreditTypeID`, `AddedBy`

**Casts:** `user_id`→`integer`, `debit`→`integer`, `credit`→`integer`, `balance`→`integer`, `amount`→`integer`, `fee`→`integer`, `from_user_id`→`integer`, `main_wallet`→`integer`, `status`→`integer`, `e_charges`→`integer`, `charge`→`integer`, `resolve`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `transformer` | `belongsTo` | `Transformer` | `` |
| `credit_token` | `belongsTo` | `CreditToken` | `` |
| `user` | `belongsTo` | `User` | `'user_id', 'id'` |
| `estate` | `belongsTo` | `Estate` | `'estate_id', 'id'` |

**Scopes:** `scopeNotVended`

**Domain methods:** `isActive()`, `getEmergencyTokenMax()`, `calculateTokenValues()`, `calculateTokenValuesByAmount()`, `calculateEmergencyTokenValuesByAmount()`, `getNewToken()`, `getNewPostpaidToken()`, `getNewPostpaidTamperToken()`, `getNewPostpaidClearCreditToken()`, `getNewPostpaidKctToken()`, `getEmergencyToken()`, `getNewKctToken()`, `getNewClearCreditToken()`, `getNewTamperToken()`, `buyClearCreditToken()`

---

### `MeterRequest`

**File:** `app/Models/MeterRequest.php`  
**Extends:** `Model`  
**Table:** `meter_requests`

Customer request for a new meter.

---

### `MeterToken`

**File:** `app/Models/MeterToken.php`  
**Extends:** `Model`  
**Table:** `meter_tokens`

Raw token record (including KCT token pairs) linked to a transaction.

**Fillable:** `trx_id`, `user_id`, `meterNo`, `token`, `kct_tokens`, `amount`, `vat`, `estate_id`, `status`, `receiver_meterNo`

**Casts:** `amount`→`integer`, `status`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |

---

### `KctMeterToken`

**File:** `app/Models/KctMeterToken.php`  
**Extends:** `Model`  
**Table:** `kct_meter_tokens`

Key-change-token (KCT) record for a meter.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |

---

### `Tariff`

**File:** `app/Models/Tariff.php`  
**Extends:** `Model`  
**Table:** `tariffs`

Estate tariff definition (grid/generator, prepaid/postpaid, tariff index).

**Fillable:** `legacy_tariffid`, `legacy_buid`, `title`, `tariff_index`, `estate_id`, `status`, `created_at`, `updated_at`

**Constants:** `POWER_SOURCE`=[ 'Grid', 'Off Grid' ]

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |

---

### `TarrifState`

**File:** `app/Models/TarrifState.php`  
**Extends:** `Model`  
**Table:** `tarrif_states`

Rate row for a tariff (amount, VAT, fixed charge, status).

**Fillable:** `status`, `estate_id`, `t_index`, `fixed_charge`, `amount`, `effective_from`, `vat`, `tariff_id`, `created_at`, `updated_at`

**Casts:** `amount`→`double`, `vat`→`double`, `fixed_charge`→`double`

**Domain methods:** `customAudit()`

---

### `TariffHistory`

**File:** `app/Models/TariffHistory.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `tariff_histories`; no live table) — legacy/aggregate model.

Historical tariff values (no dedicated live table).

---

### `Feature`

**File:** `app/Models/Feature.php`  
**Extends:** `Model`  
**Table:** `features`

Legacy global feature-flag row.

**Fillable:** `momas_meter`, `other_meter`, `momas_tamper_token`, `momas_kct_token`, `momas_clear_credit_token`, `print_token`, `access_token`, `services`, `bill_payment`, `support`, `analysis`

**Casts:** `id`→`integer`, `momas_meter`→`integer`, `momas_tamper_token`→`integer`, `momas_kct_token`→`integer`, `momas_clear_credit_token`→`integer`, `other_meter`→`integer`, `print_token`→`integer`, `access_token`→`integer`, `services`→`integer`, `bill_payment`→`integer`, `support`→`integer`, `top_up`→`integer`, `analysis`→`integer`, `exchange`→`integer`, `ticket`→`integer`, `v_card`→`integer`, `pos_transfer`→`integer`, `api_service`→`integer`

---

### `ModFeature`

**File:** `app/Models/ModFeature.php`  
**Extends:** `Model`  
**Table:** `mod_features`

Module feature catalogue (momas_meter, other_meter, services, etc.).

**Fillable:** `title`, `status`, `description`, `slug`

**Constants:** `AVAILABLE_STATUS`=1; `UNAVAILABLE_STATUS`=0; `TEMPORARY_DOWNTIME_STATUS`=2; `HANDLED_STATUS`=[ self::UNAVAILABLE_STATUS => 'UNAVAILABLE', self::AVAILABLE_STATUS...

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estateModFeature` | `hasMany` | `EstateModFeature` | `'mod_feature_id'` |

**Scopes:** `scopeByStatus`, `scopeVisibleToUser`

**Domain methods:** `isAvailable()`, `isNotAvailable()`, `isDown()`

---

### `EstateModFeature`

**File:** `app/Models/EstateModFeature.php`  
**Extends:** `Model`  
**Table:** `estate_mod_features`

Estate-level feature subscription/status.

**Fillable:** `estate_id`, `mod_feature_id`, `status`

**Constants:** `AVAILABLE_STATUS`=1; `UNAVAILABLE_STATUS`=0; `TEMPORARY_DOWNTIME_STATUS`=2

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `'estate_id'` |
| `modFeature` | `belongsTo` | `ModFeature` | `'mod_feature_id'` |

**Scopes:** `scopeByUser`, `scopeByStatus`, `scopeByEstate`

**Domain methods:** `isAvailable()`, `isNotAvailable()`, `isDown()`

---

## Tokens & Vending

### `Token`

**File:** `app/Models/Token.php`  
**Extends:** `Model`  
**Table:** `tokens`

Access token generated for the app/web access-token feature, with expiry.

**Casts:** `expires_at`→`datetime`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |
| `estate` | `belongsTo` | `Estate` | `` |

**Scopes:** `scopeByUser`

**Domain methods:** `getIsExpiredAttribute()`

---

### `CreditToken`

**File:** `app/Models/CreditToken.php`  
**Extends:** `Model`  
**Table:** `credit_tokens`

Electricity credit token (vend) with fees, units, VAT and breakdown.

**Fillable:** `trx_id`, `user_id`, `meterNo`, `amount`, `vat`, `estate_id`, `token`, `status`, `amount_charged`, `customer_email`, `tariff_id`, `estate_name`, `unitkwh`, `receiver_meterNo`, `vatAmount`, `tariff_amount`, `costOfUnit`, `fee`, `tariffPerKWatt`, `kct_tokens`, `created_at`, `updated_at`

**Casts:** `amount`→`float`, `vatAmount`→`float`, `unitkwh`→`float`, `fee`→`float`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `` |
| `transaction` | `belongsTo` | `Transaction` | `'trx_id', 'trx_id'` |
| `meter` | `belongsTo` | `Meter` | `` |

**Domain methods:** `getUnitAttribute()`

---

### `CompensationToken`

**File:** `app/Models/CompensationToken.php`  
**Extends:** `Model`  
**Table:** `compensation_tokens`

Compensation token issued to a customer.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `` |

---

### `TamperToken`

**File:** `app/Models/TamperToken.php`  
**Extends:** `Model`  
**Table:** `tamper_tokens`

Tamper token generated for a meter.

**Fillable:** `user_id`, `trx_id`, `token`, `status`, `estate_id`, `meterNo`, `amount`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `` |

---

### `ClearcreditToken`

**File:** `app/Models/ClearcreditToken.php`  
**Extends:** `Model`  
**Table:** `clearcredit_tokens`

Clear-credit token that resets meter credit.

**Fillable:** `user_id`, `trx_id`, `meterNo`, `amount`, `amount_charged`, `fee`, `vat`, `estate_name`, `estate_id`, `tariff_id`, `tariff_amount`, `vatAmount`, `costOfUnit`, `unitkwh`, `tariffPerKWatt`, `token`, `status`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `` |

---

### `KctToken`

**File:** `app/Models/KctToken.php`  
**Extends:** `Model`  
**Table:** `kct_tokens`

Key-change token(s) generated for a meter.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `` |

---

### `TokenLedger`

**File:** `app/Models/TokenLedger.php`  
**Extends:** `Model`  
**Table:** `token_ledgers`

Unified ledger over every issued token type (prepaid/postpaid).

**Fillable:** `trx_id`, `user_id`, `meterNo`, `credit_token_id`, `trx_amount`, `expected_fee`, `token_type`, `paid_at`, `receiver_id`, `estate_id`

**Casts:** `trx_amount`→`decimal:2`, `expected_fee`→`decimal:2`, `paid_at`→`datetime`

**Constants:** `TYPE_CREDIT_TOKEN`='credit_token'; `TYPE_CREDIT_TOKEN_OTHERS`='credit_token_others'; `TYPE_TAMPER_TOKEN`='tamper_token'; `TYPE_CLEAR_CREDIT_TOKEN`='clear_credit_token'; `TYPE_KCT_TOKEN`='kct_token'

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |
| `estate` | `belongsTo` | `Estate` | `` |

**Domain methods:** `getReceiptTypeAttribute()`

---

### `PosLog`

**File:** `app/Models/PosLog.php`  
**Extends:** `Model`  
**Table:** `pos_logs`

POS request/response log.

**Casts:** `accountBalance`→`string`, `amount`→`string`, `log_status`→`string`, `status`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `merchant` | `belongsTo` | `Merchant` | `'merchant_id'` |

---

### `SpreadPayment`

**File:** `app/Models/SpreadPayment.php`  
**Extends:** `Model`  
**Table:** `spread_payments`

Commission/spread allocation for a payment.

---

### `PosTransaction`

**File:** `app/Models/Agents/PosTransaction.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `pos_transactions`; no live table) — legacy/aggregate model.

POS transaction model (agent namespace; no dedicated live table).

---

### `Vending`

**File:** `app/Models/Vending.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `vendings`; no live table) — legacy/aggregate model.

Legacy vending record (no dedicated live table).

---

## Transactions & Payments

### `Transaction`

**File:** `app/Models/Transaction.php`  
**Extends:** `Model`  
**Table:** `transactions`

Central transaction record for energy, bills, utilities and wallet operations.

**Fillable:** `user_id`, `estate_id`, `pay_type`, `service_type`, `service`, `utility_id`, `utility_amount`, `trx_id`, `tariff_id`, `payment_ref`, `amount`, `fee`, `unit_amount`, `status`, `note`, `wallet_creditted`, `migrated`, `breakdown`

**Casts:** `user_id`→`integer`, `debit`→`integer`, `credit`→`integer`, `balance`→`integer`, `amount`→`string`, `fee`→`integer`, `from_user_id`→`integer`, `main_wallet`→`integer`, `status`→`integer`, `e_charges`→`integer`, `charge`→`integer`, `resolve`→`integer`, `wallet_creditted`→`decimal:2`, `breakdown`→`json`

**Hidden:** `note`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |
| `estate` | `belongsTo` | `Estate` | `` |
| `creditToken` | `hasOne` | `CreditToken` | `'trx_id', 'trx_id'` |

**Scopes:** `scopeByStatus`

---

### `VirtualAccount`

**File:** `app/Models/VirtualAccount.php`  
**Extends:** `Model`  
**Table:** `virtual_accounts`

Customer virtual bank account.

---

### `VirtualAccountTransaction`

**File:** `app/Models/VirtualAccountTransaction.php`  
**Extends:** `Model`  
**Table:** `virtual_account_transactions`

Inbound transfer matched to a virtual account.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |

---

### `UtilitiesPayment`

**File:** `app/Models/UtilitiesPayment.php`  
**Extends:** `Model`  
**Table:** `utilities_payments`

Utility charge/arrears and monthly admin-fee payment record.

**Fillable:** `type`, `amount`, `duration`, `next_due_date`, `estate_id`, `total_amount`, `user_id`, `update_source`, `created_at`

**Casts:** `amount`→`double`, `total_amount`→`double`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |
| `estate` | `belongsTo` | `Estate` | `` |

**Domain methods:** `transformAudit()`

---

### `PostpaidAccumulationPayment`

**File:** `app/Models/PostpaidAccumulationPayment.php`  
**Extends:** `Model`  
**Table:** `postpaid_accumulation_payments`

Postpaid fee-accumulation payment per estate/customer.

**Fillable:** `estate_id`, `user_id`, `amount`, `trx_ref`, `paystack_reference`, `status`, `paid_at`

**Casts:** `amount`→`decimal:2`, `paid_at`→`datetime`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `` |

---

### `Oldtransaction`

**File:** `app/Models/Oldtransaction.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `oldtransactions`; no live table) — legacy/aggregate model.

Legacy transaction import model (no dedicated live table).

---

### `CustomerArrear`

**File:** `app/Models/CustomerArrear.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `customer_arrears`; no live table) — legacy/aggregate model.

Arrears aggregate model with unpaid/partial/paid scopes (no dedicated live table).

**Fillable:** `user_id`, `meter_no`, `estate_id`, `arrear_type`, `description`, `amount_due`, `amount_paid`, `balance`, `billing_period`, `due_date`, `generated_date`, `paid_date`, `status`, `reference_table`, `reference_id`, `transaction_id`, `notes`, `created_by`

**Casts:** `amount_due`→`double`, `amount_paid`→`double`, `balance`→`double`, `due_date`→`date`, `generated_date`→`date`, `paid_date`→`date`, `status`→`integer`, `user_id`→`integer`, `estate_id`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |
| `estate` | `belongsTo` | `Estate` | `` |
| `transaction` | `belongsTo` | `Transaction` | `` |

**Scopes:** `scopeUnpaid`, `scopePartiallyPaid`, `scopeFullyPaid`, `scopeOutstanding`

**Domain methods:** `markAsPaid()`, `applyPayment()`

---

## Utilities

### `Utility`

**File:** `app/Models/Utility.php`  
**Extends:** `Model`  
**Table:** `utilities`

Utility definition for an estate (debt-type or service-charge).

**Fillable:** `estate_id`, `user_id`, `type`, `title`, `amount`, `duration`, `status`, `start_date`, `mode_of_payment`, `payment_amount`, `activated`, `operator_id`, `percent_payment`, `payment_months`, `monthly_end_date`, `balance`

**Casts:** `amount`→`double`, `payment_amount`→`double`, `percent_payment`→`double`, `activated`→`boolean`, `operator_id`→`integer`, `payment_months`→`integer`, `monthly_end_date`→`date`, `balance`→`double`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `userUtilities` | `hasMany` | `UserUtility` | `` |
| `user` | `belongsTo` | `User` | `` |

**Scopes:** `scopeOfType`, `scopeDebt`, `scopeServiceCharge`

**Domain methods:** `customAudit()`

---

### `UserUtility`

**File:** `app/Models/UserUtility.php`  
**Extends:** `Model`  
**Table:** `user_utilities`

Per-customer utility subscription and balance.

**Fillable:** `utility_id`, `user_id`, `estate_id`, `amount`, `amount_paid`, `activated`, `status`

**Casts:** `amount`→`double`, `amount_paid`→`double`, `activated`→`boolean`, `status`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `utility` | `belongsTo` | `Utility` | `` |
| `user` | `belongsTo` | `User` | `` |
| `estate` | `belongsTo` | `Estate` | `` |
| `paymentRecords` | `hasMany` | `UtilityPaymentRecord` | `'user_utility_id'` |

---

### `UtilityPaymentRecord`

**File:** `app/Models/UtilityPaymentRecord.php`  
**Extends:** `Model`  
**Table:** `utility_payment_records`

Ledger row recording a utility payment application.

**Fillable:** `user_utility_id`, `utility_id`, `user_id`, `estate_id`, `utility_amount`, `amount_paid`, `trx_id`, `status`, `created_at`

**Casts:** `utility_amount`→`double`, `amount_paid`→`double`, `status`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `userUtility` | `belongsTo` | `UserUtility` | `'user_utility_id'` |
| `utility` | `belongsTo` | `Utility` | `` |
| `user` | `belongsTo` | `User` | `` |
| `estate` | `belongsTo` | `Estate` | `` |

---

### `Charge`

**File:** `app/Models/Charge.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `charges`; no live table) — legacy/aggregate model.

Generic charge model (no dedicated live table).

---

## Services & Issues

### `Service`

**File:** `app/Models/Service.php`  
**Extends:** `Model`  
**Table:** `services`

Service catalogue entry (artisan/provider service).

---

### `EstateService`

**File:** `app/Models/EstateService.php`  
**Extends:** `Model`  
**Table:** `estate_services`

Estate-scoped service offered to customers.

**Casts:** `status`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `` |

**Domain methods:** `updateRating()`

---

### `Rating`

**File:** `app/Models/Rating.php`  
**Extends:** `Model`  
**Table:** `ratings`

Rating for a service/job.

---

### `Comment`

**File:** `app/Models/Comment.php`  
**Extends:** `Model`  
**Table:** `comments`

Comment on a service/estate service.

**Casts:** `job_id`→`integer`, `user_id`→`integer`, `count`→`integer`, `rate`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |

---

### `Job`

**File:** `app/Models/Job.php`  
**Extends:** `Model`  
**Table:** `jobs`

Service job (request, professional, status, rating).

---

### `LoggedIssue`

**File:** `app/Models/LoggedIssue.php`  
**Extends:** `Model`  
**Table:** `logged_issues`

Customer-support issue logged from app/web, with status/category/priority and resolver.

**Fillable:** `ticket_id`, `estate_id`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `meter_no`, `house_no`, `category`, `priority`, `title`, `description`, `attachment`, `status`, `resolution_notes`, `resolved_by`, `resolved_at`

**Casts:** `status`→`integer`, `resolved_at`→`datetime`

**Constants:** `STATUS_OPEN`=0; `STATUS_IN_PROGRESS`=1; `STATUS_RESOLVED`=2; `STATUS_CLOSED`=3; `CATEGORIES`=[ 'Power / Meter', 'Token Generation', 'Billing / Tariff', 'Water /...; `PRIORITIES`=[ 'low', 'medium', 'high', 'urgent', ]

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |
| `user` | `belongsTo` | `User` | `'user_id'` |
| `resolver` | `belongsTo` | `User` | `'resolved_by'` |
| `meter` | `belongsTo` | `Meter` | `'meter_no', 'meter_no'` |
| `issueMessages` | `hasMany` | `IssueMessage` | `'issue_id'` |

**Domain methods:** `getStatusLabelAttribute()`, `getStatusBadgeAttribute()`, `getPriorityBadgeAttribute()`, `getAttachmentUrlAttribute()`, `getResolverMessageAttribute()`, `getRefinedMessages()`

---

### `IssueMessage`

**File:** `app/Models/IssueMessage.php`  
**Extends:** `Model`  
**Table:** `issue_messages`

Threaded message on a logged issue.

**Fillable:** `sender_id`, `receiver_id`, `issue_id`, `message`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `sender` | `belongsTo` | `User` | `'sender_id'` |
| `receiver` | `belongsTo` | `User` | `'receiver_id'` |

---

### `Contact`

**File:** `app/Models/Contact.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `contacts`; no live table) — legacy/aggregate model.

Contact model (no dedicated live table).

---

## Alerts

### `Alert`

**File:** `app/Models/Alert.php`  
**Extends:** `Model`  
**Table:** `alerts`

Estate-wide or targeted notice/alert with type, priority, mode and scheduling.

**Fillable:** `title`, `type`, `mode`, `text`, `priority`, `displays_at`, `expires_at`

**Casts:** `displays_at`→`datetime`, `expires_at`→`datetime`

**Constants:** `TYPE_TEXT_NOTICE`='text_notice'; `TYPE_IMAGE_NOTICE`='image_notice'; `TYPE_FULL_NOTICE`='full_notice'; `TYPES`=[ self::TYPE_TEXT_NOTICE => 'Text Notice', self::TYPE_IMAGE_NOTICE ...; `PRIORITY_LOW`='low'; `PRIORITY_MEDIUM`='medium'; `PRIORITY_HIGH`='high'; `PRIORITY_URGENT`='urgent'; `PRIORITY_WEIGHTS`=[ self::PRIORITY_LOW => 1, self::PRIORITY_MEDIUM => 2, self::PRIORI...

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `group` | `hasOne` | `Group` | `` |
| `alertUsers` | `hasMany` | `AlertUser` | `` |
| `buttons` | `hasMany` | `AlertButton` | `'alert_id'` |
| `button` | `hasOne` | `AlertButton` | `'alert_id'` |
| `alertImage` | `hasOne` | `AlertImage` | `` |
| `image` | `hasOne` | `AlertImage` | `` |

**Domain methods:** `isExpired()`, `isActive()`, `getStatusLabelAttribute()`, `getStatusBadgeAttribute()`, `getTypeLabelAttribute()`, `getModeLabelAttribute()`, `getPriorityBadgeAttribute()`

---

### `AlertButton`

**File:** `app/Models/AlertButton.php`  
**Extends:** `Model`  
**Table:** `alert_buttons`

Call-to-action button attached to an alert.

**Fillable:** `text`, `cta_url`, `alert_id`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `alert` | `belongsTo` | `Alert` | `'alert_id'` |

---

### `AlertImage`

**File:** `app/Models/AlertImage.php`  
**Extends:** `Model`  
**Table:** `alert_images`

Image attached to an alert.

**Fillable:** `alert_id`, `path`, `url`, `width`, `height`, `fit`

**Casts:** `width`→`integer`, `height`→`integer`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `alert` | `belongsTo` | `Alert` | `` |

---

### `AlertUser`

**File:** `app/Models/AlertUser.php`  
**Extends:** `Model`  
**Table:** `alert_users`

Per-user alert delivery/acknowledgement record.

**Fillable:** `alert_id`, `user_id`, `acknowledged_at`

**Casts:** `acknowledged_at`→`datetime`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `alert` | `belongsTo` | `Alert` | `` |
| `user` | `belongsTo` | `User` | `` |

---

### `Group`

**File:** `app/Models/Group.php`  
**Extends:** `Model`  
**Table:** `alert_groups`

Alert targeting group (all users, estates, meters, users); maps to `alert_groups`.

**Fillable:** `alert_id`, `all_users`, `estates`, `users`, `meter_numbers`

**Casts:** `all_users`→`boolean`, `estates`→`array`, `users`→`array`, `meter_numbers`→`array`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `alert` | `belongsTo` | `Alert` | `` |

---

## Settings, Audit & Infrastructure

### `Setting`

**File:** `app/Models/Setting.php`  
**Extends:** `Model`  
**Table:** `settings`

Legacy single-row global settings (payment keys, support contacts).

**Fillable:** `flutterwave_secret`, `flutterwave_public`, `paystack_secret`, `paystack_public`, `payment_support`, `meter_support`, `general_support`

**Casts:** `transfer_charge`→`string`, `hour`→`integer`

---

### `AppSetting`

**File:** `app/Models/AppSetting.php`  
**Extends:** `Model`  
**Table:** `app_settings`

Key/value settings with type casts, optional per-estate scope, and cached lookup scopes.

**Fillable:** `title`, `key`, `value`, `description`, `module_id`, `type`, `group`, `is_active`, `is_global`, `estate_id`

**Casts:** `is_active`→`boolean`, `is_global`→`boolean`, `estate_id`→`integer`, `value`→`array`

**Hidden:** `created_at`, `updated_at`

**Constants:** `TYPE_STRING`='string'; `TYPE_INTEGER`='integer'; `TYPE_FLOAT`='float'; `TYPE_BOOLEAN`='boolean'; `TYPE_ARRAY`='array'; `TYPE_JSON`='json'; `GROUP_GENERAL`='general'; `GROUP_PAYMENT`='payment'; `GROUP_API`='api'; `GROUP_FEATURE`='feature'; `GROUP_NOTIFICATION`='notification'; `GROUP_METER`='meter'; `GROUP_TOKEN`='token'; `GROUP_SYSTEM`='system'; `CACHE_PREFIX`='app_setting_'; `CACHE_TTL`=60; `CACHE_TAG`='app_settings'

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `` |

**Scopes:** `scopeForKey`, `scopeActive`, `scopeInGroup`, `scopeOfType`

**Domain methods:** `getValueAttribute()`, `setValueAttribute()`, `getDisplayValueAttribute()`

---

### `Slider`

**File:** `app/Models/Slider.php`  
**Extends:** `Model`  
**Table:** `sliders`

Promotional slider/banner shown in the app.

---

### `Audit`

**File:** `app/Models/Audit.php`  
**Extends:** `Model`  
**Table:** `audits`

Owen-it auditable record for model changes.

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `user` | `belongsTo` | `User` | `` |

---

### `Auditlog`

**File:** `app/Models/Auditlog.php`  
**Extends:** `Model`  
**Table:** `auditlogs`

Application-level audit trail written by controllers/services (old/new values, action, actor).

**Fillable:** `estate_id`, `user_id`, `user_type`, `user_name`, `action`, `action_identifier`, `entity_type`, `entity_id`, `description`, `old_values`, `new_values`, `ip_address`, `user_agent`

**Casts:** `user_id`→`string`, `entity_id`→`string`, `old_values`→`array`, `new_values`→`array`

**Relationships**

| Method | Type | Related | Keys |
|---|---|---|---|
| `estate` | `belongsTo` | `Estate` | `'estate_id'` |

**Domain methods:** `user()`

---

### `Logger`

**File:** `app/Models/Logger.php`  
**Extends:** `Model`  
**Table:** `loggers`

File/DB-backed application log entries with severity channels.

**Fillable:** `level`, `message`, `context`

**Casts:** `context`→`array`

---

### `Analytic`

**File:** `app/Models/Analytic.php`  
**Extends:** `Model`  
**Table:** _none_ (convention would be `analytics`; no live table) — legacy/aggregate model.

Aggregate/summary model placeholder; analytics are computed from `transactions` and `tokens`.

---

### `Bulk`

**File:** `app/Models/Bulk.php`  
**Extends:** `Model`  
**Table:** `bulks`

Bulk-upload tracking record.

---

### `MigrationMap`

**File:** `app/Models/MigrationMap.php`  
**Extends:** `Model`  
**Table:** `migration_maps`

Maps legacy record IDs to new IDs during data migration.

**Fillable:** `map_name`, `legacy_key`, `mapped_value`

**Scopes:** `scopeMapName`

---

### `MigrationState`

**File:** `app/Models/MigrationState.php`  
**Extends:** `Model`  
**Table:** `migration_states`

Tracks progress/state of legacy-data migration modules.

**Fillable:** `context`, `module`, `status`, `stats`

**Casts:** `stats`→`array`

**Scopes:** `scopeContext`, `scopeModule`

**Domain methods:** `isCompleted()`

---
