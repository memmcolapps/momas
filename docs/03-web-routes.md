# 03 — Web Routes

Routes served by `routes/web.php` (Blade portal + admin). Admin routes are wrapped in middleware `auth`, `blockaccess`, `prevent-back-history`; API routes are documented in [02-api.md](./02-api.md).

> Table columns: **Method**, **URI**, **Handler**, **Middleware** (beyond `web`), **Purpose**. Purposes are functional summaries.

## Table of contents

- [Public Auth and Onboarding](#public-auth-and-onboarding)
- [Exports Top Level](#exports-top-level)
- [Admin Dashboard Users and Customers](#admin-dashboard-users-and-customers)
- [Admin Estates](#admin-estates)
- [Admin Estate Services and Billing](#admin-estate-services-and-billing)
- [Admin Issues](#admin-issues)
- [Admin Alerts](#admin-alerts)
- [Admin Beneficiaries](#admin-beneficiaries)
- [Admin Marketers](#admin-marketers)
- [Admin Access Tokens](#admin-access-tokens)
- [Admin Organizations](#admin-organizations)
- [Admin Assets](#admin-assets)
- [Admin Utilities](#admin-utilities)
- [Admin Meters](#admin-meters)
- [Admin Transformers](#admin-transformers)
- [Admin Settings](#admin-settings)
- [Admin Tariffs](#admin-tariffs)
- [Admin Tokens Credit Tamper KCT Clear and Postpaid](#admin-tokens-credit-tamper-kct-clear-and-postpaid)
- [Admin Reports and Bulk Uploads](#admin-reports-and-bulk-uploads)
- [Admin POS](#admin-pos)
- [Admin Audit](#admin-audit)
- [Framework Passport Sanctum Ignition](#framework-passport-sanctum-ignition)
- [Other](#other)

---

## Public Auth and Onboarding

Blade/portal auth, 2FA, password reset, onboarding and public payment callbacks.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/clear-credit-token` | `Admin/TokenController@clear_credit_token_index` | Authenticate, Blockaccess, PreventBackHistory | List Clear credit token |
| `POST` | `/admin/clear-single-utility-payment` | `Admin/DashboardContoller@clearSingleUtilityPayment` | Authenticate, Blockaccess, PreventBackHistory | ClearSingleUtilityPayment |
| `POST` | `/admin/clear-utility-payment-by-estate` | `Admin/DashboardContoller@clearUtilityPaymentByEstate` | Authenticate, Blockaccess, PreventBackHistory | ClearUtilityPaymentByEstate |
| `GET|POST` | `/admin/enkpay-payment` | `Transaction/TransactionController@enkpay_payment` | Authenticate, Blockaccess, PreventBackHistory | Enkpay payment |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/enkpay-payment` | `Transaction/TransactionController@enkpay_payment` | Authenticate, Blockaccess, PreventBackHistory | Enkpay payment |
| `POST` | `/admin/enkpay-payment-trx` | `Transaction/TransactionController@search_enkpay_trx` | Authenticate, Blockaccess, PreventBackHistory | Search enkpay trx |
| `GET` | `/admin/onboarding-email` | `Admin/DashboardContoller@onboarding_email` | Authenticate, Blockaccess, PreventBackHistory | Onboarding email |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/pay-flutter-web` | `Admin/TokenController@flutter_verify_web` | Authenticate, Blockaccess, PreventBackHistory | Flutter verify web |
| `POST` | `/admin/payment-keys` | `Admin/DashboardContoller@update_pay` | Authenticate, Blockaccess, PreventBackHistory | Update pay |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/paystack-check-kct` | `Admin/TokenController@paystack_verify_kct` | Authenticate, Blockaccess, PreventBackHistory | Paystack verify kct |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/paystack-check-web` | `Admin/TokenController@paystack_verify_web` | Authenticate, Blockaccess, PreventBackHistory | Paystack verify web |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/paystack-check-web-tamper` | `Admin/TokenController@paystack_verify_web_tamper` | Authenticate, Blockaccess, PreventBackHistory | Paystack verify web tamper |
| `POST` | `/admin/search-meter-transactions` | `Meter/MeterController@search_meter_transactions` | Authenticate, Blockaccess, PreventBackHistory | Search meter transactions |
| `GET` | `/admin/search-meter-trx` | `Meter/MeterController@search_meter_transactions_report` | Authenticate, Blockaccess, PreventBackHistory | Search meter transactions report |
| `GET` | `/auth-code` | `Admin/AuthController@auth_code` | public | Auth code |
| `GET|POST|PUT|PATCH|DELETE` | `/auth_login` | `Admin/AuthController@login.blade.php` | public | Login.blade.php |
| `GET` | `/clear` | `Closure` | public | Closure |
| `GET|POST|PUT|PATCH|DELETE` | `/code` | `Admin/AuthController@code` | public | Code |
| `GET` | `/code` | `Admin/AuthController@code` | public | Code |
| `POST` | `/email-forget-password` | `Admin/AuthController@email_forgot_password` | public | Email forgot password |
| `GET` | `/enkpay-payment` | `Transaction/TransactionController@enkpay_payment_verify` | public | Enkpay payment verify |
| `POST` | `/estate-onboarding` | `Admin/DashboardContoller@register_now` | public | Process estate self-onboarding. |
| `GET` | `/fetch-tariff` | `Meter/MeterController@fetchTariff` | public | FetchTariff |
| `GET` | `/forget-password` | `Admin/AuthController@forgot_password` | public | Forgot password |
| `GET|POST|PUT|PATCH|DELETE` | `/fund_wallet` | `Transaction/TransactionController@fund_wallet` | Authenticate | Fund wallet |
| `GET` | `/get-tariffs/{estate_id}` | `Closure` | public | Closure |
| `POST` | `/login-now` | `Admin/AuthController@login_now` | public | Process admin login. |
| `GET|POST|PUT|PATCH|DELETE` | `/logout` | `Admin/AuthController@log_out` | public | Log the user out. |
| `GET` | `/onboarding` | `Admin/DashboardContoller@onboarding_estate` | public | Render onboarding page. |
| `GET` | `/onboarding-pending` | `Admin/DashboardContoller@pending_onboarding` | public | List estates pending onboarding. |
| `GET|POST|PUT|PATCH|DELETE` | `/pay-flutter` | `Transaction/TransactionController@flutter_payment` | public | Flutter payment |
| `GET|POST|PUT|PATCH|DELETE` | `/payment` | `Admin/TokenController@payment` | Authenticate | Payment |
| `GET|POST|PUT|PATCH|DELETE` | `/payment-check` | `Transaction/TransactionController@paystack_verify` | public | Paystack verify |
| `GET|POST|PUT|PATCH|DELETE` | `/paystack-check` | `Transaction/TransactionController@paystack_verify` | public | Paystack verify |
| `GET|POST|PUT|PATCH|DELETE` | `/resend_code` | `Admin/AuthController@resend_code` | public | Resend code |
| `GET` | `/resend_email_code` | `Admin/AuthController@resend_email_code` | public | Resend email code |
| `GET` | `/resetpassword` | `Admin/AuthController@reset_password` | public | Reset password |
| `POST` | `/resetpasswordnow` | `Admin/AuthController@reset_password_now` | public | Reset password now |
| `GET|POST|PUT|PATCH|DELETE` | `/resolve-account` | `Admin/DashboardContoller@resolve_account` | public | Resolve account |
| `GET` | `/search-meter` | `Meter/MeterController@searchMeter` | public | SearchMeter |
| `GET` | `/search-meters` | `Meter/MeterController@searchMeters` | public | SearchMeters |
| `GET|POST|PUT|PATCH|DELETE` | `/set-2fa` | `Admin/AuthController@set_2fa` | public | Set 2fa |
| `GET` | `/test_middleware` | `Closure` | Authenticate, LoginSecurityMiddleware | Closure |
| `POST` | `/verify-code` | `Admin/AuthController@verify_code` | public | Verify code |
| `GET|POST|PUT|PATCH|DELETE` | `/verify2fa` | `Admin/AuthController@verify2fa` | public | Verify2fa |
| `GET|POST|PUT|PATCH|DELETE` | `/verify2fa-code` | `Admin/AuthController@verify2fa_view` | public | View Verify2fa |
| `GET|POST|PUT|PATCH|DELETE` | `/verify_code` | `Admin/AuthController@verify_code` | public | Verify code |
| `GET` | `/verifyemail` | `Admin/AuthController@verifyemail` | public | Verifyemail |

## Exports Top Level

Excel export endpoints not under /admin.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/export-meters` | `Admin/ExportControler@exportmeters` | Authenticate, Blockaccess, PreventBackHistory | Exportmeters |
| `GET` | `/export-customers` | `Closure` | public | Closure |
| `GET` | `/export-meters` | `Closure` | public | Closure |
| `GET` | `/export-utilities` | `Closure` | public | Closure |

## Admin Dashboard Users and Customers

Admin home, user/customer management, imports and payment config.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/add-new-customer` | `Admin/DashboardContoller@add_new_customer` | Authenticate, Blockaccess, PreventBackHistory | Add new customer |
| `POST` | `/admin/add-new-user` | `Admin/DashboardContoller@add_new_user` | Authenticate, Blockaccess, PreventBackHistory | Add new user |
| `GET` | `/admin/admin-dashboard` | `Admin/DashboardContoller@index` | Authenticate, Blockaccess, PreventBackHistory | Index |
| `POST` | `/admin/customer-debt-payment` | `Admin/DashboardContoller@customer_debt_payment` | Authenticate, Blockaccess, PreventBackHistory | Customer debt payment |
| `GET` | `/admin/customers` | `Admin/DashboardContoller@list_customers` | Authenticate, Blockaccess, PreventBackHistory | List customers |
| `GET` | `/admin/filter-customer` | `Admin/DashboardContoller@filter_customers` | Authenticate, Blockaccess, PreventBackHistory | Filter customers |
| `GET` | `/admin/get-unassigned-meters` | `Admin/DashboardContoller@get_unassigned_meters` | Authenticate, Blockaccess, PreventBackHistory | Get unassigned meters |
| `POST` | `/admin/import-meters` | `Admin/MeterImportController@import` | Authenticate, Blockaccess, PreventBackHistory | Import |
| `POST` | `/admin/import-users` | `Admin/CustomerImportController@import` | Authenticate, Blockaccess, PreventBackHistory | Import |
| `GET` | `/admin/new-customer` | `Admin/DashboardContoller@new_customer` | Authenticate, Blockaccess, PreventBackHistory | New customer |
| `GET` | `/admin/new-user` | `Admin/DashboardContoller@new_user` | Authenticate, Blockaccess, PreventBackHistory | New user |
| `GET` | `/admin/pay-utility` | `Admin/DashboardContoller@pay_utility` | Authenticate, Blockaccess, PreventBackHistory | Pay utility |
| `GET` | `/admin/search-unassigned-meters` | `Admin/DashboardContoller@searchUnassignedMeters` | Authenticate, Blockaccess, PreventBackHistory | SearchUnassignedMeters |
| `GET` | `/admin/send-token-email` | `Admin/DashboardContoller@send_token_email` | Authenticate, Blockaccess, PreventBackHistory | Send token email |
| `POST` | `/admin/setup_paystack` | `Admin/DashboardContoller@setup_paystack` | Authenticate, Blockaccess, PreventBackHistory | Setup paystack |
| `GET` | `/admin/unpay-utility` | `Admin/DashboardContoller@unpay_utility` | Authenticate, Blockaccess, PreventBackHistory | Unpay utility |
| `POST` | `/admin/update-passsword-now` | `Admin/DashboardContoller@update_password_now` | Authenticate, Blockaccess, PreventBackHistory | Update password now |
| `POST` | `/admin/update-user` | `Admin/DashboardContoller@update_user` | Authenticate, Blockaccess, PreventBackHistory | Update user |
| `GET` | `/admin/update_passsword_view` | `Admin/DashboardContoller@update_password_view` | Authenticate, Blockaccess, PreventBackHistory | View Update password |
| `POST` | `/admin/update_user_email` | `Admin/DashboardContoller@update_user_email` | Authenticate, Blockaccess, PreventBackHistory | Update user email |
| `GET` | `/admin/user-activate` | `Admin/DashboardContoller@user_activate` | Authenticate, Blockaccess, PreventBackHistory | Activate User |
| `GET` | `/admin/user-deactivate` | `Admin/DashboardContoller@user_deactivate` | Authenticate, Blockaccess, PreventBackHistory | Deactivate User |
| `GET` | `/admin/user-delete` | `Admin/DashboardContoller@delete_user` | Authenticate, Blockaccess, PreventBackHistory | Delete user |
| `GET` | `/admin/users-list` | `Admin/DashboardContoller@list_users` | Authenticate, Blockaccess, PreventBackHistory | List users |
| `GET` | `/admin/view-user` | `Admin/DashboardContoller@view_user` | Authenticate, Blockaccess, PreventBackHistory | View user |

## Admin Estates

Estate CRUD, features, tariffs/utilities and activation.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/estate` | `Admin/EstateController@estate_index` | Authenticate, Blockaccess, PreventBackHistory | List Estate |
| `GET` | `/admin/estate-activate` | `Admin/EstateController@estate_activate` | Authenticate, Blockaccess, PreventBackHistory | Activate Estate |
| `GET` | `/admin/estate-deactivate` | `Admin/EstateController@estate_deactivate` | Authenticate, Blockaccess, PreventBackHistory | Deactivate Estate |
| `GET` | `/admin/estate-delete` | `Admin/EstateController@estate_delete` | Authenticate, Blockaccess, PreventBackHistory | Delete Estate |
| `POST` | `/admin/estate-feature-update` | `Admin/EstateController@estate_feature_update` | Authenticate, Blockaccess, PreventBackHistory | Update Estate feature |
| `GET` | `/admin/estate-service` | `Estate/EstateServiceController@index` | Authenticate, Blockaccess, PreventBackHistory | Index |
| `POST` | `/admin/estate-store` | `Admin/EstateController@estate_store` | Authenticate, Blockaccess, PreventBackHistory | Create Estate |
| `POST` | `/admin/estate-update-fee-accumulation` | `Estate/EstateServiceController@estate_update_fee_accumulation` | Authenticate, Blockaccess, PreventBackHistory | Estate update fee accumulation |
| `POST` | `/admin/estate-update-info` | `Admin/EstateController@estate_update` | Authenticate, Blockaccess, PreventBackHistory | Update Estate |
| `POST` | `/admin/estate-update-minpur` | `Estate/EstateServiceController@estate_update_minpur` | Authenticate, Blockaccess, PreventBackHistory | Estate update minpur |
| `POST` | `/admin/estate-update-payment-gateways` | `Estate/EstateServiceController@estate_update_payment_gateways` | Authenticate, Blockaccess, PreventBackHistory | Estate update payment gateways |
| `POST` | `/admin/estate-update-tariff` | `Admin/EstateController@estate_update_tariff` | Authenticate, Blockaccess, PreventBackHistory | Estate update tariff |
| `POST` | `/admin/estate-update-transaction-fee` | `Estate/EstateServiceController@estate_update_transaction_fee` | Authenticate, Blockaccess, PreventBackHistory | Estate update transaction fee |
| `POST` | `/admin/estate-update-utilities` | `Admin/EstateController@estate_update_utilities` | Authenticate, Blockaccess, PreventBackHistory | Estate update utilities |
| `POST` | `/admin/estate-update-vat` | `Estate/EstateServiceController@estate_update_vat` | Authenticate, Blockaccess, PreventBackHistory | Estate update vat |
| `POST` | `/admin/estate/bulk-save-customers` | `Estate/CustomerImportController@bulk_save_customers` | Authenticate, Blockaccess, PreventBackHistory | Bulk save customers |
| `GET` | `/admin/estate/get-assigned-meters` | `Estate/CustomerImportController@get_assigned_meters` | Authenticate, Blockaccess, PreventBackHistory | Get assigned meters |
| `GET` | `/admin/estate/get-available-meters` | `Estate/CustomerImportController@get_available_meters` | Authenticate, Blockaccess, PreventBackHistory | Get available meters |
| `GET` | `/admin/estate/get-existing-customers` | `Estate/CustomerImportController@get_existing_customers` | Authenticate, Blockaccess, PreventBackHistory | Get existing customers |
| `POST` | `/admin/feature-update` | `Admin/EstateController@feature_update` | Authenticate, Blockaccess, PreventBackHistory | Update Feature |
| `GET` | `/admin/new-estate` | `Admin/EstateController@estate_new` | Authenticate, Blockaccess, PreventBackHistory | New Estate form |
| `POST` | `/admin/update-duration` | `Admin/EstateController@update_duration` | Authenticate, Blockaccess, PreventBackHistory | Update duration |
| `GET` | `/admin/view-estate` | `Admin/EstateController@estate_view` | Authenticate, Blockaccess, PreventBackHistory | View Estate |

## Admin Estate Services and Billing

Service catalogue and estate billing settings (VAT, min/max, fees, gateways).

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/add-new-service-list` | `Estate/EstateServiceController@add_new_service` | Authenticate, Blockaccess, PreventBackHistory | Add new service |
| `GET` | `/admin/delete-comment` | `Estate/EstateServiceController@delete_comment` | Authenticate, Blockaccess, PreventBackHistory | Delete comment |
| `GET` | `/admin/new-service` | `Estate/EstateServiceController@create_service` | Authenticate, Blockaccess, PreventBackHistory | Create service |
| `GET` | `/admin/service-activate` | `Estate/EstateServiceController@activate_service` | Authenticate, Blockaccess, PreventBackHistory | Activate service |
| `GET` | `/admin/service-deactivate` | `Estate/EstateServiceController@deactivate_service` | Authenticate, Blockaccess, PreventBackHistory | Deactivate service |
| `GET` | `/admin/service-delete` | `Estate/EstateServiceController@delete_service` | Authenticate, Blockaccess, PreventBackHistory | Delete service |
| `POST` | `/admin/service-update` | `Estate/EstateServiceController@service_update` | Authenticate, Blockaccess, PreventBackHistory | Update Service |
| `GET` | `/admin/view-service` | `Estate/EstateServiceController@view_service` | Authenticate, Blockaccess, PreventBackHistory | View service |

## Admin Issues

Logged/resolved issue queue and resolver workflow.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/delete-issue` | `Estate/LoggedIssueController@destroy` | Authenticate, Blockaccess, PreventBackHistory | Destroy |
| `GET` | `/admin/logged-issues` | `Estate/LoggedIssueController@index` | Authenticate, Blockaccess, PreventBackHistory | Index |
| `GET` | `/admin/resolved-issues` | `Estate/LoggedIssueController@resolved` | Authenticate, Blockaccess, PreventBackHistory | Resolved |
| `POST` | `/admin/select-issue-resolver` | `Estate/LoggedIssueController@selectForResolution` | Authenticate, Blockaccess, PreventBackHistory | SelectForResolution |
| `POST` | `/admin/store-issue` | `Estate/LoggedIssueController@store` | Authenticate, Blockaccess, PreventBackHistory | Store |
| `POST` | `/admin/update-issue-status` | `Estate/LoggedIssueController@updateStatus` | Authenticate, Blockaccess, PreventBackHistory | UpdateStatus |
| `GET` | `/admin/view-issue` | `Estate/LoggedIssueController@show` | Authenticate, Blockaccess, PreventBackHistory | Show |

## Admin Alerts

Alert creation, targeting, stats and detail.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/alert-stats` | `Admin/AlertController@stats` | Authenticate, Blockaccess, PreventBackHistory | Stats |
| `POST` | `/admin/alert-store` | `Admin/AlertController@store` | Authenticate, Blockaccess, PreventBackHistory | Store |
| `GET` | `/admin/alerts` | `Admin/AlertController@index` | Authenticate, Blockaccess, PreventBackHistory | Index |
| `GET` | `/admin/new-alert` | `Admin/AlertController@create` | Authenticate, Blockaccess, PreventBackHistory | Create |
| `GET` | `/admin/search-alert-customers` | `Admin/AlertController@searchCustomers` | Authenticate, Blockaccess, PreventBackHistory | SearchCustomers |
| `GET` | `/admin/view-alert` | `Admin/AlertController@show` | Authenticate, Blockaccess, PreventBackHistory | Show |

## Admin Beneficiaries

Estate beneficiary bank accounts.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/beneficiary` | `Admin/BeneficiaryController@beneficiary_index` | Authenticate, Blockaccess, PreventBackHistory | List Beneficiary |
| `GET` | `/admin/beneficiary-activate` | `Admin/BeneficiaryController@beneficiary_activate` | Authenticate, Blockaccess, PreventBackHistory | Activate Beneficiary |
| `GET` | `/admin/beneficiary-deactivate` | `Admin/BeneficiaryController@beneficiary_deactivate` | Authenticate, Blockaccess, PreventBackHistory | Deactivate Beneficiary |
| `GET` | `/admin/beneficiary-delete` | `Admin/BeneficiaryController@beneficiary_delete` | Authenticate, Blockaccess, PreventBackHistory | Delete Beneficiary |
| `POST` | `/admin/beneficiary-store` | `Admin/BeneficiaryController@beneficiary_store` | Authenticate, Blockaccess, PreventBackHistory | Create Beneficiary |
| `POST` | `/admin/beneficiary-update` | `Admin/BeneficiaryController@beneficiary_update` | Authenticate, Blockaccess, PreventBackHistory | Update Beneficiary |
| `GET` | `/admin/new-beneficiary` | `Admin/BeneficiaryController@beneficiary_new` | Authenticate, Blockaccess, PreventBackHistory | New Beneficiary form |
| `GET` | `/admin/view-beneficiary` | `Admin/BeneficiaryController@beneficiary_view` | Authenticate, Blockaccess, PreventBackHistory | View Beneficiary |

## Admin Marketers

Marketer CRUD and estate assignment.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/marketer` | `Admin/MarketerController@index` | Authenticate, Blockaccess, PreventBackHistory | Index |
| `POST` | `/admin/marketer-attach-estate` | `Admin/MarketerController@attachToEstate` | Authenticate, Blockaccess, PreventBackHistory | AttachToEstate |
| `GET` | `/admin/marketer-delete` | `Admin/MarketerController@delete` | Authenticate, Blockaccess, PreventBackHistory | Delete |
| `POST` | `/admin/marketer-detach-estate` | `Admin/MarketerController@detachFromEstate` | Authenticate, Blockaccess, PreventBackHistory | DetachFromEstate |
| `POST` | `/admin/marketer-store` | `Admin/MarketerController@store` | Authenticate, Blockaccess, PreventBackHistory | Store |
| `POST` | `/admin/marketer-update` | `Admin/MarketerController@update` | Authenticate, Blockaccess, PreventBackHistory | Update |
| `GET` | `/admin/new-marketer` | `Admin/MarketerController@create` | Authenticate, Blockaccess, PreventBackHistory | Create |
| `GET` | `/admin/view-marketer` | `Admin/MarketerController@fetch` | Authenticate, Blockaccess, PreventBackHistory | Fetch |

## Admin Access Tokens

Access token listing and activation.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/access-token` | `AccessToken/AccessTokenConroller@index` | Authenticate, Blockaccess, PreventBackHistory | Index |
| `GET` | `/admin/token-activate` | `AccessToken/AccessTokenConroller@activate_token` | Authenticate, Blockaccess, PreventBackHistory | Activate token |
| `GET` | `/admin/token-deactivate` | `AccessToken/AccessTokenConroller@deactivate_token` | Authenticate, Blockaccess, PreventBackHistory | Deactivate token |
| `GET` | `/admin/token-delete` | `AccessToken/AccessTokenConroller@delete_token` | Authenticate, Blockaccess, PreventBackHistory | Delete token |

## Admin Organizations

Organization CRUD and commission percentage.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/new-organization` | `Admin/DashboardContoller@organization_new` | Authenticate, Blockaccess, PreventBackHistory | New Organization form |
| `GET` | `/admin/organization` | `Admin/DashboardContoller@organization_index` | Authenticate, Blockaccess, PreventBackHistory | List Organization |
| `GET` | `/admin/organization-activate` | `Admin/DashboardContoller@organization_activate` | Authenticate, Blockaccess, PreventBackHistory | Activate Organization |
| `GET` | `/admin/organization-deactivate` | `Admin/DashboardContoller@organization_deactivate` | Authenticate, Blockaccess, PreventBackHistory | Deactivate Organization |
| `GET` | `/admin/organization-delete` | `Admin/DashboardContoller@organization_delete` | Authenticate, Blockaccess, PreventBackHistory | Delete Organization |
| `POST` | `/admin/organization-store` | `Admin/DashboardContoller@organization_store` | Authenticate, Blockaccess, PreventBackHistory | Create Organization |
| `POST` | `/admin/organization-update` | `Admin/DashboardContoller@organization_update` | Authenticate, Blockaccess, PreventBackHistory | Update Organization |
| `POST` | `/admin/set-percentage` | `Admin/DashboardContoller@set_percentage` | Authenticate, Blockaccess, PreventBackHistory | Set percentage |
| `GET` | `/admin/view-organization` | `Admin/DashboardContoller@organization_view` | Authenticate, Blockaccess, PreventBackHistory | View Organization |

## Admin Assets

Asset CRUD.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/asset` | `Admin/AssetController@asset_index` | Authenticate, Blockaccess, PreventBackHistory | List Asset |
| `GET` | `/admin/asset-delete` | `Admin/AssetController@asset_delete` | Authenticate, Blockaccess, PreventBackHistory | Delete Asset |
| `POST` | `/admin/asset-store` | `Admin/AssetController@asset_store` | Authenticate, Blockaccess, PreventBackHistory | Create Asset |
| `POST` | `/admin/asset-update` | `Admin/AssetController@asset_update` | Authenticate, Blockaccess, PreventBackHistory | Update Asset |
| `GET` | `/admin/new-asset` | `Admin/AssetController@asset_new` | Authenticate, Blockaccess, PreventBackHistory | New Asset form |
| `GET` | `/admin/view-asset` | `Admin/AssetController@asset_view` | Authenticate, Blockaccess, PreventBackHistory | View Asset |

## Admin Utilities

Utility CRUD and utility payment adjustments.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/customer-store-utility` | `Admin/EstateController@customer_store_utility` | Authenticate, Blockaccess, PreventBackHistory | Customer store utility |
| `GET` | `/admin/delete-customer-utility` | `Admin/DashboardContoller@detach_customer_utility` | Authenticate, Blockaccess, PreventBackHistory | Detach customer utility |
| `GET` | `/admin/delete-utility` | `Admin/DashboardContoller@delete_utility` | Authenticate, Blockaccess, PreventBackHistory | Delete utility |
| `POST` | `/admin/edit-utility-payment` | `Admin/DashboardContoller@editUtilityPayment` | Authenticate, Blockaccess, PreventBackHistory | EditUtilityPayment |
| `GET` | `/admin/update-utility` | `Admin/DashboardContoller@update_utility` | Authenticate, Blockaccess, PreventBackHistory | Update utility |
| `GET` | `/admin/utility` | `Admin/DashboardContoller@utility_index` | Authenticate, Blockaccess, PreventBackHistory | List Utility |
| `GET` | `/admin/utility-delete` | `Admin/DashboardContoller@utility_delete` | Authenticate, Blockaccess, PreventBackHistory | Delete Utility |
| `GET` | `/admin/utility-payment` | `Transaction/TransactionController@utility_payment` | Authenticate, Blockaccess, PreventBackHistory | Utility payment |
| `GET` | `/admin/utility-store` | `Admin/DashboardContoller@utility_store` | Authenticate, Blockaccess, PreventBackHistory | Create Utility |
| `GET` | `/admin/utility-update` | `Admin/DashboardContoller@utility_update` | Authenticate, Blockaccess, PreventBackHistory | Update Utility |
| `GET` | `/admin/utility_pay_audit` | `AuditlogController@utility_payment_audit` | Authenticate, Blockaccess, PreventBackHistory | Utility payment audit report |

## Admin Meters

Meter CRUD, assignment, activation/blocking and tariffs.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/add-new-meter` | `Meter/MeterController@add_new_meter` | Authenticate, Blockaccess, PreventBackHistory | Add new meter |
| `GET` | `/admin/edit-delete` | `Meter/MeterController@delete_meter` | Authenticate, Blockaccess, PreventBackHistory | Delete meter |
| `GET|POST` | `/admin/filter-meter` | `Meter/MeterController@filter_by_estate` | Authenticate, Blockaccess, PreventBackHistory | Filter by estate |
| `GET` | `/admin/get-estate-tariffs` | `Meter/MeterController@get_estate_tariff` | Authenticate, Blockaccess, PreventBackHistory | Get estate tariff |
| `GET` | `/admin/meter-activate` | `Meter/MeterController@meter_activate` | Authenticate, Blockaccess, PreventBackHistory | Activate Meter |
| `GET` | `/admin/meter-block` | `Meter/MeterController@meter_block` | Authenticate, Blockaccess, PreventBackHistory | Block Meter |
| `GET` | `/admin/meter-deactivate` | `Meter/MeterController@meter_deactivate` | Authenticate, Blockaccess, PreventBackHistory | Deactivate Meter |
| `GET` | `/admin/meter-delete` | `Meter/MeterController@delete_meter` | Authenticate, Blockaccess, PreventBackHistory | Delete meter |
| `GET` | `/admin/meter-list` | `Meter/MeterController@list_meter` | Authenticate, Blockaccess, PreventBackHistory | List meter |
| `GET` | `/admin/meter-unblock` | `Meter/MeterController@meter_unblock` | Authenticate, Blockaccess, PreventBackHistory | Unblock Meter |
| `POST` | `/admin/migrate-meter-estate` | `Meter/MeterController@migrate_meter_estate` | Authenticate, Blockaccess, PreventBackHistory | Migrate meter estate |
| `GET` | `/admin/new-meter` | `Meter/MeterController@new_meter` | Authenticate, Blockaccess, PreventBackHistory | New meter |
| `POST` | `/admin/update-meter` | `Meter/MeterController@update_meter` | Authenticate, Blockaccess, PreventBackHistory | Update meter |
| `POST` | `/admin/update-meter-info` | `Meter/MeterController@update_meter_info` | Authenticate, Blockaccess, PreventBackHistory | Update meter info |
| `GET` | `/admin/view-meter` | `Meter/MeterController@view_meter` | Authenticate, Blockaccess, PreventBackHistory | View meter |

## Admin Transformers

Transformer CRUD and activation.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/add-new-transformer` | `Transformer/TransformerController@add_new_transformer` | Authenticate, Blockaccess, PreventBackHistory | Add new transformer |
| `GET` | `/admin/new-transformer` | `Transformer/TransformerController@new_transformer` | Authenticate, Blockaccess, PreventBackHistory | New transformer |
| `GET` | `/admin/transformer-activate` | `Transformer/TransformerController@transformer_activate` | Authenticate, Blockaccess, PreventBackHistory | Activate Transformer |
| `GET` | `/admin/transformer-deactivate` | `Transformer/TransformerController@transformer_deactivate` | Authenticate, Blockaccess, PreventBackHistory | Deactivate Transformer |
| `GET` | `/admin/transformer-delete` | `Transformer/TransformerController@delete_transformer` | Authenticate, Blockaccess, PreventBackHistory | Delete transformer |
| `GET` | `/admin/transformer-list` | `Transformer/TransformerController@list_transformer` | Authenticate, Blockaccess, PreventBackHistory | List transformer |
| `POST` | `/admin/update-transformer` | `Transformer/TransformerController@update_transformer` | Authenticate, Blockaccess, PreventBackHistory | Update transformer |
| `GET` | `/admin/view-transformer` | `Transformer/TransformerController@view_transformer` | Authenticate, Blockaccess, PreventBackHistory | View transformer |

## Admin Settings

Global settings, features, payment keys, admin fee, support and config values.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/admin-fee-update` | `Admin/DashboardContoller@admin_fee_update` | Authenticate, Blockaccess, PreventBackHistory | Update Admin fee |
| `POST` | `/admin/config-values-update` | `Admin/DashboardContoller@update_config_values` | Authenticate, Blockaccess, PreventBackHistory | Update config values |
| `POST` | `/admin/features` | `Admin/DashboardContoller@update_feat` | Authenticate, Blockaccess, PreventBackHistory | Update feat |
| `GET` | `/admin/settings` | `Admin/DashboardContoller@settings` | Authenticate, Blockaccess, PreventBackHistory | Settings |
| `POST` | `/admin/support-set` | `Admin/DashboardContoller@support_set` | Authenticate, Blockaccess, PreventBackHistory | Support set |

## Admin Tariffs

Tariff/tariff-state CRUD, grid/gen linkage and activation.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET|POST|PUT|PATCH|DELETE` | `/admin/add-new-Tariff` | `Admin/TariffController@add_new_Tariff` | Authenticate, Blockaccess, PreventBackHistory | Add new Tariff |
| `POST` | `/admin/add-new-tariffstate` | `Admin/TariffController@add_state_tariff` | Authenticate, Blockaccess, PreventBackHistory | Add state tariff |
| `POST` | `/admin/add_new_state_Tariff` | `Admin/TariffController@add_new_state_Tariff` | Authenticate, Blockaccess, PreventBackHistory | Add new state Tariff |
| `GET` | `/admin/delete-tariff` | `Admin/TariffController@delete_tariff` | Authenticate, Blockaccess, PreventBackHistory | Delete tariff |
| `GET` | `/admin/detach-gen-tariff` | `Admin/TariffController@detach_gen_tariff` | Authenticate, Blockaccess, PreventBackHistory | Detach gen tariff |
| `GET` | `/admin/detach-nepa-tariff` | `Admin/TariffController@detach_nepa_tariff` | Authenticate, Blockaccess, PreventBackHistory | Detach nepa tariff |
| `GET` | `/admin/new-tariff` | `Admin/TariffController@new_tariff` | Authenticate, Blockaccess, PreventBackHistory | New tariff |
| `GET` | `/admin/tariff-activate` | `Admin/TariffController@tariff_activate` | Authenticate, Blockaccess, PreventBackHistory | Activate Tariff |
| `GET` | `/admin/tariff-deactivate` | `Admin/TariffController@tariff_deactivate` | Authenticate, Blockaccess, PreventBackHistory | Deactivate Tariff |
| `GET` | `/admin/tariff-delete` | `Admin/TariffController@delete_tariff` | Authenticate, Blockaccess, PreventBackHistory | Delete tariff |
| `GET` | `/admin/tariff-list` | `Admin/TariffController@tariff_list` | Authenticate, Blockaccess, PreventBackHistory | Tariff list |
| `GET` | `/admin/tariff_audit` | `AuditlogController@tariff_audit` | Authenticate, Blockaccess, PreventBackHistory | Tariff audit report |
| `POST` | `/admin/update-gen` | `Admin/TariffController@update_gen` | Authenticate, Blockaccess, PreventBackHistory | Update gen |
| `POST` | `/admin/update-nepa` | `Admin/TariffController@update_nepa` | Authenticate, Blockaccess, PreventBackHistory | Update nepa |
| `POST` | `/admin/update-tariff-index` | `Admin/TariffController@update_tariff_index` | Authenticate, Blockaccess, PreventBackHistory | List Update tariff |
| `POST` | `/admin/update-tariffstate` | `Admin/TariffController@update_tariffstate` | Authenticate, Blockaccess, PreventBackHistory | Update tariffstate |
| `POST` | `/admin/update-the-tariff` | `Admin/TariffController@update_the_tariff` | Authenticate, Blockaccess, PreventBackHistory | Update the tariff |
| `GET` | `/admin/view-tariff` | `Admin/TariffController@view_tariff` | Authenticate, Blockaccess, PreventBackHistory | View tariff |

## Admin Tokens Credit Tamper KCT Clear and Postpaid

Token generation, validation, retries and gateway verification.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/check-meter-dual-tariff` | `Admin/TokenController@check_meter_dual_tariff` | Authenticate, Blockaccess, PreventBackHistory | Check meter dual tariff |
| `GET` | `/admin/compensation-token` | `Admin/TokenController@compensation_index` | Authenticate, Blockaccess, PreventBackHistory | List Compensation |
| `GET` | `/admin/credit-token` | `Admin/TokenController@credit_token_index` | Authenticate, Blockaccess, PreventBackHistory | List Credit token |
| `GET` | `/admin/detach-meter` | `Meter/MeterController@detach_meter` | Authenticate, Blockaccess, PreventBackHistory | Detach meter |
| `POST` | `/admin/emergency-meter-token` | `Meter/MeterController@getEmergencyToken` | Authenticate, Blockaccess, PreventBackHistory | GetEmergencyToken |
| `GET` | `/admin/emergency-token` | `Meter/MeterController@emergency_token_index` | Authenticate, Blockaccess, PreventBackHistory | List Emergency token |
| `GET` | `/admin/fetch-meter-tariffs` | `Meter/MeterController@fetchMeterTariffs` | Authenticate, Blockaccess, PreventBackHistory | FetchMeterTariffs |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/flutter-verify-clear-credit` | `Admin/TokenController@flutter_verify_clear_credit` | Authenticate, Blockaccess, PreventBackHistory | Flutter verify clear credit |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/flutter-verify-kct` | `Admin/TokenController@flutter_verify_kct` | Authenticate, Blockaccess, PreventBackHistory | Flutter verify kct |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/flutter-verify-tamper` | `Admin/TokenController@flutter_verify_web_tamper` | Authenticate, Blockaccess, PreventBackHistory | Flutter verify web tamper |
| `POST` | `/admin/generate-clear-credit-meter-token` | `Admin/TokenController@generate_clear_credit_meter_token` | Authenticate, Blockaccess, PreventBackHistory | Generate clear credit meter token |
| `POST` | `/admin/generate-compensation-meter-token` | `Admin/TokenController@generate_compensation_meter_token` | Authenticate, Blockaccess, PreventBackHistory | Generate compensation meter token |
| `POST` | `/admin/generate-credit-meter-token` | `Admin/TokenController@generate_credit_meter_token` | Authenticate, Blockaccess, PreventBackHistory | Generate credit meter token |
| `POST` | `/admin/generate-kct-token` | `Meter/MeterController@kct_token` | Authenticate, Blockaccess, PreventBackHistory | Kct token |
| `POST` | `/admin/generate-kctclear-token` | `Admin/TokenController@generate_kctclear_token` | Authenticate, Blockaccess, PreventBackHistory | Generate kctclear token |
| `POST` | `/admin/generate-tamper-meter-token` | `Admin/TokenController@generate_tamper_meter_token` | Authenticate, Blockaccess, PreventBackHistory | Generate tamper meter token |
| `POST` | `/admin/generate-token` | `Meter/MeterController@generate_meter_token` | Authenticate, Blockaccess, PreventBackHistory | Generate meter token |
| `GET` | `/admin/kct-token` | `Admin/TokenController@kct_token_index` | Authenticate, Blockaccess, PreventBackHistory | List Kct token |
| `GET` | `/admin/pay-remita` | `Admin/TokenController@remita_pay` | Authenticate, Blockaccess, PreventBackHistory | Remita pay |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/paystack-clear-credit` | `Admin/TokenController@paystack_clear_credit` | Authenticate, Blockaccess, PreventBackHistory | Paystack clear credit |
| `GET` | `/admin/postpaid-accumulation-callback` | `Admin/TokenController@accumulation_callback` | Authenticate, Blockaccess, PreventBackHistory | Accumulation callback |
| `POST` | `/admin/postpaid-accumulation-clear` | `Admin/TokenController@clear_accumulation` | Authenticate, Blockaccess, PreventBackHistory | Clear accumulation |
| `POST` | `/admin/postpaid-accumulation-clear-partial` | `Admin/TokenController@clear_accumulation_partial` | Authenticate, Blockaccess, PreventBackHistory | Clear accumulation partial |
| `GET` | `/admin/postpaid-accumulation-due/{estate}` | `Admin/TokenController@accumulation_due` | Authenticate, Blockaccess, PreventBackHistory | Accumulation due |
| `POST` | `/admin/postpaid-accumulation-pay` | `Admin/TokenController@init_accumulation_payment` | Authenticate, Blockaccess, PreventBackHistory | Init accumulation payment |
| `POST` | `/admin/postpaid-generate-token` | `Admin/TokenController@postpaid_generate_token` | Authenticate, Blockaccess, PreventBackHistory | Postpaid generate token |
| `GET` | `/admin/postpaid-token` | `Admin/TokenController@postpaid_token_index` | Authenticate, Blockaccess, PreventBackHistory | List Postpaid token |
| `GET|POST` | `/admin/postpaid-validate-meter` | `Admin/TokenController@postpaid_validate_meter` | Authenticate, Blockaccess, PreventBackHistory | Postpaid validate meter |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/recepit` | `Admin/TokenController@recepit` | Authenticate, Blockaccess, PreventBackHistory | Recepit |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/remita-check-kct` | `Admin/TokenController@remita_verify_kct` | Authenticate, Blockaccess, PreventBackHistory | Remita verify kct |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/remita-check-web` | `Admin/TokenController@remita_verify_web` | Authenticate, Blockaccess, PreventBackHistory | Remita verify web |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/remita-check-web-tamper` | `Admin/TokenController@remita_verify_web_tamper` | Authenticate, Blockaccess, PreventBackHistory | Remita verify web tamper |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/remita-clear-credit` | `Admin/TokenController@remita_clear_credit` | Authenticate, Blockaccess, PreventBackHistory | Remita clear credit |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/remita-payment-result` | `Admin/TokenController@remita_payment_result` | Authenticate, Blockaccess, PreventBackHistory | Remita payment result |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/retry-generate-clear-credit-token` | `Admin/TokenController@retry_generate_clear_credit_token` | Authenticate, Blockaccess, PreventBackHistory | Retry generate clear credit token |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/retry-generate-credit-token` | `Admin/TokenController@retry_generate_credit_token` | Authenticate, Blockaccess, PreventBackHistory | Retry generate credit token |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/retry-generate-kct-token` | `Admin/TokenController@retry_generate_kct_token` | Authenticate, Blockaccess, PreventBackHistory | Retry generate kct token |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/retry-generate-tamper-token` | `Admin/TokenController@retry_generate_tamper_token` | Authenticate, Blockaccess, PreventBackHistory | Retry generate tamper token |
| `GET` | `/admin/retry-generate-token` | `Admin/TokenController@retry_generate_credit_token` | Authenticate, Blockaccess, PreventBackHistory | Retry generate credit token |
| `GET|POST|PUT|PATCH|DELETE` | `/admin/retry-generate-token-web` | `Admin/TokenController@retry_credit_token_web` | Authenticate, Blockaccess, PreventBackHistory | Retry credit token web |
| `GET` | `/admin/retry-token-transactions` | `Admin/TokenController@retry_token_transactions_index` | Authenticate, Blockaccess, PreventBackHistory | List Retry token transactions |
| `GET` | `/admin/search-credit-token` | `Admin/TokenController@search_credit_token` | Authenticate, Blockaccess, PreventBackHistory | Search credit token |
| `GET` | `/admin/search-postpaid-token` | `Admin/TokenController@search_postpaid_token` | Authenticate, Blockaccess, PreventBackHistory | Search postpaid token |
| `GET` | `/admin/tamper-token` | `Admin/TokenController@tamper_index` | Authenticate, Blockaccess, PreventBackHistory | List Tamper |
| `GET|POST` | `/admin/validate-clear-credit-meter` | `Admin/TokenController@validate_clear_credit_meter` | Authenticate, Blockaccess, PreventBackHistory | Validate clear credit meter |
| `GET|POST` | `/admin/validate-compensation-meter` | `Admin/TokenController@validate_compensation_meter` | Authenticate, Blockaccess, PreventBackHistory | Validate compensation meter |
| `GET|POST` | `/admin/validate-kct-meter` | `Admin/TokenController@validate_kct_meter` | Authenticate, Blockaccess, PreventBackHistory | Validate kct meter |
| `GET|POST` | `/admin/validate-meter` | `Admin/TokenController@validate_meter` | Authenticate, Blockaccess, PreventBackHistory | Validate meter |
| `GET|POST` | `/admin/validate-tamper-meter` | `Admin/TokenController@validate_tamper_meter` | Authenticate, Blockaccess, PreventBackHistory | Validate tamper meter |
| `GET` | `/admin/view-logs` | `Admin/TokenController@view_logs` | Authenticate, Blockaccess, PreventBackHistory | View logs |

## Admin Reports and Bulk Uploads

Transaction/meter reports, searches, exports and bulk imports.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/bulk-save-meters` | `Admin/MeterImportController@bulk_save_meters` | Authenticate, Blockaccess, PreventBackHistory | Bulk save meters |
| `GET` | `/admin/bulk-upload-preview` | `Admin/MeterImportController@bulk_upload_preview` | Authenticate, Blockaccess, PreventBackHistory | Bulk upload preview |
| `GET` | `/admin/complete-payment` | `Transaction/TransactionController@complete_payment` | Authenticate, Blockaccess, PreventBackHistory | Complete payment |
| `GET` | `/admin/customer-bulk-upload` | `Estate/CustomerImportController@bulk_upload_preview` | Authenticate, Blockaccess, PreventBackHistory | Bulk upload preview |
| `GET` | `/admin/export-metertransactions` | `Admin/ExportControler@exportmetertransactions` | Authenticate, Blockaccess, PreventBackHistory | Exportmetertransactions |
| `GET` | `/admin/export-non-vended-customers` | `Admin/ExportControler@exportnonvendedcustomers` | Authenticate, Blockaccess, PreventBackHistory | Exportnonvendedcustomers |
| `GET` | `/admin/export-postpaid-tokens` | `TokenLedgerController@export` | Authenticate, Blockaccess, PreventBackHistory | Export postpaid token ledger |
| `GET` | `/admin/export-transactions` | `Admin/ExportControler@exporttransactions` | Authenticate, Blockaccess, PreventBackHistory | Exporttransactions |
| `GET` | `/admin/meter-transaction-report` | `Meter/MeterController@meter_transaction_report` | Authenticate, Blockaccess, PreventBackHistory | Meter transaction report |
| `GET` | `/admin/non-vended-customers-report` | `Meter/MeterController@non_vended_customers_report` | Authenticate, Blockaccess, PreventBackHistory | Non vended customers report |
| `GET` | `/admin/report-meters` | `Meter/MeterController@meter_report` | Authenticate, Blockaccess, PreventBackHistory | Meter report |
| `GET` | `/admin/report-postpaid-tokens` | `TokenLedgerController@index` | Authenticate, Blockaccess, PreventBackHistory | Postpaid token report |
| `GET` | `/admin/report-transaction` | `Transaction/TransactionController@transaction_reports` | Authenticate, Blockaccess, PreventBackHistory | Transaction reports |
| `POST` | `/admin/search-non-vended-customers` | `Meter/MeterController@search_non_vended_customers` | Authenticate, Blockaccess, PreventBackHistory | Search non vended customers |
| `GET` | `/admin/search-non-vended-customers-report` | `Meter/MeterController@search_non_vended_customers_report` | Authenticate, Blockaccess, PreventBackHistory | Search non vended customers report |
| `GET` | `/admin/search-postpaid-token-report` | `TokenLedgerController@search` | Authenticate, Blockaccess, PreventBackHistory | Search postpaid token report |
| `GET` | `/admin/search-transactions` | `Transaction/TransactionController@search_transactions` | Authenticate, Blockaccess, PreventBackHistory | Search transactions |
| `POST` | `/admin/search-trx` | `Transaction/TransactionController@search_trx` | Authenticate, Blockaccess, PreventBackHistory | Search trx |
| `POST` | `/admin/search-utility-trx` | `Transaction/TransactionController@search_utility_trx` | Authenticate, Blockaccess, PreventBackHistory | Search utility trx |
| `GET` | `/admin/uncomplete-payment` | `Transaction/TransactionController@uncomplete_payment` | Authenticate, Blockaccess, PreventBackHistory | Uncomplete payment |

## Admin POS

POS merchant management.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/admin/add-merchant` | `PosController@add_merchant` | Authenticate, Blockaccess, PreventBackHistory | Add merchant |
| `GET` | `/admin/delete-merchant` | `PosController@delete_merchant` | Authenticate, Blockaccess, PreventBackHistory | Delete merchant |
| `GET` | `/admin/new-merchant` | `PosController@new_merchant` | Authenticate, Blockaccess, PreventBackHistory | New merchant |
| `GET` | `/admin/pos-index` | `PosController@index` | Authenticate, Blockaccess, PreventBackHistory | Index |

## Admin Audit

Tariff, utility and general audit reports.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/admin/general_audit` | `AuditlogController@general_audit` | Authenticate, Blockaccess, PreventBackHistory | General audit report |

## Framework Passport Sanctum Ignition

Package-provided routes; not part of the business API.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `POST` | `/_ignition/execute-solution` | `Spatie\LaravelIgnition\Http\Controllers\ExecuteSolutionController` | Spatie\LaravelIgnition\Http\Middleware\RunnableSolutionsEnabled | Closure |
| `GET` | `/_ignition/health-check` | `Spatie\LaravelIgnition\Http\Controllers\HealthCheckController` | Spatie\LaravelIgnition\Http\Middleware\RunnableSolutionsEnabled | Closure |
| `POST` | `/_ignition/update-config` | `Spatie\LaravelIgnition\Http\Controllers\UpdateConfigController` | Spatie\LaravelIgnition\Http\Middleware\RunnableSolutionsEnabled | Closure |
| `GET` | `/oauth/authorize` | `Laravel/Passport/Http/Controllers/AuthorizationController@authorize` | public | Authorize |
| `POST` | `/oauth/authorize` | `Laravel/Passport/Http/Controllers/ApproveAuthorizationController@approve` | Authenticate:web | Approve |
| `DELETE` | `/oauth/authorize` | `Laravel/Passport/Http/Controllers/DenyAuthorizationController@deny` | Authenticate:web | Deny |
| `GET` | `/oauth/clients` | `Laravel/Passport/Http/Controllers/ClientController@forUser` | Authenticate:web | ForUser |
| `POST` | `/oauth/clients` | `Laravel/Passport/Http/Controllers/ClientController@store` | Authenticate:web | Store |
| `PUT` | `/oauth/clients/{client_id}` | `Laravel/Passport/Http/Controllers/ClientController@update` | Authenticate:web | Update |
| `DELETE` | `/oauth/clients/{client_id}` | `Laravel/Passport/Http/Controllers/ClientController@destroy` | Authenticate:web | Destroy |
| `GET` | `/oauth/personal-access-tokens` | `Laravel/Passport/Http/Controllers/PersonalAccessTokenController@forUser` | Authenticate:web | ForUser |
| `POST` | `/oauth/personal-access-tokens` | `Laravel/Passport/Http/Controllers/PersonalAccessTokenController@store` | Authenticate:web | Store |
| `DELETE` | `/oauth/personal-access-tokens/{token_id}` | `Laravel/Passport/Http/Controllers/PersonalAccessTokenController@destroy` | Authenticate:web | Destroy |
| `GET` | `/oauth/scopes` | `Laravel/Passport/Http/Controllers/ScopeController@all` | Authenticate:web | All |
| `POST` | `/oauth/token` | `Laravel/Passport/Http/Controllers/AccessTokenController@issueToken` | Routing\Middleware\ThrottleRequests | IssueToken |
| `POST` | `/oauth/token/refresh` | `Laravel/Passport/Http/Controllers/TransientTokenController@refresh` | Authenticate:web | Refresh |
| `GET` | `/oauth/tokens` | `Laravel/Passport/Http/Controllers/AuthorizedAccessTokenController@forUser` | Authenticate:web | ForUser |
| `DELETE` | `/oauth/tokens/{token_id}` | `Laravel/Passport/Http/Controllers/AuthorizedAccessTokenController@destroy` | Authenticate:web | Destroy |
| `GET` | `/sanctum/csrf-cookie` | `Laravel/Sanctum/Http/Controllers/CsrfCookieController@show` | public | Show |

## Other

Routes without a module grouping.

| Method | URI | Handler | Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/` | `Closure` | public | Closure |
