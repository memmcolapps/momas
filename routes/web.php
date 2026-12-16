<?php

use App\Exports\CustomerExport;
use App\Exports\Meter\Export;
use App\Exports\MeterExport;
use App\Exports\UtilitiesPaymentsExport;;
use App\Http\Controllers\AccessToken\AccessTokenConroller;
use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BeneficiaryController;
use App\Http\Controllers\Admin\CustomerImportController;
use App\Http\Controllers\Admin\DashboardContoller;
use App\Http\Controllers\Admin\EstateController;
use App\Http\Controllers\Admin\ExportControler;
use App\Http\Controllers\Admin\MarketerController;
use App\Http\Controllers\Admin\MeterImportController;
use App\Http\Controllers\Admin\TariffController;
use App\Http\Controllers\Admin\TokenController;
use App\Http\Controllers\AuditlogController;
use App\Http\Controllers\Estate\CustomerImportController as EstateCustomerImportController;
use App\Http\Controllers\Estate\EstateServiceController;
use App\Http\Controllers\Estate\LoggedIssueController;
use App\Http\Controllers\Meter\MeterController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\TokenLedgerController;
use App\Http\Controllers\Transaction\TransactionController;
use App\Http\Controllers\Transformer\TransformerController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;




Route::get('/export-utilities', function (Illuminate\Http\Request $request) {
    $userId = $request->input('user_id');
    $estateId = $request->input('estate_id');

    return Excel::download(new UtilitiesPaymentsExport($userId, $estateId), 'utilities.xlsx');
});

Route::get('/export-customers', function (Illuminate\Http\Request $request) {
    $userId = $request->input('user_id');
    $estateId = $request->input('estate_id');

    return Excel::download(new CustomerExport($estateId), 'Customers.xlsx');
});


Route::get('/export-meters', function () {
    $userId = request()->get('user_id');
    $estateId = request()->get('estate_id');

    return Excel::download(new MeterExport($userId, $estateId), 'meters.xlsx');
});

Route::get('/fetch-tariff', [MeterController::class, 'fetchTariff']);


Route::get('/clear', function(){
    // \Illuminate\Support\Facades\Artisan::call('optimize:clear');
});


Route::get('/get-tariffs/{estate_id}', function ($estate_id) {
    $tariffs = App\Models\TarrifState::where('estate_id', $estate_id)->get(['amount', 'tariff_id']);
    return response()->json($tariffs);
});

Route::get('enkpay-payment', [TransactionController::class, 'enkpay_payment_verify']);


Route::any('verify2fa', [AuthController::class, 'verify2fa']);
Route::any('verify2fa-code', [AuthController::class, 'verify2fa_view']);
Route::any('resolve-account', [DashboardContoller::class, 'resolve_account']);



Route::get('onboarding', [DashboardContoller::class, 'onboarding_estate']);
Route::post('estate-onboarding', [DashboardContoller::class, 'register_now']);
Route::get('onboarding-pending', [DashboardContoller::class, 'pending_onboarding']);



Route::get('/', function () {
    return app(AuthController::class)->admin_login(request());
});


Route::post('login-now', [AuthController::class, 'login_now']);
Route::any('logout', [AuthController::class, 'log_out']);
Route::post('verify-code', [AuthController::class, 'verify_code']);
Route::get('resend_email_code', [AuthController::class, 'resend_email_code']);


Route::get('/search-meters', [MeterController::class, 'searchMeters']);
Route::get('/search-meter', [MeterController::class, 'searchMeter']);



Route::any('pay-flutter', [TransactionController::class, 'flutter_payment']);
Route::any('payment-check', [TransactionController::class, 'flutter_verify']);
Route::any('paystack-check', [TransactionController::class, 'paystack_verify']);
Route::any('payment-check', [TransactionController::class, 'paystack_verify']);
Route::any('payment', [TokenController::class, 'payment'])->middleware('auth');
Route::any('fund_wallet', [TransactionController::class, 'fund_wallet'])->middleware('auth');


