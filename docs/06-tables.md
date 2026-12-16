# 06 — Database Tables

Schema captured from the live MySQL database (`momas`) via `information_schema`. Primary keys, indexes and foreign keys are listed exactly as defined. `Rows (est.)` is the `TABLE_ROWS` estimate and may be stale for InnoDB.

> Domain grouping is editorial; tables are shared across modules and many relations are enforced in application code rather than with DB foreign keys.

## Table of contents

- **Identity & Access** — [`users`](#users), [`login_securities`](#login_securities), [`secret_tokens`](#secret_tokens), [`oauth_access_tokens`](#oauth_access_tokens), [`oauth_auth_codes`](#oauth_auth_codes), [`oauth_clients`](#oauth_clients), [`oauth_personal_access_clients`](#oauth_personal_access_clients), [`oauth_refresh_tokens`](#oauth_refresh_tokens), [`personal_access_tokens`](#personal_access_tokens), [`password_reset_tokens`](#password_reset_tokens)
- **Estates & Organization** — [`estates`](#estates), [`organizations`](#organizations), [`banks`](#banks), [`marketers`](#marketers), [`beneficiaries`](#beneficiaries), [`assets`](#assets), [`transformers`](#transformers), [`terminals`](#terminals), [`tid_configs`](#tid_configs), [`merchants`](#merchants), [`webaccounts`](#webaccounts), [`dyaccounts`](#dyaccounts)
- **Metering & Tariffs** — [`meters`](#meters), [`meter_requests`](#meter_requests), [`meter_tokens`](#meter_tokens), [`kct_meter_tokens`](#kct_meter_tokens), [`tariffs`](#tariffs), [`tarrif_states`](#tarrif_states), [`features`](#features), [`mod_features`](#mod_features), [`estate_mod_features`](#estate_mod_features)
- **Tokens & Vending** — [`tokens`](#tokens), [`credit_tokens`](#credit_tokens), [`compensation_tokens`](#compensation_tokens), [`tamper_tokens`](#tamper_tokens), [`clearcredit_tokens`](#clearcredit_tokens), [`kct_tokens`](#kct_tokens), [`token_ledgers`](#token_ledgers), [`pos_logs`](#pos_logs), [`spread_payments`](#spread_payments)
- **Transactions & Payments** — [`transactions`](#transactions), [`virtual_accounts`](#virtual_accounts), [`virtual_account_transactions`](#virtual_account_transactions), [`vfd_banks`](#vfd_banks), [`utilities_payments`](#utilities_payments), [`postpaid_accumulation_payments`](#postpaid_accumulation_payments)
- **Utilities** — [`utilities`](#utilities), [`user_utilities`](#user_utilities), [`utility_payment_records`](#utility_payment_records)
- **Services & Issues** — [`services`](#services), [`estate_services`](#estate_services), [`ratings`](#ratings), [`comments`](#comments), [`jobs`](#jobs), [`logged_issues`](#logged_issues), [`issue_messages`](#issue_messages)
- **Alerts** — [`alerts`](#alerts), [`alert_groups`](#alert_groups), [`alert_users`](#alert_users), [`alert_buttons`](#alert_buttons), [`alert_images`](#alert_images)
- **Settings & Audit** — [`settings`](#settings), [`app_settings`](#app_settings), [`sliders`](#sliders), [`audits`](#audits), [`auditlogs`](#auditlogs), [`loggers`](#loggers)
- **Infrastructure & Framework** — [`migrations`](#migrations), [`migration_states`](#migration_states), [`migration_maps`](#migration_maps), [`failed_jobs`](#failed_jobs), [`bulks`](#bulks)

---

## Identity & Access

### `users`

Customer, estate staff/admin and super-admin accounts. Central auth and wallet record.

Approx. rows: **2125**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `first_name` | `varchar(255)` | YES | NULL |  |  |  |
| `last_name` | `varchar(255)` | YES | NULL |  |  |  |
| `phone` | `varchar(255)` | YES | NULL |  |  |  |
| `email` | `varchar(255)` | YES | NULL | UNI |  |  |
| `image` | `varchar(255)` | YES | NULL |  |  |  |
| `device_id` | `varchar(200)` | YES | NULL |  |  |  |
| `main_wallet` | `double(14,2)` | NO | 0.00 |  |  |  |
| `role` | `int` | NO | 2 |  |  | ['Admin'=>0, 'Agent'=>1, 'Customer'=>2, 'Business'=>3] |
| `code` | `int` | YES | NULL |  |  |  |
| `pin` | `varchar(200)` | YES | NULL |  |  |  |
| `password` | `varchar(200)` | YES | NULL |  |  |  |
| `remember_token` | `varchar(100)` | YES | NULL |  |  |  |
| `gender` | `varchar(255)` | YES | NULL |  |  |  |
| `city` | `varchar(200)` | YES | NULL |  |  |  |
| `address` | `varchar(200)` | YES | NULL |  |  |  |
| `hno` | `varchar(200)` | YES | NULL |  |  |  |
| `state` | `varchar(200)` | YES | NULL |  |  |  |
| `lga` | `varchar(200)` | YES | NULL |  |  |  |
| `desgination` | `varchar(200)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `meterType` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_id` | `varchar(10)` | YES | NULL |  |  |  |
| `meterid` | `int` | YES | NULL |  |  |  |
| `estate_name` | `varchar(200)` | YES | NULL |  |  |  |
| `utility_id` | `int` | YES | NULL |  |  |  |
| `account_no` | `varchar(200)` | YES | NULL |  |  |  |
| `tariffid` | `varchar(200)` | YES | NULL |  |  |  |
| `google2fa_secret` | `varchar(200)` | YES | NULL |  |  |  |
| `two_fa` | `int` | NO | 0 |  |  |  |
| `status` | `int` | YES | 0 |  |  |  |
| `can_login` | `int` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `password_update_count` | `bigint unsigned` | NO | 0 |  |  |  |
| `email_verified_at` | `timestamp` | YES | NULL |  |  |  |
| `email_status` | `varchar(255)` | NO | pending |  |  |  |

**Indexes**

- UNIQUE `email`: `email`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `login_securities`

Per-user login security / 2FA configuration (Google2FA secret, verification state).

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `int` | NO | NULL |  |  |  |
| `google2fa_enable` | `tinyint(1)` | NO | 0 |  |  |  |
| `google2fa_secret` | `varchar(255)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `secret_tokens`

One-time secrets: OTPs, password-reset and e-mail verification tokens.

Approx. rows: **11**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `token_hash` | `varchar(255)` | NO | NULL |  |  |  |
| `expires_at` | `timestamp` | NO | NULL | MUL |  |  |
| `attempts` | `int` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `type` | `varchar(255)` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`
- `secret_tokens_expires_at_index`: `expires_at`
- `secret_tokens_user_id_index`: `user_id`

**Foreign keys:** none declared at the database level.

---

### `oauth_access_tokens`

Laravel Passport issued access tokens.

Approx. rows: **110**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `varchar(100)` | NO | NULL | PRI |  |  |
| `user_id` | `bigint unsigned` | YES | NULL | MUL |  |  |
| `client_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `name` | `varchar(255)` | YES | NULL |  |  |  |
| `scopes` | `text` | YES | NULL |  |  |  |
| `revoked` | `tinyint(1)` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `expires_at` | `datetime` | YES | NULL |  |  |  |

**Indexes**

- `oauth_access_tokens_user_id_index`: `user_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `oauth_auth_codes`

Laravel Passport authorization codes.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `varchar(100)` | NO | NULL | PRI |  |  |
| `user_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `client_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `scopes` | `text` | YES | NULL |  |  |  |
| `revoked` | `tinyint(1)` | NO | NULL |  |  |  |
| `expires_at` | `datetime` | YES | NULL |  |  |  |

**Indexes**

- `oauth_auth_codes_user_id_index`: `user_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `oauth_clients`

Laravel Passport OAuth clients.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `bigint unsigned` | YES | NULL | MUL |  |  |
| `name` | `varchar(255)` | NO | NULL |  |  |  |
| `secret` | `varchar(100)` | YES | NULL |  |  |  |
| `provider` | `varchar(255)` | YES | NULL |  |  |  |
| `redirect` | `text` | NO | NULL |  |  |  |
| `personal_access_client` | `tinyint(1)` | NO | NULL |  |  |  |
| `password_client` | `tinyint(1)` | NO | NULL |  |  |  |
| `revoked` | `tinyint(1)` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- `oauth_clients_user_id_index`: `user_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `oauth_personal_access_clients`

Laravel Passport personal access client mapping.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `client_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `oauth_refresh_tokens`

Laravel Passport refresh tokens.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `varchar(100)` | NO | NULL | PRI |  |  |
| `access_token_id` | `varchar(100)` | NO | NULL | MUL |  |  |
| `revoked` | `tinyint(1)` | NO | NULL |  |  |  |
| `expires_at` | `datetime` | YES | NULL |  |  |  |

**Indexes**

- `oauth_refresh_tokens_access_token_id_index`: `access_token_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `personal_access_tokens`

Laravel Sanctum personal access tokens.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `tokenable_type` | `varchar(255)` | NO | NULL | MUL |  |  |
| `tokenable_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `name` | `varchar(255)` | NO | NULL |  |  |  |
| `token` | `varchar(64)` | NO | NULL | UNI |  |  |
| `abilities` | `text` | YES | NULL |  |  |  |
| `last_used_at` | `timestamp` | YES | NULL |  |  |  |
| `expires_at` | `timestamp` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `personal_access_tokens_token_unique`: `token`
- `personal_access_tokens_tokenable_type_tokenable_id_index`: `tokenable_type`, `tokenable_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `password_reset_tokens`

Framework password reset tokens.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `email` | `varchar(255)` | NO | NULL | PRI |  |  |
| `token` | `varchar(255)` | NO | NULL |  |  |  |
| `createdAt` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `email`

**Foreign keys:** none declared at the database level.

---

## Estates & Organization

### `estates`

Estates/communities served by the platform. Owns tariffs, meters, features and billing settings.

Approx. rows: **33**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `legacy_buid` | `varchar(100)` | YES | NULL | MUL |  |  |
| `title` | `varchar(200)` | YES | NULL |  |  |  |
| `address` | `varchar(200)` | YES | NULL |  |  |  |
| `city` | `varchar(200)` | YES | NULL |  |  |  |
| `state` | `varchar(200)` | YES | NULL |  |  |  |
| `lga` | `varchar(200)` | YES | NULL |  |  |  |
| `ptype` | `int` | YES | NULL |  |  |  |
| `min_pur` | `double(14,2)` | NO | 0.00 |  |  |  |
| `duration` | `varchar(200)` | YES | NULL |  |  |  |
| `total_utility_amount` | `varchar(200)` | YES | NULL |  |  |  |
| `max_pur` | `decimal(14,2)` | NO | 0.00 |  |  |  |
| `estate_vat` | `double(14,3)` | NO | 1.075 |  |  |  |
| `paystack_subaccount` | `varchar(200)` | YES | NULL |  |  |  |
| `flutterwave_subaccount` | `varchar(200)` | YES | NULL |  |  |  |
| `account_no` | `varchar(200)` | YES | NULL |  |  |  |
| `account_name` | `varchar(200)` | YES | NULL |  |  |  |
| `bank` | `varchar(200)` | YES | NULL |  |  |  |
| `bank_id` | `int` | YES | NULL | MUL |  |  |
| `marketer_id` | `bigint unsigned` | YES | NULL | MUL |  |  |
| `charge_fee_flat` | `double(14,2)` | YES | NULL |  |  |  |
| `charge_fee_precent` | `varchar(200)` | YES | NULL |  |  |  |
| `pos_tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `serial_no` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `admin_fee` | `decimal(8,2)` | NO | 50.00 |  |  |  |
| `fee_accumulation_period` | `int unsigned` | NO | 1 |  |  |  |
| `minimum_vend_per_transaction` | `tinyint(1)` | NO | 1 |  |  |  |
| `estate_meter_vending_type` | `tinyint` | NO | 1 |  |  |  |
| `transaction_fee_type` | `varchar(255)` | NO | flat |  |  |  |
| `transaction_fee` | `decimal(8,2)` | NO | 0.00 |  |  |  |
| `postpaid_clear_balance` | `decimal(14,2)` | NO | 0.00 |  |  |  |
| `emergency_token_max` | `int unsigned` | NO | 10000 |  |  |  |
| `maximum_vend_per_transaction` | `tinyint(1)` | NO | 1 |  |  |  |
| `access_token_ttl` | `int unsigned` | NO | 24 |  |  |  |

**Indexes**

- `estates_bank_id_foreign`: `bank_id`
- `estates_legacy_buid_index`: `legacy_buid`
- `estates_marketer_id_index`: `marketer_id`
- PRIMARY: `id`

**Foreign keys**

- `bank_id` → `banks`.`id` (constraint `estates_bank_id_foreign`)
- `marketer_id` → `marketers`.`id` (constraint `estates_marketer_id_foreign`)

---

### `organizations`

Organizations that group assets/estates.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `title` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `banks`

Bank list and Paystack/transfer metadata used for estate settlement accounts.

Approx. rows: **530**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `bankName` | `varchar(500)` | YES | NULL |  |  |  |
| `name` | `varchar(255)` | YES | NULL |  |  |  |
| `slug` | `varchar(255)` | YES | NULL |  |  |  |
| `paystack_code` | `varchar(255)` | YES | NULL |  |  |  |
| `remita_code` | `varchar(255)` | YES | NULL |  |  |  |
| `gateway` | `varchar(255)` | YES | NULL |  |  |  |
| `supports_transfer` | `tinyint(1)` | NO | 1 |  |  |  |
| `active` | `tinyint(1)` | NO | 1 |  |  |  |
| `country` | `varchar(255)` | YES | NULL |  |  |  |
| `currency` | `varchar(255)` | YES | NULL |  |  |  |
| `type` | `varchar(255)` | YES | NULL |  |  |  |
| `code` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `marketers`

Marketers attached to estates for sales/commission tracking.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `first_name` | `varchar(255)` | NO | NULL |  |  |  |
| `last_name` | `varchar(255)` | NO | NULL |  |  |  |
| `email` | `varchar(255)` | NO | NULL | UNI |  |  |
| `phone` | `varchar(255)` | YES | NULL |  |  |  |
| `no_of_estate` | `int unsigned` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `marketers_email_unique`: `email`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `beneficiaries`

Estate payout beneficiaries (bank accounts).

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `estate_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `line_items_id` | `varchar(255)` | YES | NULL |  |  |  |
| `beneficiary_name` | `varchar(255)` | YES | NULL |  |  |  |
| `beneficiary_account` | `varchar(255)` | NO | NULL |  |  |  |
| `bank_code` | `varchar(255)` | NO | NULL |  |  |  |
| `deduct_fee_from` | `tinyint` | NO | 0 |  |  |  |
| `status` | `tinyint` | NO | 0 |  |  | 0=inactive, 2=active |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `assets`

Physical assets belonging to organizations/estates.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `title` | `varchar(200)` | YES | NULL |  |  |  |
| `organization_id` | `int` | YES | NULL |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `user_id` | `int` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `transformers`

Distribution transformers feeding estate meters.

Approx. rows: **31**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `legacy_trans_id` | `varchar(100)` | YES | NULL | MUL |  |  |
| `Estate_id` | `int` | YES | NULL |  |  |  |
| `estate` | `varchar(200)` | YES | NULL |  |  |  |
| `Capacity` | `varchar(200)` | YES | NULL |  |  |  |
| `MDMeterSN` | `varchar(200)` | YES | NULL |  |  |  |
| `CTRatio` | `varchar(200)` | YES | NULL |  |  |  |
| `Multiplier` | `varchar(10)` | YES | NULL |  |  |  |
| `Location` | `varchar(200)` | YES | NULL |  |  |  |
| `Title` | `varchar(200)` | YES | NULL |  |  |  |
| `City` | `varchar(200)` | YES | NULL |  |  |  |
| `State` | `varchar(200)` | YES | NULL |  |  |  |
| `Status` | `int` | NO | 2 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`
- `transformers_legacy_trans_id_index`: `legacy_trans_id`

**Foreign keys:** none declared at the database level.

---

### `terminals`

POS terminals linked to users.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `serial_no` | `varchar(200)` | YES | NULL |  |  |  |
| `business_id` | `varchar(50)` | YES | NULL |  |  |  |
| `register_under_id` | `int` | YES | NULL |  |  |  |
| `v_account_no` | `varchar(200)` | YES | NULL |  |  |  |
| `transfer_status` | `int` | NO | 1 |  |  |  |
| `status` | `int` | NO | 1 |  |  |  |
| `description` | `varchar(200)` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `p_type` | `int` | NO | 0 |  |  |  |
| `merchantNo` | `varchar(200)` | YES | NULL |  |  |  |
| `terminalNo` | `varchar(200)` | YES | NULL |  |  | TID |
| `merchantName` | `varchar(200)` | YES | NULL |  |  |  |
| `deviceSN` | `varchar(200)` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `tid_configs`

Terminal-ID configuration for POS devices.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `int` | YES | NULL |  |  |  |
| `ip` | `varchar(200)` | YES | core.medusang.com |  |  |  |
| `port` | `int` | YES | 8080 |  |  |  |
| `ssl` | `varchar(50)` | NO | false |  |  |  |
| `compKey1` | `varchar(200)` | YES | 64BF59DCF87756A3D49A3050A8D1F245 |  |  |  |
| `compKey2` | `varchar(200)` | YES | 052378E8D0B894522471B254D0D6C83A |  |  |  |
| `baseUrl` | `varchar(200)` | YES | https://enkpayapp.enkwave.com/api/ |  |  |  |
| `logoUrl` | `varchar(200)` | YES | https://res.cloudinary.com/dw9hozidt/image/upload/v1707419494/etop_logo.bmp |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `merchants`

POS merchants.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `first_name` | `varchar(200)` | YES | NULL |  |  |  |
| `last_name` | `varchar(200)` | YES | NULL |  |  |  |
| `serial_no` | `varchar(200)` | YES | NULL |  |  |  |
| `tid` | `varchar(200)` | YES | NULL |  |  |  |
| `phone_no` | `varchar(200)` | YES | NULL |  |  |  |
| `state` | `varchar(200)` | YES | NULL |  |  |  |
| `city` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | NULL |  |  |  |
| `traff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `webaccounts`

Legacy web account records.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | NULL |  |  |  |
| `state` | `int` | NO | 0 |  |  |  |
| `v_account_no` | `varchar(200)` | YES | NULL |  |  |  |
| `v_account_name` | `varchar(200)` | YES | NULL |  |  |  |
| `v_bank_name` | `varchar(200)` | YES | NULL |  |  |  |
| `serial_no` | `varchar(200)` | YES | NULL |  |  |  |
| `fee` | `varchar(200)` | YES | NULL |  |  |  |
| `business_id` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `sessionId` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `dyaccounts`

Legacy/dynamic account records.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | NULL |  |  |  |
| `state` | `int` | NO | 0 |  |  |  |
| `v_account_no` | `varchar(200)` | YES | NULL |  |  |  |
| `v_account_name` | `varchar(200)` | YES | NULL |  |  |  |
| `v_bank_name` | `varchar(200)` | YES | NULL |  |  |  |
| `serial_no` | `varchar(200)` | YES | NULL |  |  |  |
| `fee` | `varchar(200)` | YES | NULL |  |  |  |
| `business_id` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

## Metering & Tariffs

### `meters`

Electricity meters (prepaid/postpaid), their tariff, transformer and owner.

Approx. rows: **2022**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_id` | `varchar(200)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL | UNI |  |  |
| `status` | `int` | NO | 2 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `meterModel` | `varchar(200)` | YES | NULL |  |  |  |
| `AccountNo` | `varchar(200)` | YES | NULL |  |  |  |
| `TransformerID` | `int` | YES | NULL |  |  |  |
| `isDualTariff` | `varchar(10)` | YES | NULL |  |  |  |
| `NewTariffDualID` | `int` | YES | NULL |  |  |  |
| `OldTariffDualID` | `int` | YES | NULL |  |  |  |
| `NewSGC` | `varchar(200)` | YES | NULL |  |  |  |
| `OldSGC` | `varchar(200)` | YES | NULL |  |  |  |
| `NewTariffID` | `int` | YES | NULL |  |  |  |
| `OldTariffID` | `int` | YES | NULL |  |  |  |
| `NewSGCDual` | `varchar(200)` | YES | NULL |  |  |  |
| `OldSGCDual` | `varchar(200)` | YES | NULL |  |  |  |
| `NewTariffDual` | `varchar(200)` | YES | NULL |  |  |  |
| `OldTariffDual` | `varchar(200)` | YES | NULL |  |  |  |
| `KRN1` | `varchar(200)` | YES | NULL |  |  |  |
| `KRN2` | `varchar(200)` | YES | NULL |  |  |  |
| `NeedKCT` | `varchar(100)` | YES | NULL |  |  |  |
| `CreditTypeID` | `varchar(200)` | YES | NULL |  |  |  |
| `AddedBy` | `varchar(200)` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `meterNo`: `meterNo`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `meter_requests`

Customer requests for new meters.

Approx. rows: **13**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `email` | `varchar(200)` | YES | NULL |  |  |  |
| `fullName` | `varchar(200)` | YES | NULL |  |  |  |
| `phoneNumber` | `varchar(200)` | YES | NULL |  |  |  |
| `address` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `meter_tokens`

Raw meter token records (including KCT pairs) keyed to transactions.

Approx. rows: **35**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `trx_id` | `varchar(255)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `token` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `unit` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_tokens` | `varchar(200)` | YES | NULL |  |  |  |
| `vat` | `double(14,2)` | NO | 0.00 |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `estate_name` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `receiver_meterNo` | `varchar(255)` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `kct_meter_tokens`

Key-change-token (KCT) meter token records.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_token` | `varchar(200)` | YES | NULL |  |  |  |
| `NewSGC` | `varchar(200)` | YES | NULL |  |  |  |
| `OldSGC` | `varchar(200)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `tariffs`

Estate tariff definitions (grid/generator, prepaid/postpaid).

Approx. rows: **43**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `legacy_tariffid` | `varchar(100)` | YES | NULL | MUL |  |  |
| `legacy_buid` | `varchar(100)` | YES | NULL | MUL |  |  |
| `title` | `varchar(500)` | YES | NULL |  |  |  |
| `tariff_index` | `int` | YES | NULL |  |  |  |
| `estate_id` | `varchar(20)` | NO | NULL |  |  |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `type` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_tariff_cost` | `double(14,2)` | NO | 0.00 |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `OldTariffDual` | `varchar(100)` | YES | NULL |  |  |  |
| `NewTariffDual` | `varchar(100)` | YES | NULL |  |  |  |
| `isDualTariff` | `varchar(100)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`
- `tariffs_legacy_buid_index`: `legacy_buid`
- `tariffs_legacy_tariffid_index`: `legacy_tariffid`

**Foreign keys:** none declared at the database level.

---

### `tarrif_states`

Tariff rate rows (amount, VAT, fixed charge) per tariff.

Approx. rows: **108**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `amount` | `double(14,3)` | NO | 1.075 |  |  |  |
| `effective_from` | `date` | NO | NULL |  |  |  |
| `vat` | `double(14,3)` | NO | 0.000 |  |  |  |
| `fixed_charge` | `double(14,2)` | NO | 0.00 |  |  |  |
| `effective_to` | `date` | YES | NULL |  |  |  |
| `estate_id` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `t_index` | `varchar(200)` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `features`

Legacy global feature flags.

Approx. rows: **1**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `momas_meter` | `tinyint(1)` | YES | 1 |  |  |  |
| `other_meter` | `int` | YES | 0 |  |  |  |
| `print_token` | `tinyint(1)` | YES | 1 |  |  |  |
| `access_token` | `tinyint(1)` | YES | 1 |  |  |  |
| `services` | `tinyint(1)` | YES | 1 |  |  |  |
| `bill_payment` | `tinyint(1)` | YES | 1 |  |  |  |
| `support` | `tinyint(1)` | YES | 1 |  |  |  |
| `top_up` | `tinyint(1)` | YES | 1 |  |  |  |
| `analysis` | `tinyint(1)` | YES | 1 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `mod_features`

Module features that can be enabled per estate (momas_meter, services, etc.).

Approx. rows: **9**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `title` | `varchar(255)` | NO | NULL | UNI |  |  |
| `status` | `smallint unsigned` | NO | 1 |  |  |  |
| `slug` | `varchar(255)` | NO | NULL | UNI |  |  |
| `description` | `text` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `mod_features_slug_unique`: `slug`
- UNIQUE `mod_features_title_unique`: `title`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `estate_mod_features`

Estate-level subscription/status for each module feature.

Approx. rows: **333**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `estate_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `mod_feature_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `status` | `smallint unsigned` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `estate_mod_features_estate_id_mod_feature_id_unique`: `estate_id`, `mod_feature_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

## Tokens & Vending

### `tokens`

Access tokens generated for web/app access-token feature.

Approx. rows: **44**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `int` | NO | NULL |  |  |  |
| `valid_date` | `varchar(200)` | NO | NULL |  |  |  |
| `token` | `varchar(200)` | NO | NULL |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `visitor` | `varchar(200)` | YES | NULL |  |  |  |
| `address` | `varchar(200)` | YES | NULL |  |  |  |
| `email` | `varchar(300)` | NO | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `expires_at` | `timestamp` | YES | NULL | MUL |  |  |

**Indexes**

- PRIMARY: `id`
- `tokens_expires_at_index`: `expires_at`

**Foreign keys:** none declared at the database level.

---

### `credit_tokens`

Generated electricity credit tokens (vends) and their fee/value breakdown.

Approx. rows: **4646**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `trx_id` | `varchar(255)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `token` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `vatAmount` | `varchar(200)` | YES | NULL |  |  |  |
| `costOfUnit` | `varchar(200)` | YES | NULL |  |  |  |
| `tariffPerKWatt` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_tokens` | `varchar(200)` | YES | NULL |  |  |  |
| `vat` | `double(14,2)` | NO | 0.00 |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `tariff_amount` | `varchar(200)` | YES | NULL |  |  |  |
| `unitkwh` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_name` | `varchar(200)` | YES | NULL |  |  |  |
| `customer_email` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `fee` | `double(14,2)` | NO | 0.00 |  |  |  |
| `amount_charged` | `double(14,2)` | NO | 0.00 |  |  |  |
| `receiver_meterNo` | `varchar(255)` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `compensation_tokens`

Compensation tokens issued to customers.

Approx. rows: **102**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `trx_id` | `varchar(200)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `token` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `vatAmount` | `varchar(200)` | YES | NULL |  |  |  |
| `costOfUnit` | `varchar(200)` | YES | NULL |  |  |  |
| `tariffPerKWatt` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_tokens` | `varchar(200)` | YES | NULL |  |  |  |
| `vat` | `double(14,2)` | NO | 0.00 |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_name` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `tamper_tokens`

Tamper tokens generated for meters.

Approx. rows: **2**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `trx_id` | `varchar(200)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `token` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `vatAmount` | `varchar(200)` | YES | NULL |  |  |  |
| `costOfUnit` | `varchar(200)` | YES | NULL |  |  |  |
| `tariffPerKWatt` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_tokens` | `varchar(200)` | YES | NULL |  |  |  |
| `vat` | `double(14,2)` | NO | 0.00 |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `tariff_amount` | `varchar(200)` | YES | NULL |  |  |  |
| `unitkwh` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_name` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `fee` | `varchar(200)` | YES | 0 |  |  |  |
| `amount_charged` | `double(14,2)` | NO | 0.00 |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `clearcredit_tokens`

Clear-credit tokens used to reset meter credit.

Approx. rows: **10**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `trx_id` | `varchar(200)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `token` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `vatAmount` | `varchar(200)` | YES | NULL |  |  |  |
| `costOfUnit` | `varchar(200)` | YES | NULL |  |  |  |
| `tariffPerKWatt` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_tokens` | `varchar(200)` | YES | NULL |  |  |  |
| `vat` | `double(14,2)` | NO | 0.00 |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_name` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `kct_tokens`

Key-change tokens (KCT) generated for meters.

Approx. rows: **3**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `trx_id` | `varchar(200)` | YES | NULL |  |  |  |
| `meterNo` | `varchar(200)` | YES | NULL |  |  |  |
| `token` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `vatAmount` | `varchar(200)` | YES | NULL |  |  |  |
| `costOfUnit` | `varchar(200)` | YES | NULL |  |  |  |
| `tariffPerKWatt` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_tokens` | `varchar(200)` | YES | NULL |  |  |  |
| `vat` | `double(14,2)` | NO | 0.00 |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_token1` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_token2` | `varchar(200)` | YES | NULL |  |  |  |
| `amount_charged` | `double(14,2)` | NO | 0.00 |  |  |  |
| `fee` | `double(14,2)` | NO | 0.00 |  |  |  |
| `tariff_amount` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_name` | `varchar(200)` | YES | NULL |  |  |  |
| `unitkwh` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `token_ledgers`

Unified ledger of all token types issued (postpaid/prepaid).

Approx. rows: **20**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `trx_id` | `varchar(255)` | NO | NULL |  |  |  |
| `user_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `meterNo` | `varchar(255)` | NO | NULL |  |  |  |
| `credit_token_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `token_type` | `varchar(255)` | NO | credit_token | MUL |  |  |
| `trx_amount` | `decimal(14,2)` | NO | NULL |  |  |  |
| `expected_fee` | `decimal(14,2)` | NO | NULL |  |  |  |
| `paid_at` | `timestamp` | YES | NULL |  |  |  |
| `receiver_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `estate_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`
- `token_ledgers_token_type_index`: `token_type`

**Foreign keys:** none declared at the database level.

---

### `pos_logs`

POS request/response logs.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `rrn` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `cardName` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `STAN` | `varchar(200)` | YES | NULL |  |  |  |
| `serialNO` | `varchar(200)` | YES | NULL |  |  |  |
| `expireDate` | `varchar(200)` | YES | NULL |  |  |  |
| `responseMessage` | `varchar(200)` | YES | NULL |  |  |  |
| `pan` | `varchar(200)` | YES | NULL |  |  |  |
| `responseCode` | `varchar(200)` | YES | NULL |  |  |  |
| `terminalID` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `trx_date` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `trx_time` | `varchar(200)` | YES | NULL |  |  |  |
| `token` | `varchar(200)` | YES | NULL |  |  |  |
| `vending_amount` | `varchar(200)` | YES | NULL |  |  |  |
| `vat_amount` | `varchar(200)` | YES | NULL |  |  |  |
| `vend_amount_kw_per_naira` | `varchar(200)` | YES | NULL |  |  |  |
| `meter_no` | `varchar(200)` | YES | NULL |  |  |  |
| `address` | `varchar(200)` | YES | NULL |  |  |  |
| `name` | `varchar(200)` | YES | NULL |  |  |  |
| `kct_token` | `varchar(200)` | YES | NULL |  |  |  |
| `merchant_id` | `varchar(200)` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `spread_payments`

Commission/spread payment allocations.

Approx. rows: **1**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `int` | YES | NULL |  |  |  |
| `percentage` | `double(14,2)` | YES | NULL |  |  |  |
| `estate_id` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

## Transactions & Payments

### `transactions`

All payment and service transactions (energy, bills, utilities, wallet).

Approx. rows: **5353**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `bigint` | NO | NULL | MUL |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `pay_type` | `varchar(200)` | YES | NULL |  |  |  |
| `service_type` | `varchar(200)` | YES | NULL |  |  |  |
| `service` | `varchar(200)` | YES | NULL |  |  |  |
| `utility_id` | `varchar(200)` | YES | NULL |  |  |  |
| `utility_amount` | `varchar(200)` | YES | NULL |  |  |  |
| `trx_id` | `varchar(255)` | YES | NULL | MUL |  |  |
| `tariff_id` | `varchar(200)` | YES | NULL |  |  |  |
| `payment_ref` | `varchar(100)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `fee` | `varchar(200)` | YES | 0 |  |  |  |
| `unit_amount` | `double(14,2)` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `note` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `miscellaneous` | `varchar(255)` | YES | NULL |  |  |  |
| `miscellaneous_trx_amount` | `decimal(8,2)` | YES | NULL |  |  |  |
| `action_payload` | `json` | YES | NULL |  |  |  |
| `service_rendered_at` | `timestamp` | YES | NULL |  |  |  |
| `vending_amount` | `decimal(12,2)` | YES | NULL |  |  |  |
| `wallet_creditted` | `decimal(12,2)` | NO | 0.00 |  |  |  |
| `migrated` | `tinyint(1)` | NO | 0 |  |  |  |
| `breakdown` | `json` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`
- `transactions_trx_id_index`: `trx_id`
- `transactions_user_id_index`: `user_id`

**Foreign keys:** none declared at the database level.

---

### `virtual_accounts`

Customer virtual bank accounts for wallet funding.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | NULL |  |  |  |
| `state` | `int` | NO | 0 |  |  |  |
| `v_account_no` | `varchar(200)` | YES | NULL |  |  |  |
| `v_account_name` | `varchar(200)` | YES | NULL |  |  |  |
| `v_bank_name` | `varchar(200)` | YES | NULL |  |  |  |
| `serial_no` | `varchar(200)` | YES | NULL |  |  |  |
| `fee` | `varchar(200)` | YES | NULL |  |  |  |
| `business_id` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `virtual_account_transactions`

Inbound transfers mapped to virtual accounts.

Approx. rows: **37**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | YES | NULL |  |  |  |
| `type` | `varchar(200)` | YES | NULL |  |  |  |
| `v_account_no` | `varchar(200)` | YES | NULL |  |  |  |
| `v_account_name` | `varchar(200)` | YES | NULL |  |  |  |
| `v_bank_name` | `varchar(200)` | YES | NULL |  |  |  |
| `session_id` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `vfd_banks`

VFD bank directory used for virtual accounts.

Approx. rows: **415**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `bankName` | `varchar(500)` | YES | NULL |  |  |  |
| `code` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `utilities_payments`

Utility payments/arrears and admin-fee payment records.

Approx. rows: **126**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `user_id` | `int` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `total_amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `duration` | `varchar(200)` | YES | NULL |  |  |  |
| `next_due_date` | `varchar(200)` | YES | NULL |  |  |  |
| `type` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `update_source` | `varchar(50)` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `postpaid_accumulation_payments`

Postpaid fee accumulation payments per estate/customer.

Approx. rows: **26**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `estate_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `user_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `amount` | `decimal(14,2)` | NO | NULL |  |  |  |
| `trx_ref` | `varchar(255)` | NO | NULL |  |  |  |
| `paystack_reference` | `varchar(255)` | YES | NULL |  |  |  |
| `status` | `tinyint` | NO | 0 |  |  | 0=pending, 1=success, 2=failed |
| `paid_at` | `timestamp` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

## Utilities

### `utilities`

Utility types offered by an estate (debt-type or service-charge).

Approx. rows: **709**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `estate_id` | `varchar(200)` | YES | NULL |  |  |  |
| `type` | `varchar(20)` | NO | service_charge | MUL |  |  |
| `user_id` | `bigint unsigned` | YES | NULL |  |  |  |
| `title` | `varchar(200)` | YES | NULL |  |  |  |
| `amount` | `double(14,2)` | NO | 0.00 |  |  |  |
| `balance` | `decimal(14,2)` | YES | NULL |  |  |  |
| `duration` | `varchar(200)` | YES | NULL |  |  |  |
| `start_date` | `datetime` | YES | NULL |  |  |  |
| `monthly_end_date` | `date` | YES | NULL |  |  |  |
| `payment_months` | `int` | YES | NULL |  |  |  |
| `mode_of_payment` | `varchar(50)` | YES | NULL |  |  |  |
| `payment_amount` | `decimal(14,2)` | YES | NULL |  |  |  |
| `activated` | `tinyint(1)` | NO | 0 |  |  |  |
| `operator_id` | `int` | YES | NULL |  |  |  |
| `percent_payment` | `decimal(5,2)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |

**Indexes**

- PRIMARY: `id`
- `utilities_type_index`: `type`

**Foreign keys:** none declared at the database level.

---

### `user_utilities`

Per-customer utility subscriptions/balances.

Approx. rows: **395**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `utility_id` | `int` | NO | NULL | MUL |  |  |
| `user_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `estate_id` | `int` | NO | NULL | MUL |  |  |
| `amount` | `decimal(14,2)` | NO | NULL |  |  |  |
| `amount_paid` | `decimal(14,2)` | NO | 0.00 |  |  |  |
| `activated` | `tinyint(1)` | NO | 0 |  |  |  |
| `status` | `tinyint` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`
- `user_utilities_estate_id_index`: `estate_id`
- `user_utilities_user_id_index`: `user_id`
- `user_utilities_utility_id_index`: `utility_id`
- UNIQUE `user_utilities_utility_id_user_id_estate_id_unique`: `utility_id`, `user_id`, `estate_id`

**Foreign keys:** none declared at the database level.

---

### `utility_payment_records`

Ledger of utility payment applications.

Approx. rows: **138**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `user_utility_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `utility_id` | `int` | NO | NULL | MUL |  |  |
| `user_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `estate_id` | `int` | NO | NULL | MUL |  |  |
| `utility_amount` | `decimal(14,2)` | NO | NULL |  |  |  |
| `amount_paid` | `decimal(14,2)` | NO | 0.00 |  |  |  |
| `balance` | `decimal(14,2)` | NO | 0.00 |  |  |  |
| `activated` | `tinyint(1)` | NO | 1 |  |  |  |
| `status` | `tinyint` | NO | 0 |  |  |  |
| `trx_id` | `varchar(255)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`
- `utility_payment_records_estate_id_index`: `estate_id`
- `utility_payment_records_user_id_index`: `user_id`
- `utility_payment_records_user_utility_id_index`: `user_utility_id`
- `utility_payment_records_utility_id_index`: `utility_id`

**Foreign keys:** none declared at the database level.

---

## Services & Issues

### `services`

Service catalogue (artisans/providers).

Approx. rows: **4**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `service_title` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `estate_services`

Estate-scoped services offered to customers.

Approx. rows: **11**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `estate_id` | `varchar(200)` | YES | NULL |  |  |  |
| `service_id` | `varchar(200)` | YES | NULL |  |  |  |
| `user_id` | `int` | YES | NULL |  |  |  |
| `service_title` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `professional_id` | `int` | YES | NULL |  |  |  |
| `professional_name` | `varchar(200)` | YES | NULL |  |  |  |
| `professional_phone` | `varchar(200)` | YES | NULL |  |  |  |
| `professional_email` | `varchar(200)` | YES | NULL |  |  |  |
| `rating` | `varchar(200)` | YES | NULL |  |  |  |
| `comment_id` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `ratings`

Service ratings.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `int` | YES | NULL |  |  |  |
| `user_name` | `varchar(200)` | YES | NULL |  |  |  |
| `count` | `int` | YES | NULL |  |  |  |
| `comment` | `varchar(200)` | YES | NULL |  |  |  |
| `job_id` | `int` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `comments`

Comments on services/estate services.

Approx. rows: **23**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `varchar(200)` | YES | NULL |  |  |  |
| `user_name` | `varchar(200)` | YES | NULL |  |  |  |
| `job_id` | `int` | YES | NULL |  |  |  |
| `comment` | `varchar(200)` | YES | NULL |  |  |  |
| `rate` | `int` | YES | NULL |  |  |  |
| `estate_service_id` | `int` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `jobs`

Service job records.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `estate_id` | `varchar(200)` | YES | NULL |  |  |  |
| `service_id` | `varchar(200)` | YES | NULL |  |  |  |
| `service_title` | `varchar(200)` | YES | NULL |  |  |  |
| `status` | `int` | NO | 0 |  |  |  |
| `professional_id` | `int` | YES | NULL |  |  |  |
| `professional_name` | `varchar(200)` | YES | NULL |  |  |  |
| `professional_phone` | `varchar(200)` | YES | NULL |  |  |  |
| `professional_email` | `varchar(200)` | YES | NULL |  |  |  |
| `rating` | `varchar(200)` | YES | NULL |  |  |  |
| `comment_id` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `logged_issues`

Customer-support issues logged from app/web.

Approx. rows: **6**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `ticket_id` | `varchar(255)` | NO | NULL | UNI |  |  |
| `estate_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `user_id` | `bigint unsigned` | YES | NULL | MUL |  |  |
| `customer_name` | `varchar(255)` | NO | NULL |  |  |  |
| `customer_email` | `varchar(255)` | YES | NULL |  |  |  |
| `customer_phone` | `varchar(255)` | YES | NULL |  |  |  |
| `meter_no` | `varchar(255)` | YES | NULL |  |  |  |
| `house_no` | `varchar(255)` | YES | NULL |  |  |  |
| `category` | `varchar(255)` | NO | General |  |  |  |
| `priority` | `varchar(255)` | NO | medium |  |  |  |
| `title` | `varchar(255)` | NO | NULL |  |  |  |
| `description` | `text` | NO | NULL |  |  |  |
| `attachment` | `varchar(255)` | YES | NULL |  |  |  |
| `status` | `tinyint` | NO | 0 |  |  |  |
| `resolution_notes` | `text` | YES | NULL |  |  |  |
| `resolved_by` | `bigint unsigned` | YES | NULL |  |  |  |
| `resolved_at` | `timestamp` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- `logged_issues_estate_id_index`: `estate_id`
- UNIQUE `logged_issues_ticket_id_unique`: `ticket_id`
- `logged_issues_user_id_index`: `user_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `issue_messages`

Threaded messages on logged issues.

Approx. rows: **11**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `sender_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `receiver_id` | `bigint unsigned` | YES | NULL |  |  |  |
| `issue_id` | `bigint unsigned` | YES | NULL |  |  |  |
| `message` | `text` | NO | NULL |  |  |  |
| `deleted_at` | `timestamp` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

## Alerts

### `alerts`

Estate-wide or targeted notices/alerts.

Approx. rows: **9**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `title` | `varchar(255)` | NO | NULL |  |  |  |
| `type` | `varchar(30)` | NO | text_notice | MUL |  |  |
| `mode` | `varchar(30)` | NO | notice |  |  |  |
| `text` | `text` | YES | NULL |  |  |  |
| `priority` | `varchar(255)` | NO | medium | MUL |  |  |
| `displays_at` | `timestamp` | YES | NULL | MUL |  |  |
| `expires_at` | `timestamp` | YES | NULL | MUL |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- `alerts_displays_at_index`: `displays_at`
- `alerts_expires_at_index`: `expires_at`
- `alerts_priority_index`: `priority`
- `alerts_type_index`: `type`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `alert_groups`

Targeting rules for an alert (all users, estates, meters).

Approx. rows: **9**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `alert_id` | `bigint unsigned` | NO | NULL | UNI |  |  |
| `all_users` | `tinyint(1)` | NO | 0 |  |  |  |
| `estates` | `json` | YES | NULL |  |  |  |
| `users` | `json` | YES | NULL |  |  |  |
| `meter_numbers` | `json` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `alert_groups_alert_id_unique`: `alert_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `alert_users`

Per-user alert acknowledgement records.

Approx. rows: **9**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `alert_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `user_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `acknowledged_at` | `timestamp` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- `alert_users_alert_id_index`: `alert_id`
- UNIQUE `alert_users_alert_id_user_id_unique`: `alert_id`, `user_id`
- `alert_users_user_id_index`: `user_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `alert_buttons`

Call-to-action buttons on alerts.

Approx. rows: **5**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `cta_url` | `varchar(255)` | NO | NULL |  |  |  |
| `alert_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `text` | `varchar(255)` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- `alert_buttons_alert_id`: `alert_id`
- `alert_buttons_id_alert_id`: `alert_id`, `id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `alert_images`

Images attached to alerts.

Approx. rows: **5**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `alert_id` | `bigint unsigned` | NO | NULL | MUL |  |  |
| `path` | `varchar(255)` | NO | NULL |  |  |  |
| `url` | `varchar(255)` | YES | NULL |  |  |  |
| `width` | `int` | NO | 720 |  |  |  |
| `height` | `int` | NO | 960 |  |  |  |
| `fit` | `varchar(255)` | NO | CONTAIN |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- `alert_images_alert_id_foreign`: `alert_id`
- PRIMARY: `id`

**Foreign keys**

- `alert_id` → `alerts`.`id` (constraint `alert_images_alert_id_foreign`)

---

## Settings & Audit

### `settings`

Legacy global settings (payment keys, support contacts).

Approx. rows: **1**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int` | NO | NULL | PRI | auto_increment |  |
| `flutterwave_secret` | `varchar(200)` | YES | NULL |  |  |  |
| `flutterwave_public` | `varchar(200)` | YES | NULL |  |  |  |
| `paystack_secret` | `varchar(200)` | YES | NULL |  |  |  |
| `paystack_public` | `varchar(200)` | YES | NULL |  |  |  |
| `payment_support` | `varchar(200)` | NO | NULL |  |  |  |
| `meter_support` | `varchar(200)` | NO | NULL |  |  |  |
| `general_support` | `varchar(200)` | NO | NULL |  |  |  |
| `kct_fee` | `double(14,2)` | NO | 0.00 |  |  |  |
| `admin_fee` | `double(14,2)` | NO | 0.00 |  |  |  |
| `enkpay_key` | `varchar(200)` | YES | NULL |  |  |  |
| `clear_tamper_fee` | `double(14,2)` | NO | 0.00 |  |  |  |
| `clear_credit_fee` | `double(14,2)` | NO | 0.00 |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `app_settings`

Key/value application settings, optionally scoped per estate.

Approx. rows: **30**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `title` | `varchar(255)` | YES | NULL |  |  |  |
| `key` | `varchar(255)` | NO | NULL | MUL |  |  |
| `value` | `json` | NO | NULL |  |  |  |
| `description` | `text` | YES | NULL |  |  |  |
| `module_id` | `bigint unsigned` | YES | NULL |  |  |  |
| `type` | `varchar(255)` | YES | NULL |  |  |  |
| `group` | `varchar(255)` | YES | NULL |  |  |  |
| `is_active` | `tinyint(1)` | NO | 1 |  |  |  |
| `is_global` | `tinyint(1)` | NO | 1 |  |  |  |
| `estate_id` | `bigint unsigned` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `app_settings_key_estate_id_unique`: `key`, `estate_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `sliders`

App promotional sliders/banners.

Approx. rows: **3**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `image` | `varchar(200)` | YES | NULL |  |  |  |
| `link` | `varchar(200)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `audits`

Owen-it package audit trail.

Approx. rows: **528**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `user_type` | `varchar(255)` | YES | NULL |  |  |  |
| `user_id` | `bigint unsigned` | YES | NULL | MUL |  |  |
| `customer_id` | `varchar(200)` | YES | NULL |  |  |  |
| `estate_id` | `int` | YES | NULL |  |  |  |
| `event` | `varchar(255)` | NO | NULL |  |  |  |
| `auditable_type` | `varchar(255)` | NO | NULL | MUL |  |  |
| `auditable_id` | `bigint unsigned` | NO | NULL |  |  |  |
| `old_values` | `text` | YES | NULL |  |  |  |
| `new_values` | `text` | YES | NULL |  |  |  |
| `url` | `text` | YES | NULL |  |  |  |
| `ip_address` | `varchar(45)` | YES | NULL |  |  |  |
| `user_agent` | `varchar(1023)` | YES | NULL |  |  |  |
| `tags` | `varchar(255)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- `audits_auditable_type_auditable_id_index`: `auditable_type`, `auditable_id`
- `audits_user_id_user_type_index`: `user_id`, `user_type`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `auditlogs`

Application-level audit log written by services/controllers.

Approx. rows: **38**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `user_id` | `bigint unsigned` | YES | NULL | MUL |  |  |
| `old_values` | `json` | YES | NULL |  |  |  |
| `new_values` | `json` | YES | NULL |  |  |  |
| `action` | `varchar(255)` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |
| `estate_id` | `varchar(255)` | YES | NULL | MUL |  |  |
| `user_type` | `varchar(255)` | YES | NULL |  |  |  |
| `user_name` | `varchar(255)` | YES | NULL |  |  |  |
| `entity_type` | `varchar(255)` | YES | NULL |  |  |  |
| `entity_id` | `varchar(255)` | YES | NULL | MUL |  |  |
| `description` | `text` | YES | NULL |  |  |  |
| `ip_address` | `varchar(255)` | YES | NULL |  |  |  |
| `user_agent` | `text` | YES | NULL |  |  |  |
| `action_identifier` | `varchar(255)` | YES | NULL | MUL |  |  |

**Indexes**

- `auditlogs_action_identifier_index`: `action_identifier`
- `auditlogs_entity_id_index`: `entity_id`
- `auditlogs_estate_id_index`: `estate_id`
- `auditlogs_user_id_index`: `user_id`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `loggers`

Application log entries (info/warning/error/critical).

Approx. rows: **3793**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `level` | `varchar(255)` | NO | NULL |  |  |  |
| `message` | `text` | NO | NULL |  |  |  |
| `context` | `json` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

## Infrastructure & Framework

### `migrations`

Laravel migration history.

Approx. rows: **30**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `int unsigned` | NO | NULL | PRI | auto_increment |  |
| `migration` | `varchar(255)` | NO | NULL |  |  |  |
| `batch` | `int` | NO | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `migration_states`

Legacy-data migration progress state.

Approx. rows: **9**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `context` | `varchar(20)` | NO | NULL | MUL |  |  |
| `module` | `varchar(50)` | NO | NULL |  |  |  |
| `status` | `varchar(20)` | NO | pending |  |  |  |
| `stats` | `json` | YES | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `migration_states_context_module_unique`: `context`, `module`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `migration_maps`

Legacy-to-new ID mapping table.

Approx. rows: **159**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `map_name` | `varchar(50)` | NO | NULL | MUL |  |  |
| `legacy_key` | `varchar(255)` | NO | NULL |  |  |  |
| `mapped_value` | `varchar(255)` | NO | NULL |  |  |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- UNIQUE `migration_maps_map_name_legacy_key_unique`: `map_name`, `legacy_key`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `failed_jobs`

Framework failed jobs.

Approx. rows: **64**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `uuid` | `varchar(255)` | NO | NULL | UNI |  |  |
| `connection` | `text` | NO | NULL |  |  |  |
| `queue` | `text` | NO | NULL |  |  |  |
| `payload` | `longtext` | NO | NULL |  |  |  |
| `exception` | `longtext` | NO | NULL |  |  |  |
| `failed_at` | `timestamp` | NO | CURRENT_TIMESTAMP |  | DEFAULT_GENERATED |  |

**Indexes**

- UNIQUE `failed_jobs_uuid_unique`: `uuid`
- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---

### `bulks`

Bulk-upload job records.

Approx. rows: **0**.

| Column | Type | Null | Default | Key | Extra | Comment |
|---|---|---|---|---|---|---|
| `id` | `bigint unsigned` | NO | NULL | PRI | auto_increment |  |
| `created_at` | `timestamp` | YES | NULL |  |  |  |
| `updated_at` | `timestamp` | YES | NULL |  |  |  |

**Indexes**

- PRIMARY: `id`

**Foreign keys:** none declared at the database level.

---
