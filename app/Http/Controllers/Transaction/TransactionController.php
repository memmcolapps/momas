<?php

namespace App\Http\Controllers\Transaction;

use App\Constants\Feature;
use App\Constants\ServiceTypeConstants;
use App\Contracts\PaymentServiceInterface;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessPaystackWebhook;
use App\Models\CreditToken;
use App\Models\Estate;
use App\Models\Logger;
use App\Models\Meter;
use App\Models\MeterToken;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UtilitiesPayment;
use App\Models\VirtualAccountTransaction;
use App\Services\FlutterwavePaymentService;
use App\Services\Audit;
use App\Services\PaystackPaymentService;
use App\Services\RemitaPaymentService;
use App\Services\RequestActionHandler;
use App\Services\StandardResponse;
use App\Services\UtilityManagementService;
use App\Support\RequestContext;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TransactionController extends Controller
{

    public function arrears(request $request)
    {
        try {
            $arrearsData = get_user_arrears(Auth::id(), 'all');

            $other_trx = [
                $arrearsData['utility'],
                $arrearsData['admin_fee'],
            ];

            return response()->json([
                'status' => true,
                'data' => $other_trx,
                'all_history' => $arrearsData['all_history'],
            ]);
        } catch (Exception $e) {
            return StandardResponse::error(code: 500, message: 'An error occurred', debug: [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }
    }


    public function utilitiesBreakdown(Request $request)
    {
        try {
            $auth_user = Auth::user();

            $validator = Validator::make($request->all(), [
                'amount' => 'nullable|numeric|min:1',
                'type' => 'required|string|in:utilities,admin_fee',
                'estate_id' => 'nullable|integer|exists:estates,id',
            ]);

            if ($validator->fails()) {
                return StandardResponse::error(code: 422, message: 'Validation error', data: [
                    'validation_error' => $validator->errors(),
                ]);
            }

            $estate_id = $request->input('estate_id', $auth_user->estate_id);

            $amount = $request->input('amount');

            $breakdown = (new UtilityManagementService())->calculateUtilitiesBreakdownByAmount(
                $auth_user->id,
                (int) $estate_id,
                $amount !== null ? (float) $amount : null,
                (string) $request->type,
            );

            $arrearsAmount = (string) round(array_sum(array_column($breakdown['arrears'], 'amount')), 2);
            $breakdown['amount'] = (string) round($breakdown['remaining'] + $arrearsAmount, 2);
            $breakdown['arrears_type'] = $request->type;

            return StandardResponse::success(code: 200, message: 'Utilities breakdown calculated', data: $breakdown);
        } catch (Exception $e) {
            return StandardResponse::error(code: 500, message: 'An error occurred', debug: [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }
    }


    /**
     * All payment endpoints must explicitly validate request intent (type) and reject undefined flows.
     * update status to 2 for all or single arrears payment for consistency.
     */
    public function pay_arrears(request $request)
    {
        try{
            $validator = Validator::make($request->all(), [
                // 'id' => 'required|integer|exists:utilities_payments,id',
                'ref' => 'required|string|exists:transactions,trx_id',
                'service_type' => 'required|string|in:admin_fee,utilities'
            ]);

            if ($validator->fails()) {
                return StandardResponse::error(code: 422, message: 'Valiation error', data: [
                    'validation_error' => $validator->errors(),
                ]);
            }

            $user = Auth::user();
            $type = $request->service_type;


            $trx = Transaction::where('trx_id', $request->ref)
                ->where('user_id', $user->id)
                ->first();

            if (! $trx) {

                // Log here
                return StandardResponse::error(404, 'Resource not found Invalid Transaction ID');
            }

            if ($trx->status === 2) {

                // Log here
                return StandardResponse::error(404, 'The transaction has been completed please start a new transaction');
            }

            if ($trx->status === 1) {

                // Log here
                return StandardResponse::error(404, 'The transaction failed please try again');
            }




            $payment_engine = app()->makeWith(PaymentServiceInterface::class, [ 'provider' => $trx->pay_type ]);
            $verify_result = $payment_engine->verifyTransaction($request->ref);
            Logger::info('Paystack verify response pay_arrears', ['response' => $verify_result]);

            if (!$verify_result['status']) {

                // Log here
                return StandardResponse::error(code: 401, message: 'Transaction failed please make payment again');
            }


            DB::beginTransaction();

            handle_pay_arrears($trx->trx_id, $user->id, $type);


            $trx->service_type = $request->service_type;
            $trx->service = "Arrears";
            $trx->status = 2;
            $trx->updated_at = Carbon::now();
            $trx->save();

            $message = "Arrears Payment Completed";

            DB::commit();
            $arrears = UtilitiesPayment::where('user_id', Auth::id())->get();
            return StandardResponse::success(code: 201, message: $message, data: [
                'data' => $arrears
            ]);
        } catch (Exception $e) {
            DB::rollBack();

            return StandardResponse::error(code: 500, message: 'An error occurred', debug: [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }

        // if ($request->type === "single") {
        //     UtilitiesPayment::where('user_id', Auth::id())->where('id', $request->id)->update(['status' => 1]);
        //     Transaction::where('trx_id', $request->ref)->update(['service_type' => "Arrears Payment", 'service' => "Arrears", 'status' => 2]);

        //     $message = "Arrears Payment Completed";
        //     return success($message);
        // }


        // if ($request->type === "all") {
        //     UtilitiesPayment::where('user_id', Auth::id())->update(['status' => 2]);
        //     Transaction::where('trx_id', $request->ref)->update(['service_type' => "Arrears Payment", 'service' => "Arrears", 'status' => 2]);

        //     $message = "Arrears Payment Completed";
        //     return success($message);
        // }


        // UtilitiesPayment::where('user_id', Auth::id())->get();
        // return response()->json([
        //     'status' => true,
        //     'data' => $get_trx
        // ]);
    }


    public function flutter_payment(request $request)
    {
        $message = "flutterwave = " . json_encode($request->all());
        // send_notification($message);

        $fl = Setting::where('id', 1)->first();
        $secretKey = $fl->flutterwave_secret;
        $transactionId = $request->transaction_id;

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.flutterwave.com/v3/transactions/$transactionId/verify",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer $secretKey",
                "Cache-Control: no-cache",
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);
        $status = $var->status ?? null;

        if ($status == 'success') {
            Transaction::where('trx_id', $request->tx_ref)->update(['status' => 2]);
            $ref = Transaction::where('trx_id', $request->tx_ref)->first()->trx_id;
            $url = url('') . "/payment?ref=$request->tx_ref&status=success";
            return redirect($url);
        } else {
            $ref = Transaction::where('trx_id', $var->data->metadata->ref)->first()->trx_id;
            $url = url('') . "/payment?ref=$request->tx_ref&status=failure";
            return redirect($url);
        }

    }


    public function make_payment(request $request)
    {
        try {

            $email = Auth::user()->email;
            $phone = Auth::user()->phone ?? "012345678";
            $request_meta = $request->metadata ?? [];
            $auth_user = Auth::user();

            if ($request->service_type == 'utilities') {
                app(RequestContext::class)->put('payment_purpose', 'utilities');
            }

            // if ($request->pay_type == 'flutterwave') {
            //     $trx_id = "TRXFLW" . random_int(0000000, 9999999);
            //     $fl = Setting::where('id', 1)->first();
            //     $secretKey = $fl->flutterwave_secret;
            //     $fpublic = $fl->flutterwave_public;
            //     $url = url('');

            //     $databody = array(
            //         'title' => 'Payment for services',
            //         'amount' => $request->amount,
            //         'currency' => 'NGN',
            //         'redirect_url' => $url . "/pay-flutter",
            //         'customer' => [
            //             'email' => $email,
            //             'phonenumber' => $phone,
            //             'name' => Auth::user()->first_name . " " . Auth::user()->last_name,
            //         ],
            //         'tx_ref' => $trx_id,

            //     );

            //     $body = json_encode($databody);
            //     $curl = curl_init();

            //     curl_setopt_array($curl, array(
            //         CURLOPT_URL => 'https://api.flutterwave.com/v3/payments',
            //         CURLOPT_RETURNTRANSFER => true,
            //         CURLOPT_ENCODING => '',
            //         CURLOPT_MAXREDIRS => 10,
            //         CURLOPT_TIMEOUT => 0,
            //         CURLOPT_FOLLOWLOCATION => true,
            //         CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            //         CURLOPT_CUSTOMREQUEST => 'POST',
            //         CURLOPT_POSTFIELDS => $body,
            //         CURLOPT_HTTPHEADER => array(
            //             'Accept: application/json',
            //             'Content-Type: application/json',
            //             'Authorization: Bearer ' . $secretKey,
            //         ),
            //     ));

            //     $var = curl_exec($curl);
            //     curl_close($curl);
            //     $var = json_decode($var);
            //     $status = $var->status ?? null;


            //     $trx = new Transaction();
            //     $trx->user_id = Auth::id();
            //     $trx->estate_id = Auth::user()->estate_id;
            //     $trx->pay_type = "flutterwave";
            //     $trx->service_type = $request->service;
            //     $trx->amount = $request->amount;
            //     $trx->trx_id = $trx_id;
            //     $trx->save();

            //     if ($status == "success") {
            //         return response()->json([
            //             'status' => true,
            //             'url' => $var->data->link
            //         ], 200);
            //     }


            // }


            if (in_array($request->pay_type, ['paystack', 'flutterwave', 'wallet'])) {

                $other_estate_id = null;

                $reciever_meterNo = $request->action_payload['reciever_meterNo'] ?? null;

                if (isset($reciever_meterNo) && isset($reciever_meterNo)) {
                    $other_estate_id = Meter::where('meterNo', $reciever_meterNo)->first()->estate_id;
                }

                $estate_id = Auth::user()->estate_id;
                $est = Estate::where('id', $other_estate_id ?? $estate_id)->first();


                if (! $est && $request->pay_type !== 'wallet') {
                    Logger::warning("User with email: {$email} passed has invalid estate id on db estate_id: {$estate_id} ---->>>> ". Carbon::now()->toIsoString());

                    return StandardResponse::error(500, 'User estate_id is invalid', []);
                }


                $email = strtolower(trim(Auth::user()->email));
                $now = Carbon::now();

                $provider_subaccount = match ($request->pay_type) {
                    'paystack' => $est->paystack_subaccount ?? null,
                    'flutterwave' => $est->flutterwave_subaccout ?? null,
                    default => null,
                };

                // dd($provider_subaccount);

                $sub_account = $request->service_type === 'admin_fee' ?
                    'ACCT_nd2zcvugcv5zfqp' : // MEMMCOL admin_fee subaccount
                    $provider_subaccount;

                if (! $sub_account && in_array($request->pay_type, ['paystack', 'flutterwave'])) {
                    Log::warning("User {$auth_user->id} transaction terminated due to absence of estate {$request->pay_type} subaccount id");

                    // dd($est->toArray());

                    return StandardResponse::error(
                        422,
                        "Transaction terminated due to absence of estate subaccount reach out to your estate admin"
                    );
                }


                $databody = [
                    "amount" => $request->pay_type === 'paystack' ? $request->amount * 100 : $request->amount,
                    "email" => $email,
                    "metadata" => $request->meta,
                ];

                // Add sub_account only for payment providers that support it
                if ($sub_account && in_array($request->pay_type, ['paystack', 'flutterwave'])) {
                    $databody["sub_account"] = $sub_account;
                }


                $payment_engine = app()->makeWith(PaymentServiceInterface::class, [ 'provider' => $request->pay_type ]);

                $payment_init = $payment_engine->makePayment($databody);

                $status = $payment_init['status'];
                // dd($payment_init);
                if (! $status) {
                    Logger::warning("Payment init by {$email} Failed at: {$now}");

                    Audit::action('payment.failed', Auth::user(), [
                        'amount' => $request->amount,
                        'reason' => $payment_init['message'] ?? 'Payment init failed',
                        'pay_type' => $request->pay_type,
                        'service_type' => $request->service_type,
                    ]);

                    return StandardResponse::success(200, $payment_init['message'] ?? "Payment not available at the moment, kindly select another payment option", $payment_init['data'] ?? []);
                }

                $trx_id = $payment_init['reference'];
                $action_payload = $request->action_payload;


                // If action payload is not passed do not assign user id and maintain backward compatibilty with previous designs
                if ($action_payload) {
                    $action_payload['user_id'] = Auth::user()->id;
                    $request->tariff_id && $action_payload['tariff_id'] = $request->tariff_id;
                } else {
                    $action_payload = [
                        'action' => $request->service_type,
                    ];
                }

                $trx = new Transaction();
                $trx->user_id = Auth::user()->id;
                $trx->pay_type = $request->pay_type;
                $trx->estate_id = Auth::user()->estate_id;
                $trx->amount = $request->amount;
                $trx->trx_id = $trx_id;
                $trx->payment_ref = $trx_id;
                $trx->service_type = $request->service_type;
                $trx->status = $request->pay_type === 'wallet' ?
                    TransactionStatus::SERVICE_PENDING->value :
                    TransactionStatus::PAYMENT_PENDING->value;
                $trx->action_payload = json_encode($action_payload);
                $trx->save();

                Audit::action('payment.initiated', $trx, [
                    'amount' => $trx->amount,
                    'reference' => $trx->trx_id,
                    'pay_type' => $trx->pay_type,
                    'service_type' => $trx->service_type,
                    'estate_id' => $trx->estate_id,
                ]);

                // For wallet payments, return success immediately since payment is instant
                if ($request->pay_type === 'wallet') {
                    return StandardResponse::success(200, 'Wallet Payment completed successfully', [
                        'status' => true,
                        'transaction_status' => $trx->status,
                        'ref' => $trx->trx_id,
                        'data' => $payment_init['data'] ?? null,
                    ]);
                }

                return StandardResponse::success(200, 'Payment initiation successful', [
                    'status' => true,
                    'url' => $payment_init['data']['authorization_url'] ?? $payment_init['data']['link'],
                    'transaction_status' => $trx->status,
                    'ref' => $trx->trx_id,
                ]);
            }


            if ($request->pay_type === 'remita') {
                $estate_id = Auth::user()->estate_id;
                $est = Estate::where('id', $estate_id)->first();

                // if (! $est || ! $est->account_no || ! $est->bank || ! $est->bank->remita_code) {
                //     Logger::warning("User with email: {$auth_user->email} estate is missing Remita subaccount details estate_id: {$estate_id}");

                //     return StandardResponse::error(
                //         422,
                //         'Estate does not have complete Remita subaccount details, reach out to your estate admin'
                //     );
                // }

                // $subaccounts = [
                //     [
                //         'account_number' => $est->account_no,
                //         'bank_code'      => $est->bank->remita_code,
                //         'amount'         => $request->amount,
                //     ]
                // ];

                $remitaService = new RemitaPaymentService();
                $payment_init = $remitaService->makePayment([
                    'amount' => $request->amount,
                    'email' => strtolower(trim($auth_user->email)),
                    'name' => $auth_user->first_name . ' ' . $auth_user->last_name,
                    'phone' => $phone,
                    'description' => 'Payment for ' . ($request->service_type ?? 'services'),
                ], null);

                if (! $payment_init['status']) {
                    Logger::warning("Remita payment init by {$auth_user->email} failed", ['response' => $payment_init]);

                    Audit::action('payment.failed', $auth_user, [
                        'amount' => $request->amount,
                        'reason' => $payment_init['message'] ?? 'Payment init failed',
                        'pay_type' => 'remita',
                        'service_type' => $request->service_type,
                    ]);

                    return StandardResponse::error(
                        422,
                        $payment_init['message'] ?? 'Payment not available at the moment, kindly select another payment option'
                    );
                }

                $trx_id = $payment_init['reference'];
                $rrr = $payment_init['rrr'];

                $action_payload = $request->action_payload;
                if ($action_payload) {
                    $action_payload['user_id'] = Auth::user()->id;
                    $request->tariff_id && $action_payload['tariff_id'] = $request->tariff_id;
                } else {
                    $action_payload = [
                        'action' => $request->service_type,
                    ];
                }

                $trx = new Transaction();
                $trx->user_id = Auth::user()->id;
                $trx->pay_type = "remita";
                $trx->estate_id = $estate_id;
                $trx->amount = $request->amount;
                $trx->trx_id = $trx_id;
                $trx->payment_ref = $rrr;
                $trx->service_type = $request->service_type;
                $trx->status = TransactionStatus::PAYMENT_PENDING->value;
                $trx->action_payload = json_encode($action_payload);
                $trx->save();

                Audit::action('payment.initiated', $trx, [
                    'amount' => $trx->amount,
                    'reference' => $trx->trx_id,
                    'pay_type' => $trx->pay_type,
                    'service_type' => $trx->service_type,
                    'estate_id' => $trx->estate_id,
                ]);

                return StandardResponse::success(200, 'Payment initiation successful', [
                    'status' => true,
                    'ref' => $rrr,
                    'public_key' => 'QzAwMDAyNzEyNTl8MTEwNjE4NjF8OWZjOWYwNmMyZDk3MDRhYWM3YThiOThlNTNjZTE3ZjYxOTY5NDdmZWE1YzU3NDc0ZjE2ZDZjNTg1YWYxNWY3NWM4ZjMzNzZhNjNhZWZlOWQwNmJhNTFkMjIxYTRiMjYzZDkzNGQ3NTUxNDIxYWNlOGY4ZWEyODY3ZjlhNGUwYTY',
                    'transaction_status' => $trx->status,
                ]);
            }


            if ($request->pay_type === 'wallet') {
                $trx_id = "TRX" . random_int(0000000, 9999999);
                $email = Auth::user()->email;


                if (Auth::user()->main_wallet < $request->amount) {

                    return StandardResponse::error(403, 'Insufficient Funds', []);
                }


                Auth::user()->debitWallet($request->amount);

                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->pay_type = "wallet";
                $trx->amount = $request->amount;
                $trx->service_type = $request->service;
                $trx->trx_id = $trx_id;
                $trx->save();

                Audit::action('payment.initiated', $trx, [
                    'amount' => $trx->amount,
                    'reference' => $trx->trx_id,
                    'pay_type' => $trx->pay_type,
                    'service_type' => $trx->service_type,
                    'estate_id' => $trx->estate_id,
                ]);

                return response()->json([
                    'status' => "success",
                    'ref' => $trx_id,
                ], 200);

            }
        } catch (Exception $e) {
            return StandardResponse::error(500, 'An Error Occurred', [], debug: [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }

    }


    public function retry_credit_token(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'trx_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return StandardResponse::error(422, 'Validation error', [
                    'validation_error' => $validator->errors(),
                ]);
            }

            $trx_id = $request->trx_id;

            $trx = Transaction::where('trx_id', $trx_id)
                ->where('user_id', Auth::id())
                ->first();

            if (!$trx) {
                return StandardResponse::error(404, 'Resource not found: Invalid transaction reference', []);
            }

            if ($trx->status === 2) {
                $receipt = self::getReceiptData($trx->id, Auth::id());

                return StandardResponse::success(200, 'Transaction has previously been completed', [
                    'receipt' => $receipt,
                ]);
            }

            $paystack = new PaystackPaymentService();
            $user = User::find($trx->user_id);

            if ($trx->status === 0) {
                $verify = $paystack->verifyTransaction($trx_id);

                if (!isset($verify['is_successful']) || !$verify['is_successful']) {
                    $trx->status = 1;
                    $trx->save();
                    Logger::warning("retry_credit_token: paystack re-verification failed for {$trx_id}");

                    return StandardResponse::error(403, 'Transaction failed', []);
                }

                $user && $user->creditWallet($trx->vending_amount ?? $trx->amount);
                $trx->status = 3;
                $trx->wallet_creditted = $trx->vending_amount ?? $trx->amount;
                $trx->save();

                Logger::info('Wallet Creditted on retry', [
                    'trx_id' => $trx->trx_id,
                    'amount' => $trx->vending_amount ?? $trx->amount,
                ]);

                return $this->processRetryTokenGeneration($trx, $user);
            }

            if ($trx->status === 1) {
                $verify = $paystack->verifyTransaction($trx_id);

                if (!$verify['is_successful']) {
                    return StandardResponse::error(403, 'Transaction failed', []);
                }

                $user && $user->creditWallet($trx->vending_amount ?? $trx->amount);
                $trx->status = 3;
                $trx->wallet_creditted = $trx->vending_amount ?? $trx->amount;
                $trx->save();

                return $this->processRetryTokenGeneration($trx, $user);
            }

            return $this->processRetryTokenGeneration($trx, $user);
        } catch (Exception $e) {
            Logger::error('retry_credit_token error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return StandardResponse::error(500, 'An Error Occurred', [], debug: [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }
    }

    protected function processRetryTokenGeneration(Transaction $trx, ?User $user)
    {
        $trx_id = $trx->trx_id;

        if (!$user) {
            return StandardResponse::error(404, 'User not found for this transaction', []);
        }

        $debited = false;
        $shouldDebit = $trx->pay_type !== 'wallet' || (float) $trx->wallet_creditted > 0;

        $meter = Meter::where('user_id', $trx->user_id)->first();

        if (!$meter) {
            return StandardResponse::error(404, 'Meter not found for this transaction', []);
        }

        $action_payload = json_decode($trx->action_payload, true) ?? [];
        $tariff_id = $trx->tariff_id ?? ($action_payload['tariff_id'] ?? null);
        $receiver_meterNo = $action_payload['reciever_meterNo'] ?? $action_payload['receiver_meterNo'] ?? '';

        if (! $tariff_id) {
            $isDualTariff = ($meter->isDualTariff === 'on'
                || $meter->isDualTariff === true
                || $meter->isDualTariff === 1
                || $meter->isDualTariff === '1');

            if (! $isDualTariff) {
                $tariff_id = $meter->NewTariffID ?? $meter->OldTariffID;
            }
        }

        if (! $tariff_id) {
            return StandardResponse::error(422, 'Unable to determine tariff for this transaction', []);
        }

        try {
            $meter->getNewToken($tariff_id, $trx_id, 'null', $receiver_meterNo, 'momas_meter', 'token.retried');

            if ($shouldDebit) {
                try {
                    $user->debitWallet($trx->vending_amount ?? $trx->amount);
                } catch (Exception $e) {
                    Logger::error('Debit wallet failed', [
                        'error' => $e->getMessage(),
                        'line' => $e->getLine(),
                        'file' => $e->getFile(),
                        'trace' => $e->getTrace(),
                    ]);

                    return StandardResponse::error(403, 'Insufficient wallet balance, kindly fund your wallet', []);
                }

                $trx->wallet_creditted = 0;
                $trx->save();
            }
        } catch (Exception $e) {
            Logger::error('Token Retry Failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTrace(),
            ]);

            return StandardResponse::error(500, 'Token Retry Failed', [
                'error' => $e->getMessage(),
            ]);
        }

        $receipt = self::getReceiptData($trx->id, Auth::id());

        return StandardResponse::success(200, 'Transaction retried successfully', [
            'receipt' => $receipt,
        ]);
    }


    public function all_transactions(request $request)
    {
        $trx = Transaction::latest()
            ->where('user_id', Auth::id())
            ->where('status', '!=', 0)
            ->with('creditToken')
            ->take(1000)
            ->get()
            ->map(function ($transaction) {
                $data = $transaction->toArray();
                $data['meterNo'] = $transaction->creditToken
                    ? ($transaction->creditToken->receiver_meterNo ?: $transaction->creditToken->meterNo)
                    : null;
                unset($data['credit_token']);
                $data['fee'] = (string) $transaction->fee;
                return $data;
            });

        return response()->json([
            'status' => true,
            'data' => $trx,
        ], 200);
    }

    //Created to modify the backend logic (not mobile) to call same query for credittoken transction history.
    public function all_transactions_v2(request $request)
    {

       return $this->electricityTokens($request);

    }

     //Added newly -tokens endpoint
    public function electricityTokens(Request $request)
    {

        $tokens = CreditToken::where('user_id', Auth::id())
        ->where('status', 2)
        ->latest()
        ->take(20)
        ->get()
        ->map(function ($token) {
            return [
                'amount'     => (string) $token->amount, // cast to string
                'pay_type'   => $token->trx_id,
                'status'     => $token->status,
                'created_at' => $token->created_at->toDateTimeString(),
            ];
        });

        if ($tokens->isEmpty()) {
            return error("No electricity tokens found", 404);
        }

        return response()->json([
            'status' => true,
            'data' => $tokens
        ], 200);

        }


    /**
     * List credit token transactions stuck or failed at status 0 (payment pending)
     * or status 3 (service pending).
     */
    public function failed_credit_token_transactions(Request $request)
    {
        $deployment_date = Carbon::parse(config('constants.token_retry_deployment_date'));

        $status_map = [
            0 => 'PAYMENT_PENDING',
            3 => 'TOKEN_PENDING'
        ];

        try {
            $perPage = (int) $request->query('per_page', 20);
            $perPage = min(max($perPage, 1), 100);

            $transactions = Transaction::where('user_id', Auth::id())
                ->whereIn('status', [
                    TransactionStatus::PAYMENT_PENDING->value,
                    TransactionStatus::SERVICE_PENDING->value,
                ])
                ->where(function ($q) {
                    $q->whereIn('service_type', [
                            ServiceTypeConstants::CREDIT_TOKEN,
                            ServiceTypeConstants::CREDIT_TOKEN_OTHERS,
                            Feature::MOMAS_METER,
                        ])
                        ->orWhere('service', 'like', 'CREDIT TOKEN PURCHASE%')
                        ->orWhereRaw(
                            "JSON_UNQUOTE(JSON_EXTRACT(action_payload, '$.action')) IN (?, ?, ?, ?)",
                            ['momas_meter', 'momas_meter_web', 'momas_meter_other', 'others_meter']
                        )
                        ->orWhereHas('creditToken');
                })
                ->where('created_at', '>=', $deployment_date)
                ->with('creditToken')
                ->latest()
                ->paginate($perPage);

            $items = $transactions->map(function ($trx) use ($status_map) {
                $credit = $trx->creditToken;
                $payload = json_decode($trx->action_payload, true) ?? [];

                return [
                    'trx_id' => (string) $trx->trx_id,
                    'pay_type' => (string) $trx->pay_type,
                    'service_type' => (string) $trx->service_type,
                    'service' => (string) $trx->service,
                    'amount' => (string) $trx->amount,
                    'status' => (string) $status_map[(int) $trx->status],
                    'meterNo' => (string) $credit
                        ? ($credit->receiver_meterNo ?: $credit->meterNo)
                        : ($payload['receiver_meterNo'] ?? $payload['reciever_meterNo'] ?? Auth::user()->meterNo),
                    'token' => (string) $credit?->token,
                    'unitkwh' => (string) $credit?->unitkwh,
                    'vatAmount' => (string) $credit?->vatAmount,
                    'estate_id' => (string) $credit?->estate_id ?? Auth::user()->estate_id,
                    'estate_name' => (string) $credit?->estate_name,
                    'created_at' => (string) $trx->created_at?->toDateTimeString(),
                    'updated_at' => (string) $trx->updated_at?->toDateTimeString(),
                ];
            });

            return StandardResponse::success(200, 'Failed credit token transactions fetched successfully', [
                'transactions' => $items,
                'pagination' => [
                    'total' => $transactions->total(),
                    'per_page' => $transactions->perPage(),
                    'current_page' => $transactions->currentPage(),
                    'last_page' => $transactions->lastPage(),
                ],
            ]);
        } catch (Exception $e) {
            return StandardResponse::error(500, 'An Error Occurred', [], debug: [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }
    }

    /**
     * Get receipt data for a transaction.
     *
     * @param int $transactionId
     * @param int $userId
     * @return array|null
     */
    public static function getReceiptData(int $transactionId, int $userId): ?array
    {
        $transaction = Transaction::where('id', $transactionId)
            ->where('user_id', $userId)
            ->first();

        if (! $transaction) {
            return null;
        }

        $query = DB::table('transactions')
            ->join('credit_tokens', 'credit_tokens.trx_id', '=', 'transactions.trx_id')
            ->where('transactions.id', $transactionId)
            ->where('transactions.user_id', $userId);

        // Only join meter_tokens if record exists
        $hasMeterToken = MeterToken::where('trx_id', $transaction->trx_id)->exists();

        if ($hasMeterToken) {
            $query->leftJoin('meter_tokens', 'meter_tokens.trx_id', '=', 'transactions.trx_id');
        }

        $selectFields = [
            DB::raw("COALESCE(NULLIF(TRIM(credit_tokens.receiver_meterNo), ''), credit_tokens.meterNo) as meterNo"),
            // 'credit_tokens.receiver_meterNo',
            'transactions.updated_at',
            'transactions.trx_id',
            'transactions.amount',
            'credit_tokens.unitkwh',
            'credit_tokens.token',
            'credit_tokens.vatAmount',
            'transactions.status',
            'transactions.user_id',
            'transactions.service',
            'transactions.service_type',
            'transactions.miscellaneous',
            'transactions.miscellaneous_trx_amount',
        ];

        if ($hasMeterToken) {
            $selectFields[] = 'meter_tokens.kct_tokens';
        }

        $trx_x_token = (array) $query->select($selectFields)->first();

        // Fallback for legacy transactions
        if (! $trx_x_token) {
            $trx_x_token = $transaction->only([
                'updated_at',
                'trx_id',
                'amount',
                'user_id',
                'service',
                'service_type',
                'status',
                'miscellaneous',
                'miscellaneous_trx_amount',
            ]);

            $trx_x_token['kct_tokens'] = null;
        }

        $value = $trx_x_token['receiver_meterNo']
            ?? $trx_x_token['meterNo'] ?? null;

        $query = DB::table('users')
            ->join('estates', 'estates.id', '=', 'users.estate_id')
            ->select([
                'users.email',
                'users.address',
                'estates.title',
                'users.first_name',
                'users.last_name'
            ]);

        if ($value) {
            $query->where('users.meterNo', $value);
        } else {
            $query->where('users.id', $trx_x_token['user_id']);
        }

        $user_x_estate = $query->first();

        $receipt = array_merge($trx_x_token, (array) $user_x_estate);

        $kct_tokens = isset($receipt['kct_tokens']) && $receipt['kct_tokens']
            ? explode(',', $receipt['kct_tokens'])
            : [null, null];

        $receipt['kct_token1'] = $kct_tokens[0] ?? null;
        $receipt['kct_token2'] = $kct_tokens[1] ?? null;

        array_walk_recursive($receipt, function (&$value, $key) {
            if (is_int($value) || is_float($value)) {
                if ($key === 'unitkwh') {
                    $value = round((float) $value, 2);
                }
                $value = $key === 'status' ? (int) $value : (string) $value;
            }
        });

        $receipt['fullname'] = trim(
            ($receipt['first_name'] ?? '') . ' ' . ($receipt['last_name'] ?? '')
        );

        $receipt['breakdown'] = $transaction->breakdown ?? [];

        array_walk_recursive($receipt['breakdown'], function (&$value, $key) {
            if (is_int($value) || is_float($value)) {
                if ($key === 'unitkwh') {
                    $value = round((float) $value, 2);
                }
                $value = (string) $value;
            }
        });

        unset($receipt['first_name'], $receipt['last_name'], $receipt['kct_tokens']);

        return $receipt;
    }

    public function get_trx(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'transaction_id' => 'required|integer|exists:transactions,id'
            ]);

            if ($validator->fails()) {
                return StandardResponse::error(
                    code: 422,
                    message: 'Validation error',
                    data: ['validation_error' => $validator->errors()]
                );
            }

            $receipt = self::getReceiptData(
                (int) $request->transaction_id,
                (int) Auth::id()
            );

            if (! $receipt) {
                return StandardResponse::error(
                    code: 404,
                    message: 'Resource not found: no such transaction found'
                );
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'receipt' => $receipt,
                ],
            ], 200);

        } catch (\Exception $e) {
            return StandardResponse::error(
                code: 501,
                message: 'An Error Occurred',
                debug: [
                    'error' => $e->getMessage(),
                    'line' => $e->getLine(),
                    'file' => $e->getFile(),
                ]
            );
        }
    }



    public function estate_transactions(request $request)
    {
        $trx = Transaction::where('user_id', Auth::id())->take(1000)->get();
        return response()->json([
            'status' => true,
            'data' => $trx,
        ], 200);

    }

    public function enkpay_payment_verify(Request $request)
    {
        if ($request->status === 'success' && $request->filled('trans_id')) {
            Transaction::where('trx_id', $request->trans_id)->update(['status' => 4]);
            $ref = $request->trans_id;
            $url = url('') . "/payment?ref=$ref&status=success";
            return redirect($url);
        }

        if (Auth::check()) {
            return redirect('/admin/enkpay-payment');
        }

        return redirect('/');
    }

    public function enkpay_payment(Request $request)
    {
        if ($request->filled('trans_id') && $request->status === 'success') {
            return $this->enkpay_payment_verify($request);
        }

        return $this->enkpay_payment_report($request);
    }

    public function enkpay_payment_report(Request $request)
    {
        $role = Auth::user()->role;

        if ($role == 0) {
            try {
                $balance = get_balance();
            } catch (\Throwable $e) {
                $balance = 0;
            }

            $data['balance'] = is_numeric($balance) ? $balance : 0;
            $data['customer'] = User::where('status', 2)->get();
            $data['estate'] = Estate::all();
            $data['transaction'] = VirtualAccountTransaction::with('user')->latest()->paginate(20);

            return view('admin.report.enkpay-payment', $data);
        } else {
            $estateId = Auth::user()->estate_id;

            $transactionsQuery = Transaction::latest()
                ->where('estate_id', $estateId);

            $data['transactions'] = $transactionsQuery->paginate(20);
            $data['total'] = Transaction::where('estate_id', $estateId)->where('status', 2)->sum('amount');
            $data['estate'] = Estate::all();
            $data['balance'] = 0;
            $data['customer'] = User::where('estate_id', $estateId)->get();
            $data['transaction'] = VirtualAccountTransaction::with('user')->latest()->paginate(20);

            return view('admin.report.enkpay-payment', $data);
        }
    }

    public function search_enkpay_trx(Request $request)
    {
        $role = Auth::user()->role;
        try {
            $balance = get_balance();
        } catch (\Throwable $e) {
            $balance = 0;
        }
        $data['balance'] = is_numeric($balance) ? $balance : 0;
        $data['customer'] = User::where('status', 2)->get();
        $data['estate'] = Estate::all();

        $query = VirtualAccountTransaction::with('user')->latest();

        if ($request->filled('from') && $request->filled('to')) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->from)->startOfDay(),
                Carbon::parse($request->to)->endOfDay()
            ]);
        } elseif ($request->filled('from')) {
            $query->where('created_at', '>=', Carbon::parse($request->from)->startOfDay());
        } elseif ($request->filled('to')) {
            $query->where('created_at', '<=', Carbon::parse($request->to)->endOfDay());
        }

        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $data['transaction'] = $query->paginate(50)->withQueryString();

        return view('admin.report.enkpay-payment', $data);
    }



    public function flutter_verify(request $request)
    {



        $fl = Setting::where('id', 1)->first();
        $flsecret = $fl->flutterwave_secret;
        $flkey['flutterwave_public'] = $fl->flutterwave_public;
        $transactionId = $request->transaction_id;

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.flutterwave.com/v3/transactions/$transactionId/verify",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'Content-Type: application/json',
                'Authorization: Bearer ' . $flsecret,
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);

        $status = $var->status ?? null;
        $ref = $var->data->tx_ref ?? null;

        $ck_transaction = Transaction::where('trx_id', $var->data->tx_ref)->first()->status ?? null;
        if ($ck_transaction == null) {

            if ($status == 'success') {
                Transaction::where('trx_id', $var->data->tx_ref)->update(['status' => 4]);
                $ref = $var->data->tx_ref;
                $url = url('') . "/payment?ref=$ref&status=success";
                return redirect($url);
            }

        } else {
            $url = url('') . "/payment?ref=$ref&status=failure";
            return redirect($url);
        }


    }




    public function paystack_verify(request $request)
    {
        try {
            // $message = "paystack=" . json_encode($request->all());
        // send_notification($message);

        // dd($request->all());
            $transactionId = $request->reference ?? $request->trx_id ?? $request->ref;
            $trx = Transaction::where('trx_id', $transactionId)->first();
            if (!$trx) {
                Logger::info('Transaction not found', [
                    'request_transaction_id' => $transactionId
                ]);

                return StandardResponse::error(code: 500, message: 'Transaction with trx_id ' . $transactionId . ' Not Found');
            }
            $provider = $trx?->pay_type;

            // dd($trx->toArray());

            // Use PaystackPaymentService to verify transaction
            $paymentService = app()->makeWith(PaymentServiceInterface::class, [ 'provider' => $provider]);
            $verificationResult = $paymentService->verifyTransaction($trx->payment_ref);

            if (! $verificationResult['status']) {
                // if (str_contains($verificationResult['message'] ?? '', 'transaction_not_found')) {
                //     return StandardResponse::error(code: 404, message: 'Invalid ref: transaction not found');
                // }

                return StandardResponse::error(code: 500, message: 'An Error Occurred');
            }

            $access_point = $request->header('Access-Point') ?? 'web';
            $payment_status = $verificationResult['payment_status'];
            $transactionData = $verificationResult['data'];
            $ck_transaction = Transaction::where('trx_id', $transactionData['reference'])->first()->status ?? null;

            if ($ck_transaction === 2) {
                // Already processed
                return response()->json(['message' => 'Already processed']);
            }

            if ($payment_status == 'success') {
                Transaction::where('trx_id', $transactionData['reference'])->update(['status' => 3]);

                $ref = $transactionData['reference'];
                $trx = Transaction::where('trx_id', $ref)->first();

                if ($trx && $access_point == 'web') {
                    $action_payload = json_decode($trx->action_payload);

                    $action = $action_payload?->action;
                    if (
                        in_array($action,
                        ['momas_meter_web', 'momas_clear_credit_token', 'momas_kct_token', 'momas_tamper_token']
                    )) {
                        RequestActionHandler::handleRequestAction($trx->trx_id);

                        $action_to_type = [
                            'momas_meter_web' => 'credit_token',
                            'momas_clear_credit_token' => 'clear_credit',
                            'momas_kct_token' => 'kct_token',
                            'momas_tamper_token' => 'tamper'
                        ];

                        return redirect(url("/admin/recepit?trx_id=$trx->trx_id&type={$action_to_type[$action]}"));
                    }
                }
                // ProcessPaystackWebhook::dispatch($transactionData['reference']);

                if ($access_point === 'mobile') {
                    return StandardResponse::success(code: 200, message: 'Payment Succesful', data: [
                        'payment_status' => $payment_status,
                        'ref' => $ref,
                    ]);
                }

                // Web Access
                $url = url('') . "/payment?ref=$ref&status=success";
                return redirect($url);
            }

            $trx = Transaction::where('trx_id', $transactionData['reference'])->first();
            $ref = $trx->trx_id;

            $trx->status = 1;
            $trx->save();

            // If status != success;
            if ($access_point === 'mobile') {
                return StandardResponse::success(code: 200, message: 'Payment Failed', data: [
                    'payment_status' => $payment_status,
                    'ref' => $ref,
                ]);
            }

            // Web access
            $url = url('') . "/payment?ref=$ref&status=failure";
            return redirect($url);
        } catch (Exception $e) {
            Logger::error('An Error Occurred', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return StandardResponse::error(500, "An Error Occurred", [], [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }
    }


    public function transaction_reports(request $request)
    {


        if (Auth::user()->role == 0) {

            $data['transactions'] = Transaction::latest()->paginate('20');
            $data['total'] = Transaction::where('status', 2)->sum('amount');
            $data['estate'] = Estate::all();

            return view('admin.report.transactionreport', $data);


        } elseif (Auth::user()->role == 1) {

            $data['transactions'] = Transaction::latest()
                ->where('estate_id', Auth::user()->estate_id)
                ->paginate('20');
            $data['total'] = Transaction::where('estate_id', Auth::user()->estate_id)
                ->sum('amount');

            return view('admin.report.transactionreport', $data);

        } elseif
        (Auth::user()->role == 2) {

        } elseif
        (Auth::user()->role == 3) {

            $data['transactions'] = Transaction::latest()->where('estate_id', Auth::user()->estate_id)->paginate('20');
            $data['total'] = Transaction::where('estate_id', Auth::user()->estate_id)->sum('amount');

            return view('admin.report.transactionreport', $data);

        } elseif
        (Auth::user()->role == 4) {

        } elseif
        (Auth::user()->role == 5) {

        }


    }


    public function search_transactions(Request $request)
    {
        $search = $request->search;

        $baseQuery = Transaction::query()
            ->when(Auth::user()->role == 3, fn($q) => $q->where('estate_id', Auth::user()->estate_id));

        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('trx_id', 'like', '%' . $search . '%')
                    ->orWhereHas('creditToken', fn($q) => $q->where('meterNo', 'like', '%' . $search . '%'))
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $data['transactions'] = $baseQuery->latest()->paginate(20)->withQueryString();
        $data['total'] = Transaction::where('status', 2)
            ->when(Auth::user()->role == 3, fn($q) => $q->where('estate_id', Auth::user()->estate_id))
            ->sum('amount');
        $data['estate'] = Estate::all();

        return view('admin.report.transactionreport', $data);
    }

    public function search_trx(Request $request)
    {
        $user = Auth::user();
        $rrn = $request->rrn;
        $startofday = $request->from;
        $endofday = $request->to;
        $transaction_type = $request->transaction_type;
        $status = $request->status;
        $estate_id = $request->estate_id;

        // Bail early if nothing was provided
        $hasInput = $rrn || $startofday || $endofday || $transaction_type || $status || $estate_id;
        if (!$hasInput) {
            return back()->with('error', 'Select a field');
        }

        $data['estate'] = Estate::all();

        // Base query — role-scoped at the top level
        $baseQuery = Transaction::query()
            ->when($user->role === 3, fn($q) =>
                $q->where('estate_id', $user->estate_id)
            )
            ->when($user->role === 0 && $estate_id && $estate_id !== 'all', fn($q) =>
                $q->where('estate_id', $estate_id)
            );

        // Apply filters via chained when() — one condition per filter
        $query = (clone $baseQuery)
            ->when($rrn, fn($q) =>
                $q->where('trx_id', $rrn)
            )
            ->when($startofday && $endofday, fn($q) =>
                $q->whereBetween('created_at', [
                    $startofday . ' 00:00:00',
                    $endofday . ' 23:59:59',
                ])
            )
            ->when($transaction_type, fn($q) =>
                $q->where('service_type', $transaction_type)
            )
            ->when($status, fn($q) =>
                $q->where('status', $status)
            );

        $data['transactions'] = (clone $query)->latest()->take(50000)->paginate(50);
        $data['total'] = (clone $query)->sum('amount') ?? 0;

        // Pass filter state back to the view
        $data['from'] = $startofday;
        $data['to'] = $endofday;
        $data['transaction_type'] = $transaction_type;
        $data['trx_id'] = $rrn;
        $data['estate_id'] = $estate_id;
        $data['status'] = $status;

        return view('admin.report.transactionreport', $data);
    }

    public function get_account_details(request $request)
    {
        $amount = Setting::where('id', 1)->first()->first()->admin_fee;
        $key = Setting::where('id', 1)->first()->first()->enkpay_key;
        $trx_id = "MOMAS" . random_int(000000, 999999);
        $email = Auth::user()->email;
        $pt = "momas";

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://web.sprintpay.online/paynow?amount=$amount&key=$key&ref=$trx_id&email=$email&platform=$pt",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);


        VirtualAccountTransaction::where('v_account_no', $request->account_no)->delete();

        $va = new VirtualAccountTransaction();
        $va->user_id = Auth::id();
        $va->v_account_no = $var->account_no;
        $va->v_account_name = $var->account_name;
        $va->amount = $var->amount - 100;
        $va->type = "admin_fee";
        $va->v_bank_name = $var->bank;
        $va->status = 0;
        $va->save();


        return response()->json([
            'status' => true,
            'bank' => $var->bank,
            'account_no' => $var->account_no,
            'account_name' => $var->account_name,
            'amount' => $var->amount,
        ]);


    }


    // Check if user has paid admin fee and utility fee are unpaid for any month
    public function check_admin_fee(request $request)
    {
        // Get the latest unpaid utility payment for the user
        // $latest_unpaid = UtilitiesPayment::where('user_id', Auth::id())
        //     ->where('status', '!=', 2) // status not paid
        //     ->where('amount', '>', 0)
        //     ->latest('created_at')
        //     ->first();

        // if ($latest_unpaid) {
        //     // There is at least one unpaid arrear
        //     return response()->json([
        //         'status' => true,
        //         'monthly_admin_fee' => "0"
        //     ]);
        // } else {
        //     // No unpaid arrears
        //     return response()->json([
        //         'status' => true,
        //         'monthly_admin_fee' => "1"
        //     ]);
        // }


        $admin_fee_get = UtilitiesPayment::where('user_id', Auth::id())
            ->where('type', 'admin_fee')
            ->where('status', '!=', 2)
            // ->whereMonth('created_at', Carbon::now()->month)
            // ->whereYear('created_at', Carbon::now()->year)
            ->latest('created_at')
            ->first();


        return response()->json([
            'status' => true,
            'monthly_admin_fee' => $admin_fee_get !== null ? "0" : "1",
            // 'has_unpaid_fee' => $admin_fee_get !== null
        ]);
    }

    public function enkpay_webhook(request $request)
    {


        $get_user_id = VirtualAccountTransaction::where('v_account_no', $request->account_no)->first()->user_id ?? null;
        $get_pay_type = VirtualAccountTransaction::where('v_account_no', $request->account_no)->first()->type ?? null;

        $amount = $request->amount - 100;

        if ($get_pay_type === "admin_fee" && $get_user_id != null) {

            $update_payment = VirtualAccountTransaction::where('v_account_no', $request->account_no)->where('amount', $request->amount)->update(['status' => 2, 'session_id' => $request->session_id]);
            if ($update_payment) {
                $user = User::where('id', $get_user_id)->first();
                $utl = new UtilitiesPayment();
                $utl->estate_id = $user->estate_id;
                $utl->user_id = $get_user_id;
                $utl->amount = $amount;
                $utl->duration = "monthly";
                $utl->type = "admin_fee";
                $utl->status = 2;
                $utl->save();

                $type = "Monthly Administration Fee";
                $duration = Carbon::now()->format('F');
                payment_email($user->email, $type, $amount, $duration);

                return response()->json([
                    'status' => true,
                    'message' => "Transaction Completed"
                ]);


            } else {

                return response()->json([
                    'status' => false,
                    'message' => "something went wrong"
                ], 422);
            }

        }


        if ($get_pay_type === "wallet_funding" && $get_user_id != null) {

            $update_payment = VirtualAccountTransaction::where('v_account_no', $request->account_no)->where('amount', $request->amount)->update(['status' => 2, 'session_id' => $request->session_id]);
            if ($update_payment) {
                return response()->json([
                    'status' => true,
                    'message' => "Transaction Completed"
                ]);
            } else {

                return response()->json([
                    'status' => false,
                    'message' => "something went wrong"
                ], 422);
            }

        }


        if ($get_pay_type === null && $get_user_id === null) {

            Transaction::where('trx_id', $request->order_id)->update(['status' => 4]);

            $va = new VirtualAccountTransaction();
            $va->v_account_no = $request->account_no;
            $va->v_account_name = "woven";
            $va->amount = $request->amount;
            $va->type = $request->order_id;
            $va->v_bank_name = "VFD";
            $va->session_id = $request->session_id;
            $va->status = 2;
            $va->save();

            return response()->json([
                'status' => true,
                'message' => "Transaction Completed"
            ]);


        }


    }


    public function utility_payment(request $request)
    {

        $data['total_pending'] = UtilitiesPayment::where('status', 0)->sum('total_amount');
        $data['total_completed'] = UtilitiesPayment::where('status', 2)->sum('total_amount');
        $data['payment'] = UtilitiesPayment::latest()->take('1000')->paginate(50);
        $data['estate'] = Estate::all();
        $data['customer'] = User::latest()->where('status', 2)->get();

        return view('admin.report.payment', $data);


    }

    public function uncomplete_payment(request $request)
    {

        UtilitiesPayment::where('id', $request->id)->update(['status' => 0]);
        return back()->with('message', "Payment has been updated successfully");

    }

    public function complete_payment(request $request)
    {
        UtilitiesPayment::where('id', $request->id)->update(['status' => 2]);
        return back()->with('message', "Payment has been updated successfully");

    }




    public function search_utility_trx(request $request)
    {

        if (Auth::user()->role == 0) {


            $customer = $request->user_id;
            $startofday = $request->from;
            $endofday = $request->to;
            $transaction_type = $request->type;
            $status = $request->status;
            $estate_id = $request->estate_id;
            $data['estate'] = Estate::all();


            if ($startofday != null && $endofday != null && $customer == null && $transaction_type == null && $status == null) {

                $data['payment'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->latest()
                    ->take(50000)
                    ->paginate(50);

                $data['total_pending'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->where('status', 0)
                    ->sum('amount') ?? 0;

                $data['total_completed'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->where('status', 2)
                    ->sum('amount') ?? 0;


                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();


                return view('admin.report.payment', $data);

            }

            if ($customer != null) {


                $data['payment'] = UtilitiesPayment::where('user_id', $customer)->paginate(50);
                $data['total_pending'] = UtilitiesPayment::where('status', 0)->sum('amount') ?? 0;
                $data['total_completed'] = UtilitiesPayment::where('status', 2)->sum('amount') ?? 0;

                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();

                return view('admin.report.payment', $data);


            }


            if ($estate_id != null) {

                if ($estate_id == "all") {

                    $data['payment'] = UtilitiesPayment::
                    latest()
                        ->take(50000)
                        ->paginate(50);

                    $data['total_pending'] = UtilitiesPayment::where('status', 0)->sum('amount') ?? 0;
                    $data['total_completed'] = UtilitiesPayment::where('status', 2)->sum('amount') ?? 0;

                    $data['estate'] = Estate::all();
                    $data['customer'] = User::latest()->where('status', 2)->get();


                    return view('admin.report.payment', $data);
                }

                $data['payment'] = UtilitiesPayment::where('estate_id', $estate_id)
                    ->latest()
                    ->take(50000)
                    ->paginate(50);

                $data['total_completed'] = UtilitiesPayment::where('estate_id', $estate_id)->where('status', 2)
                    ->sum('amount') ?? 0;

                $data['total_pending'] = UtilitiesPayment::where('estate_id', $estate_id)->where('status', 0)
                    ->sum('amount') ?? 0;

                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();


                return view('admin.report.payment', $data);

            }


            if ($startofday != null && $endofday != null && $customer == null && $type != null && $status == null) {


                $data['payment'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->latest()
                    ->take(50000)
                    ->where('type', $type)
                    ->paginate(50);

                $data['total_completed'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->where('service_type', $type)
                    ->where('status', 2)
                    ->sum('amount') ?? 0;

                $data['total_pending'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->where('service_type', $type)
                    ->where('status', 0)
                    ->sum('amount') ?? 0;

                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();


                return view('admin.report.payment', $data);


            }


            if ($startofday != null && $endofday != null && $customer == null && $type != null && $status != null) {
                $data['payment'] = UtilitiesPayment::latest()->take(50000)->whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])->
                where([
                    'status' => $status,
                    'service_type' => $type,
                ])->paginate('50') ?? null;


                $data['total_completed'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])->
                where([
                    'status' => $status,
                    'service_type' => $type,
                ])->sum('amount') ?? 0;

                $data['total_pending'] = UtilitiesPayment::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])->
                where([
                    'status' => $status,
                    'service_type' => $type,
                ])->sum('amount') ?? 0;

                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();


                return view('admin.report.payment', $data);

            }


            return back()->with('error', 'Select a field');

        }


        if (Auth::user()->role == 3) {

            $rrn = $request->rrn;
            $startofday = $request->from;
            $endofday = $request->to;
            $transaction_type = $request->transaction_type;
            $status = $request->status;

            if ($startofday != null && $endofday != null && $rrn == null && $transaction_type == null && $status == null) {

                $data['transactions'] = Transaction::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->latest()
                    ->where('estate_id', Auth::user()->estate_id)
                    ->take(50000)
                    ->paginate(50);

                $data['total'] = Transaction::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->where('estate_id', Auth::user()->estate_id)
                    ->sum('amount') ?? 0;

                return view('admin.report.transactionreport', $data);

                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();

            }


            if ($startofday != null && $endofday != null && $rrn == null && $transaction_type != null && $status == null) {


                $data['transactions'] = Transaction::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->where('service_type', $transaction_type)
                    ->where('estate_id', Auth::user()->estate_id)
                    ->latest()
                    ->take(50000)
                    ->paginate(50);

                $data['total'] = Transaction::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])
                    ->where('service_type', $transaction_type)
                    ->where('estate_id', Auth::user()->estate_id)
                    ->sum('amount') ?? 0;

                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();

                return view('admin.report.transactionreport', $data);

            }


            if ($startofday != null && $endofday != null && $rrn == null && $transaction_type != null && $status != null) {
                $data['transactions'] = Transaction::latest()->take(50000)->whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])->
                where([
                    'status' => $status,
                    'service_type' => $transaction_type,
                    'estate_id' => Auth::user()->estate_id
                ])->paginate('50') ?? null;


                $data['total'] = Transaction::whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59'])->
                where([
                    'status' => $status,
                    'service_type' => $transaction_type,
                    'estate_id' => Auth::user()->estate_id

                ])->sum('amount') ?? 0;

                $data['estate'] = Estate::all();
                $data['customer'] = User::latest()->where('status', 2)->get();


                return view('admin.report.payment', $data);

            }


            return back()->with('error', 'Select a field');


        }
    }


    public function fund_wallet(request $request)
    {

        $amount = $request->amount;
        $key = Setting::where('id', 1)->first()->first()->enkpay_key;
        $trx_id = "MOMASFUND" . random_int(000000, 999999);
        $email = Auth::user()->email;
        $pt = "momas";


        $url = "https://web.sprintpay.online/pay?amount=$amount&key=$key&ref=$trx_id&email=$email";


        return redirect()->away($url);


    }

    public function retry(request $request) {
        $validator = Validator::make($request->all(), [
            'trx_id' => 'required|string|exists:transactions,trx_id'
        ]);

        if ($validator->fails()) {
            return StandardResponse::error(422, 'Validation Error', [
                'validation_error' => $validator->errors(),
            ]);
        }


    }

    /**
     * Handle Paystack webhook callbacks
     *
     * This endpoint receives payment notifications from Paystack
     * and processes them based on the event type.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function paystackWebhook(Request $request)
    {
        try {
            // Get the raw JSON payload from the request
            $payload = $request->all();

            // dd($payload, $request);
            if (empty($payload)) {
                return StandardResponse::error(400, 'Empty webhook payload', []);
            }

            // Log the webhook event for debugging purposes
            $event = $payload['event'] ?? 'unknown';
            $reference = $payload['data']['reference'] ?? 'unknown';

            Logger::info("Paystack Webhook: Event={$event}, Reference={$reference}, Result=" . json_encode($payload));

            // Handle the webhook using PaystackPaymentService
            $result = PaystackPaymentService::handlePaystackWebhook($request);

            if (! $result['status']) {
                return StandardResponse::error(400, 'Invalid Webhook signature', []);
            }

            Logger::info("Paystack Webhook: Event={$event}, Reference={$reference}, Result=" . json_encode($result));

            // Return 200 OK to acknowledge receipt of the webhook
            // Paystack expects this response to stop retrying the webhook
            return response()->json([
                'status' => $result['status'] ?? true,
                'message' => $result['message'] ?? 'Webhook processed'
            ], 200);

        } catch (\Exception $e) {
            Logger::error("Paystack Webhook Error: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Webhook processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Map event type to Paystack status
     *
     * @param string $event
     * @return string
     */
    protected function mapEventToStatus(string $event): string
    {
        return match ($event) {
            'charge.success', 'transfer.success' => 'success',
            'charge.failed', 'transfer.failed' => 'failed',
            'charge.pending' => 'pending',
            default => 'unknown',
        };
    }

    public function triggerPaystackWebhook(Request $request)
    {
        $allowedEnvs = ['local', 'staging', 'stg'];
        if (!in_array(env('APP_ENV'), $allowedEnvs)) {
            return StandardResponse::error(403, 'Only available in staging or local', []);
        }

        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'reference' => 'required|string',
            'event' => 'required|string|in:charge.success,charge.failed,charge.pending',
            'amount' => 'nullable|integer|min:0',
            'email' => 'nullable|email',
        ]);

        if ($validator->fails()) {
            return StandardResponse::error(422, 'Validation error', [
                'validation_error' => $validator->errors(),
            ]);
        }

        $reference = $request->input('reference');
        $event = $request->input('event');
        $amount = $request->input('amount', 100000);
        $email = $request->input('email', 'test@example.com');

        $payload = [
            'event' => $event,
            'data' => [
                'id' => rand(1000000, 9999999),
                'domain' => 'test',
                'status' => $this->mapEventToStatus($event),
                'reference' => $reference,
                'amount' => $amount,
                'currency' => 'NGN',
                'paid_at' => now()->toIso8601String(),
                'created_at' => now()->toIso8601String(),
                'channel' => 'card',
                'customer' => [
                    'email' => $email,
                ],
                'metadata' => [],
                'gateway_response' => 'Successful',
            ],
        ];

        // Convert to raw JSON string
        $jsonPayload = json_encode($payload);

        // Fake secret key (replace later)
        $secret = (new PaystackPaymentService())->getSecretKey();

        // 2. Sign the string
        $signature = hash_hmac('sha512', $jsonPayload, $secret);

        // 3. Send the string WITHOUT letting Laravel re-encode it
        $response = Http::withHeaders([
            'x-paystack-signature' => $signature,
            'Content-Type' => 'application/json',
        ])->withBody($jsonPayload, 'application/json') // CRITICAL: Send the raw string
        ->post(route('paystack.webhook'));

        return StandardResponse::success(200, 'Webhook simulated', [
            'payload' => $payload,
            'signature' => $signature,
            'webhook_response' => $response->json(),
        ]);
    }

}