Route::any('set-2fa', [AuthController::class, 'set_2fa']);
Route::any('code', [AuthController::class, 'code']);
Route::any('auth_login', [AuthController::class, 'login.blade.php']);
Route::any('resend_code', [AuthController::class, 'resend_code']);
Route::any('verify_code', [AuthController::class, 'verify_code']);
Route::get('code', [AuthController::class, 'code']);
Route::get('auth-code', [AuthController::class, 'auth_code']);
Route::get('forget-password', [AuthController::class, 'forgot_password']);
Route::post('email-forget-password', [AuthController::class, 'email_forgot_password']);
Route::get('resetpassword', [AuthController::class, 'reset_password']);
Route::post('resetpasswordnow', [AuthController::class, 'reset_password_now']);
Route::get('verifyemail', [AuthController::class, 'verifyemail']);
Route::get('auth-code', [AuthController::class, 'auth_code']);




Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'blockaccess', 'prevent-back-history']], function () {

    Route::get('onboarding-email', [DashboardContoller::class, 'onboarding_email']);
    Route::post('setup_paystack', [DashboardContoller::class, 'setup_paystack']);

    Route::get('pay-utility', [DashboardContoller::class, 'pay_utility']);
    Route::get('unpay-utility', [DashboardContoller::class, 'unpay_utility']);




    Route::post('import-users', [CustomerImportController::class, 'import'])->name('customers.import');
    Route::post('import-meters', [MeterImportController::class, 'import'])->name('meters.import');


    Route::get('admin-dashboard', [DashboardContoller::class, 'index']);
    Route::get('users-list', [DashboardContoller::class, 'list_users']);
    Route::get('customers', [DashboardContoller::class, 'list_customers']);
    Route::get('filter-customer', [DashboardContoller::class, 'filter_customers']);
    Route::get('search-unassigned-meters', [DashboardContoller::class, 'searchUnassignedMeters']);




    Route::get('user-activate', [DashboardContoller::class, 'user_activate']);
    Route::get('user-deactivate', [DashboardContoller::class, 'user_deactivate']);


    Route::get('new-user', [DashboardContoller::class, 'new_user']);
    Route::get('new-customer', [DashboardContoller::class, 'new_customer']);
    Route::post('add-new-user', [DashboardContoller::class, 'add_new_user']);
    Route::post('add-new-customer', [DashboardContoller::class, 'add_new_customer']);
    Route::get('get-unassigned-meters', [DashboardContoller::class, 'get_unassigned_meters']);

    Route::get('user-delete', [DashboardContoller::class, 'delete_user']);
    Route::get('view-user', [DashboardContoller::class, 'view_user']);
    Route::post('update-user', [DashboardContoller::class, 'update_user']);
    Route::post('update_user_email', [DashboardContoller::class, 'update_user_email']);
    Route::get('send-token-email', [DashboardContoller::class, 'send_token_email']);
    Route::post('update-passsword-now', [DashboardContoller::class, 'update_password_now']);
    Route::get('update_passsword_view', [DashboardContoller::class, 'update_password_view']);




    //Estates
    Route::get('estate', [EstateController::class, 'estate_index']);
    Route::get('new-estate', [EstateController::class, 'estate_new']);
    Route::post('estate-store', [EstateController::class, 'estate_store']);
    Route::post('estate-update-tariff', [EstateController::class, 'estate_update_tariff']);
    Route::get('view-estate', [EstateController::class, 'estate_view']);
    Route::post('estate-update-info', [EstateController::class, 'estate_update']);
    Route::post('estate-update-utilities', [EstateController::class, 'estate_update_utilities']);
    Route::post('customer-store-utility', [EstateController::class, 'customer_store_utility']);
    Route::post('customer-debt-payment', [DashboardContoller::class, 'customer_debt_payment']);
    Route::post('estate-feature-update', [EstateController::class, 'estate_feature_update']);
    Route::post('feature-update', [EstateController::class, 'feature_update']);
    Route::post('update-duration', [EstateController::class, 'update_duration']);
    Route::get('estate-service', [EstateServiceController::class, 'index']);
    Route::get('new-service', [EstateServiceController::class, 'create_service']);
    Route::get('view-service', [EstateServiceController::class, 'view_service']);
    Route::post('add-new-service-list', [EstateServiceController::class, 'add_new_service']);
    Route::post('service-update', [EstateServiceController::class, 'service_update']);
    Route::get('delete-comment', [EstateServiceController::class, 'delete_comment']);
    Route::get('service-delete', [EstateServiceController::class, 'delete_service']);
    Route::get('service-deactivate', [EstateServiceController::class, 'deactivate_service']);
    Route::get('service-activate', [EstateServiceController::class, 'activate_service']);
    Route::post('estate-update-vat', [EstateServiceController::class, 'estate_update_vat']);
    Route::post('estate-update-minpur', [EstateServiceController::class, 'estate_update_minpur']);
    Route::post('estate-update-fee-accumulation', [EstateServiceController::class, 'estate_update_fee_accumulation']);
    Route::post('estate-update-transaction-fee', [EstateServiceController::class, 'estate_update_transaction_fee']);
    Route::post('estate-update-payment-gateways', [EstateServiceController::class, 'estate_update_payment_gateways']);

    // Logged & Resolved Issues for Estate Admin
    Route::get('logged-issues', [LoggedIssueController::class, 'index'])->name('issues.index');
    Route::get('resolved-issues', [LoggedIssueController::class, 'resolved'])->name('issues.resolved');
    Route::post('store-issue', [LoggedIssueController::class, 'store'])->name('issues.store');
    Route::get('view-issue', [LoggedIssueController::class, 'show'])->name('issues.show');
    Route::post('select-issue-resolver', [LoggedIssueController::class, 'selectForResolution'])->name('issues.selectResolver');
    Route::post('update-issue-status', [LoggedIssueController::class, 'updateStatus'])->name('issues.updateStatus');
    Route::get('delete-issue', [LoggedIssueController::class, 'destroy'])->name('issues.destroy');

    // Alerts
    Route::get('alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::get('new-alert', [AlertController::class, 'create'])->name('alerts.create');
    Route::get('search-alert-customers', [AlertController::class, 'searchCustomers'])->name('alerts.customers.search');
    Route::post('alert-store', [AlertController::class, 'store'])->name('alerts.store');
    Route::get('alert-stats', [AlertController::class, 'stats'])->name('alerts.stats');
    Route::get('view-alert', [AlertController::class, 'show'])->name('alerts.show');




    //Beneficiaries
    Route::get('beneficiary', [BeneficiaryController::class, 'beneficiary_index']);
    Route::get('new-beneficiary', [BeneficiaryController::class, 'beneficiary_new']);
    Route::post('beneficiary-store', [BeneficiaryController::class, 'beneficiary_store']);
    Route::get('view-beneficiary', [BeneficiaryController::class, 'beneficiary_view']);
    Route::post('beneficiary-update', [BeneficiaryController::class, 'beneficiary_update']);
    Route::get('beneficiary-delete', [BeneficiaryController::class, 'beneficiary_delete']);
    Route::get('beneficiary-activate', [BeneficiaryController::class, 'beneficiary_activate']);
    Route::get('beneficiary-deactivate', [BeneficiaryController::class, 'beneficiary_deactivate']);

    //Marketers
    Route::get('marketer', [MarketerController::class, 'index']);
    Route::get('new-marketer', [MarketerController::class, 'create']);
    Route::post('marketer-store', [MarketerController::class, 'store']);
    Route::get('view-marketer', [MarketerController::class, 'fetch']);
    Route::post('marketer-update', [MarketerController::class, 'update']);
    Route::get('marketer-delete', [MarketerController::class, 'delete']);
    Route::post('marketer-attach-estate', [MarketerController::class, 'attachToEstate']);
    Route::post('marketer-detach-estate', [MarketerController::class, 'detachFromEstate']);








    //Access TOken
    Route::get('access-token', [AccessTokenConroller::class, 'index']);
    Route::get('token-delete', [AccessTokenConroller::class, 'delete_token']);
    Route::get('token-activate', [AccessTokenConroller::class, 'activate_token']);
    Route::get('token-deactivate', [AccessTokenConroller::class, 'deactivate_token']);


    Route::get('estate-delete', [EstateController::class, 'estate_delete']);


    Route::get('estate-activate', [EstateController::class, 'estate_activate']);
    Route::get('estate-deactivate', [EstateController::class, 'estate_deactivate']);


    //Organization
    Route::get('organization', [DashboardContoller::class, 'organization_index']);
    Route::get('new-organization', [DashboardContoller::class, 'organization_new']);
    Route::post('organization-store', [DashboardContoller::class, 'organization_store']);
    Route::get('view-organization', [DashboardContoller::class, 'organization_view']);
    Route::post('organization-update', [DashboardContoller::class, 'organization_update']);
    Route::get('organization-delete', [DashboardContoller::class, 'organization_delete']);
    Route::get("organization-deactivate", [DashboardContoller::class, "organization_deactivate"]);
    Route::get("organization-activate", [DashboardContoller::class, "organization_activate"]);
    Route::post('set-percentage', [DashboardContoller::class, 'set_percentage']);


    //Assets
    Route::get('asset', [AssetController::class, 'asset_index']);
    Route::get('new-asset', [AssetController::class, 'asset_new']);
    Route::post('asset-store', [AssetController::class, 'asset_store']);
    Route::get('view-asset', [AssetController::class, 'asset_view']);
    Route::post('asset-update', [AssetController::class, 'asset_update']);
    Route::get('asset-delete', [AssetController::class, 'asset_delete']);


    //utilities
    Route::get('utility', [DashboardContoller::class, 'utility_index']);
    Route::get('utility-store', [DashboardContoller::class, 'utility_store']);
    Route::get('utility-update', [DashboardContoller::class, 'utility_update']);
    Route::get('utility-delete', [DashboardContoller::class, 'utility_delete']);


    Route::get('meter-list', [MeterController::class, 'list_meter']);
    Route::match(['get', 'post'],'filter-meter', [MeterController::class, 'filter_by_estate']);
    Route::post('update-meter-info', [MeterController::class, 'update_meter_info']);
    Route::post('migrate-meter-estate', [MeterController::class, 'migrate_meter_estate']);
    Route::post('update-meter', [MeterController::class, 'update_meter']);
    Route::get('new-meter', [MeterController::class, 'new_meter']);
    Route::post('add-new-meter', [MeterController::class, 'add_new_meter']);
    Route::get('meter-delete', [MeterController::class, 'delete_meter']);
    Route::get('edit-delete', [MeterController::class, 'delete_meter']);
    Route::get('view-meter', [MeterController::class, 'view_meter']);
    Route::get('get-estate-tariffs', [MeterController::class, 'get_estate_tariff']);


    Route::get('meter-activate', [MeterController::class, 'meter_activate']);
    Route::get('meter-deactivate', [MeterController::class, 'meter_deactivate']);
    Route::get('meter-block', [MeterController::class, 'meter_block']);
    Route::get('meter-unblock', [MeterController::class, 'meter_unblock']);


    Route::get('transformer-list', [TransformerController::class, 'list_transformer']);
    Route::get('new-transformer', [TransformerController::class, 'new_transformer']);
    Route::get('view-transformer', [TransformerController::class, 'view_transformer']);
    Route::post('add-new-transformer', [TransformerController::class, 'add_new_transformer']);
    Route::post('update-transformer', [TransformerController::class, 'update_transformer']);
    Route::get('transformer-delete', [TransformerController::class, 'delete_transformer']);
    Route::get("transformer-deactivate", [TransformerController::class, "transformer_deactivate"]);
    Route::get("transformer-activate", [TransformerController::class, "transformer_activate"]);


    Route::get('settings', [DashboardContoller::class, 'settings']);
    Route::post('features', [DashboardContoller::class, 'update_feat']);
    Route::post('payment-keys', [DashboardContoller::class, 'update_pay']);
    Route::post('admin-fee-update', [DashboardContoller::class, 'admin_fee_update']);
    Route::post('support-set', [DashboardContoller::class, 'support_set']);
    Route::post('config-values-update', [DashboardContoller::class, 'update_config_values']);
    Route::get('update-utility', [DashboardContoller::class, 'update_utility']);
    Route::get('delete-utility', [DashboardContoller::class, 'delete_utility']);
    Route::get('delete-customer-utility', [DashboardContoller::class, 'detach_customer_utility']);
    Route::post('clear-utility-payment-by-estate', [DashboardContoller::class, 'clearUtilityPaymentByEstate']);
    Route::post('clear-single-utility-payment', [DashboardContoller::class, 'clearSingleUtilityPayment']);
    Route::post('edit-utility-payment', [DashboardContoller::class, 'editUtilityPayment']);


    Route::get('tariff-list', [TariffController::class, 'tariff_list']);
    Route::get('new-tariff', [TariffController::class, 'new_tariff']);
    Route::any('add-new-Tariff', [TariffController::class, 'add_new_Tariff']);

    Route::post('add_new_state_Tariff', [TariffController::class, 'add_new_state_Tariff']);


    Route::get('delete-tariff', [TariffController::class, 'delete_tariff']);
    Route::get('tariff-delete', [TariffController::class, 'delete_tariff']);
    Route::get('view-tariff', [TariffController::class, 'view_tariff']);
    Route::post('update-the-tariff', [TariffController::class, 'update_the_tariff']);
    Route::post('update-tariffstate', [TariffController::class, 'update_tariffstate']);
    Route::post('update-tariff-index', [TariffController::class, 'update_tariff_index']);
    Route::get("tariff-deactivate", [TariffController::class, "tariff_deactivate"]);
    Route::get("tariff-activate", [TariffController::class, "tariff_activate"]);


    Route::post('update-nepa', [TariffController::class, 'update_nepa']);
    Route::post('update-gen', [TariffController::class, 'update_gen']);

    Route::get('detach-gen-tariff', [TariffController::class, 'detach_gen_tariff']);
    Route::get('detach-nepa-tariff', [TariffController::class, 'detach_nepa_tariff']);





    //Meter token
    Route::post('generate-kct-token', [MeterController::class, 'kct_token']);
    Route::post('generate-token', [MeterController::class, 'generate_meter_token']);
    Route::get('detach-meter', [MeterController::class, 'detach_meter']);
    Route::get('fetch-meter-tariffs', [MeterController::class, 'fetchMeterTariffs']);






    //REPORT
    Route::get('report-transaction', [TransactionController::class, 'transaction_reports']);
    Route::get('report-meters', [MeterController::class, 'meter_report']);
    Route::get('meter-transaction-report', [MeterController::class, 'meter_transaction_report']);
    Route::get('report-postpaid-tokens', [TokenLedgerController::class, 'index'])->name('report.postpaid-tokens');
    Route::get('search-postpaid-token-report', [TokenLedgerController::class, 'search'])->name('report.postpaid-tokens.search');
    Route::get('export-postpaid-tokens', [TokenLedgerController::class, 'export'])->name('export.postpaid-tokens');
    Route::get('export-metertransactions', [ExportControler::class, 'exportmetertransactions']);
    Route::get('non-vended-customers-report', [MeterController::class, 'non_vended_customers_report']);
    Route::get('search-non-vended-customers-report', [MeterController::class, 'search_non_vended_customers_report']);
    Route::post('search-non-vended-customers', [MeterController::class, 'search_non_vended_customers']);
    Route::get('export-non-vended-customers', [ExportControler::class, 'exportnonvendedcustomers']);
    Route::get('export-transactions', [ExportControler::class, 'exporttransactions']);
    Route::get('export-meters', [ExportControler::class, 'exportmeters'])->name('export.meters');
    Route::get('bulk-upload-preview', [MeterImportController::class, 'bulk_upload_preview']);
    Route::post('bulk-save-meters', [MeterImportController::class, 'bulk_save_meters']);

    // Customer bulk upload routes (Estate Admin)
    Route::get('customer-bulk-upload', [EstateCustomerImportController::class, 'bulk_upload_preview']);
    Route::get('estate/get-existing-customers', [EstateCustomerImportController::class, 'get_existing_customers']);
    Route::get('estate/get-available-meters', [EstateCustomerImportController::class, 'get_available_meters']);
    Route::get('estate/get-assigned-meters', [EstateCustomerImportController::class, 'get_assigned_meters']);
    Route::post('estate/bulk-save-customers', [EstateCustomerImportController::class, 'bulk_save_customers']);

    Route::get('search-meter-trx', [MeterController::class, 'search_meter_transactions_report']);
    Route::get('search-transactions', [TransactionController::class, 'search_transactions']);
    Route::post('search-meter-transactions', [MeterController::class, 'search_meter_transactions']);
    Route::post('search-trx', [TransactionController::class, 'search_trx']);
    Route::post('search-utility-trx', [TransactionController::class, 'search_utility_trx']);
    Route::get('utility-payment', [TransactionController::class, 'utility_payment']);
    Route::get('uncomplete-payment', [TransactionController::class, 'uncomplete_payment']);
    Route::get('complete-payment', [TransactionController::class, 'complete_payment']);
    Route::match(['get', 'post'], 'enkpay-payment', [TransactionController::class, 'enkpay_payment']);
    Route::post('enkpay-payment-trx', [TransactionController::class, 'search_enkpay_trx']);



    //token
    Route::get('credit-token', [TokenController::class, 'credit_token_index']);
    Route::get('emergency-token', [MeterController::class, 'emergency_token_index']);
    Route::get('search-credit-token', [TokenController::class, 'search_credit_token']);
    Route::get('compensation-token', [TokenController::class, 'compensation_index']);
    Route::get('tamper-token', [TokenController::class, 'tamper_index']);
    Route::get('kct-token', [TokenController::class, 'kct_token_index']);
    Route::get('clear-credit-token', [TokenController::class, 'clear_credit_token_index']);

    Route::match(['GET', 'POST'], 'validate-meter', [TokenController::class, 'validate_meter']);
    Route::match(['GET', 'POST'], 'validate-kct-meter', [TokenController::class, 'validate_kct_meter']);
    Route::get('check-meter-dual-tariff', [TokenController::class, 'check_meter_dual_tariff']);
    Route::match(['GET', 'POST'], 'validate-tamper-meter', [TokenController::class, 'validate_tamper_meter']);
    Route::match(['GET', 'POST'], 'validate-compensation-meter', [TokenController::class, 'validate_compensation_meter']);
    Route::match(['GET', 'POST'], 'validate-clear-credit-meter', [TokenController::class, 'validate_clear_credit_meter']);

    Route::post('generate-credit-meter-token', [TokenController::class, 'generate_credit_meter_token']);
    Route::post('generate-compensation-meter-token', [TokenController::class, 'generate_compensation_meter_token']);
    Route::post('generate-tamper-meter-token', [TokenController::class, 'generate_tamper_meter_token']);
    Route::post('generate-kctclear-token', [TokenController::class, 'generate_kctclear_token']);
    Route::post('generate-clear-credit-meter-token', [TokenController::class, 'generate_clear_credit_meter_token']);
    Route::post('emergency-meter-token', [MeterController::class, 'getEmergencyToken']);

    //postpaid token
    Route::get('postpaid-token', [TokenController::class, 'postpaid_token_index']);
    Route::get('search-postpaid-token', [TokenController::class, 'search_postpaid_token']);
    Route::match(['GET', 'POST'], 'postpaid-validate-meter', [TokenController::class, 'postpaid_validate_meter']);
    Route::post('postpaid-generate-token', [TokenController::class, 'postpaid_generate_token']);

    //postpaid accumulation payment
    Route::get('postpaid-accumulation-due/{estate}', [TokenController::class, 'accumulation_due'])->name('postpaid.accumulation-due');
    Route::post('postpaid-accumulation-pay', [TokenController::class, 'init_accumulation_payment'])->name('postpaid.accumulation-pay');
    Route::get('postpaid-accumulation-callback', [TokenController::class, 'accumulation_callback'])->name('postpaid.accumulation-callback');
    Route::post('postpaid-accumulation-clear', [TokenController::class, 'clear_accumulation'])->name('postpaid.accumulation-clear');
    Route::post('postpaid-accumulation-clear-partial', [TokenController::class, 'clear_accumulation_partial'])->name('postpaid.accumulation-clear-partial');


    Route::any('paystack-check-web', [TokenController::class, 'paystack_verify_web']);
    Route::any('paystack-check-kct', [TokenController::class, 'paystack_verify_kct']);
    Route::any('paystack-check-web-tamper', [TokenController::class, 'paystack_verify_web_tamper']);
    Route::any('flutter-verify-tamper', [TokenController::class, 'flutter_verify_web_tamper']);
    Route::any('flutter-verify-kct', [TokenController::class, 'flutter_verify_kct']);
    Route::any('pay-flutter-web', [TokenController::class, 'flutter_verify_web']);
    Route::any('paystack-clear-credit', [TokenController::class, 'paystack_clear_credit']);
    Route::any('flutter-verify-clear-credit', [TokenController::class, 'flutter_verify_clear_credit']);
    Route::any('remita-check-web', [TokenController::class, 'remita_verify_web']);
    Route::any('remita-check-kct', [TokenController::class, 'remita_verify_kct']);
    Route::any('remita-check-web-tamper', [TokenController::class, 'remita_verify_web_tamper']);
    Route::any('remita-clear-credit', [TokenController::class, 'remita_clear_credit']);
    Route::get('pay-remita', [TokenController::class, 'remita_pay'])->name('remita.pay');
    Route::any('remita-payment-result', [TokenController::class, 'remita_payment_result'])->name('remita.result');
    Route::any('enkpay-payment', [TransactionController::class, 'enkpay_payment']);

    Route::any('recepit', [TokenController::class, 'recepit']);
    Route::any('retry-generate-tamper-token', [TokenController::class, 'retry_generate_tamper_token']);
    Route::any('retry-generate-credit-token', [TokenController::class, 'retry_generate_credit_token']);
    Route::any('retry-generate-kct-token', [TokenController::class, 'retry_generate_kct_token']);
    Route::any('retry-generate-clear-credit-token', [TokenController::class, 'retry_generate_clear_credit_token']);
    Route::get('retry-token-transactions', [TokenController::class, 'retry_token_transactions_index']);
    Route::any('retry-generate-token-web', [TokenController::class, 'retry_credit_token_web']);
    Route::get('view-logs', [TokenController::class, 'view_logs']);

    Route::get('retry-generate-token', [TokenController::class, 'retry_generate_credit_token']);

    Route::post('add-new-tariffstate', [TariffController::class, 'add_state_tariff']);
    Route::post('update-tariffstate', [TariffController::class, 'update_tariffstate']);

    //POS

    Route::get('pos-index', [PosController::class, 'index']);
    Route::get('new-merchant', [PosController::class, 'new_merchant']);
    Route::post('add-merchant', [PosController::class, 'add_merchant']);
    Route::get('delete-merchant', [PosController::class, 'delete_merchant']);



    //Audit
    Route::get('tariff_audit', [AuditlogController::class, 'tariff_audit']);
    Route::get('utility_pay_audit', [AuditlogController::class, 'utility_payment_audit']);
    Route::get('general_audit', [AuditlogController::class, 'general_audit']);


















});


// test middleware
Route::get('/test_middleware', function () {
    return "2FA middleware work!";
})->middleware(['auth', '2fa']);




