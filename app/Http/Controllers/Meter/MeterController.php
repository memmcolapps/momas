<?php

namespace App\Http\Controllers\Meter;

use App\Contracts\PaymentServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Transaction\TransactionController;
use App\Models\Auditlog;
use App\Models\CreditToken;
use App\Models\Estate;
use App\Models\KctMeterToken;
use App\Models\Logger;
use App\Models\Meter;
use App\Models\MeterRequest;
use App\Models\MeterToken;
use App\Models\Tariff;
use App\Models\TarrifState;
use App\Models\Transaction;
use App\Models\Transformer;
use App\Models\User;
use App\Models\UtilitiesPayment;
use App\Models\Utility;
use App\Services\Audit;
use App\Services\EmergencyTokenService;
use App\Services\StandardResponse;
use App\Services\TokenGenerationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MeterController extends Controller
{


    public function get_estate_tariff(request $request)
    {

        // $tariff = Tariff::where('estate_id', $request->estate_id)->get();
        // return response()->json([
        //     'tariffs' => $tariff
        // ]);

        $tariffs = Tariff::where('estate_id', $request->estate_id)
                    ->where('status', 2)
                    ->select('id', 'title', 'type', 'tariff_index')
                    ->get();

        return response()->json([
        'tariffs' => $tariffs
        ]);

    }


    public function searchMeters(request $request)
    {
        $query = $request->get('q');
        $meters = Meter::where('meterNo', 'LIKE', '%' . $query . '%')
            ->where([
                'user_id' => null,
                'estate_id' => $request->estate_id
            ])->get();


        return response()->json($meters);
    }


    public function searchMeter(request $request)
    {
        $query = $request->get('q');
        $meters = Meter::where('meterNo', 'LIKE', '%' . $query . '%')->where('user_id', null)->get();
        return response()->json($meters);
    }


    public function validate_mobile_meter(request $request)
    {
        $validator = Validator::make($request->all(), [
            // 'estateId' => [
            //     'required',
            //     Rule::exists('estates', 'id')->where('status', 2),
            //     ],
            'meterNo'  => [
                'required',
                Rule::exists('meters', 'meterNo'),
            ]
        ]);

        // if ($validator->fails()) {

        //     return StandardResponse::error(422, 'Validation Error', [
        //         'error' => $validator->errors(),
        //     ]);
        // }






        $user = User::where('meterNo', $request->meterNo)->first() ?? null;
        $get_user_estate_id = $user?->estate_id;


        $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;//->where('estate_id', $get_user_estate_id)->first() ?? null;
        if ($meter == null) {
            $message = "Validation Failed, please check meter number or estate selected";
            $code = 422;
            return error($message, $code);
        }


        if (! $meter->isActive()) {

            return StandardResponse::error(403, 'Meter Blocked', []);
        }


        if($get_user_estate_id == null){
            $message = "Meter is not properly attached to a customer or an estate";
            $code = 422;
            return error($message, $code);

        }



        $get_tar = Tariff::where('estate_id', $get_user_estate_id)->where('status', 2)->first() ?? null;
        if ($get_tar == null) {
            $message = "Tariff not properly configured";
            $code = 422;
            return error($message, $code);
        }


        // $data['meter_type'] = $meter_type;

        $es_id = $get_user_estate_id;
        $duration = Estate::where('id', $es_id)->first()->duration ?? null;

        $estate_id = $es_id;
        $user_id = $user->id;


        if ($duration == null || $estate_id == null) {
            $minvend = "Not set";
        } else {


            $get_vend = vend($duration, $estate_id, $user_id);



            if ($get_vend == null) {
                $minvend = "Not set";
            } else {
                $minvend = $get_vend;
            }


        }

        $estate = Estate::where('id', $get_user_estate_id)->first();

        if (! $estate) {
            $message = "User Estate Not found please confirm that the user/meter is attached to the an existing estate";
            $code = 404;
            return error($message, $code);
        }

        $min_pur = Estate::where('id', $get_user_estate_id)->first()->min_pur ?? null;
        $max_pur = $estate ? $estate->getUserMaxPur($user->id) : null;

        if (! $estate->minimum_vend_per_transaction) {
            $existing_month_transaction = Transaction::where('user_id', $user->id)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->exists();

            if ($existing_month_transaction) {
                $min_pur = config('constants.momas_minimum_vend');
            }
        }

        $data['min_purchase'] = (int)$min_pur;
        $user_info = User::where('meterNo', $request->meterNo)->first();
        $estate_id = $user_info->estate_id ?? null;
        if ($estate_id == null) {

            $message = "User not attached to any estate";
            $code = 422;
            return error($message, $code);

        }
        $title = Tariff::where('estate_id', $user_info->estate_id)->first()->title ?? null;

        if ($title == null) {

            $message = "Set a tariff for estate selected";
            $code = 422;
            return error($message, $code);

        }


        $tariffs = Tariff::where('estate_id', $user_info->estate_id)
            ->where(function ($q) use ($meter) {
                $q->whereIn('id', [$meter->NewTariffID, $meter->NewTariffDual])
                    ->orWhereIn('tariff_index', [$meter->NewTariffID, $meter->NewTariffDual]);
            })
            ->get();


        $data['customer_name'] = $user->first_name . " " . $user->last_name . ' | ' . $user->estate_name;
        $data['address'] = $user->address . ", " . $user->city . ", " . $user->state;
        $data['tariffs'] = $tariffs;

        // Properly retrieve amount and VAT from TarrifState for each tariff
        foreach ($tariffs as $tariff) {
            $tariffState = TarrifState::where('tariff_id', $tariff->id)->where('status', 2)->first();
            $tariff->amount = $tariffState ? $tariffState->amount : null;
            $tariff->vat = $tariffState ? $tariffState->vat : null;
        }


        Audit::action('meter.validated', $meter, ['estate_id' => $estate_id]);

        $pur['min_purchase'] = (int)$min_pur;
        $pur['max_purchase'] = (int)$max_pur;
        $pur['min_vending'] = (int)$minvend;
        $data['purchase'] = $pur;

        return response()->json([
            'status' => true,
            'data' => $data

        ]);


    }


    public function validate_meter(request $request)
    {



        $user = User::where('meterNo', $request->meterNo)->first() ?? null;


        $meter = Meter::where('meterNo', $request->meterNo)->where('estate_id', $request->estateId)->first() ?? null;
        if ($meter == null) {
            $message = "Validation Failed, please check meter number or estate selected";
            $code = 422;
            return error($message, $code);
        }


        $get_tar = Tariff::where('estate_id', $user->estate_id)->where('status', 2)->first() ?? null;
        if ($get_tar == null) {
            $message = "Tariff not properly configured";
            $code = 422;
            return error($message, $code);
        }


        $data['customer_name'] = $user->first_name . " " . $user->last_name;
        $data['address'] = $user->address . ", " . $user->city . ", " . $user->state;

        $es_id = $request->estateId ?? null;
        $duration = Estate::where('id', $es_id)->first()->duration ?? null;
        $estate_id = $es_id;
        $user_id = $user->id;


        if ($duration == null || $estate_id == null) {
            $minvend = "Not set";
        } else {

            $get_vend = vend($duration, $estate_id, $user_id);


            if ($get_vend == null) {
                $minvend = "Not set";
            } else {
                $minvend = $get_vend;
            }

        }



        $estate = Estate::where('id', $request->estateId)->first();

        $min_pur = Estate::where('id', $request->estateId)->first()->min_pur ?? null;
        $max_pur = $estate ? $estate->getUserMaxPur($user->id) : null;

        if ($estate && ! $estate->minimum_vend_per_transaction) {
            $existing_month_transaction = Transaction::where('user_id', $user->id)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->exists();

            if ($existing_month_transaction) {
                $min_pur = config('constants.momas_minimum_vend');
            }
        }

        $data['min_purchase'] = (int)$min_pur;
        $user_info = User::where('meterNo', $request->meterNo)->first();
        $estate_id = $user_info->estate_id ?? null;
        if ($estate_id == null) {
            return back()->with('error', "User not attached to any estate");
        }
        $title = Tariff::where('estate_id', $user_info->estate_id)->where('amount', '!=', null)->first()->title ?? null;
        if ($title == null) {
            return back()->with('error', "Set a tariff for estate selected");
        }

        $tariff_index = User::where('id', $user_info->tariffid)->first()->tariff_index ?? null;
        if ($tariff_index == null) {
            return back()->with('error', "Tariff Index not set for Customer");
        }

        $get_tariffs = Tariff::where('user_id', $user_info->id)->first() ?? null;
        if ($get_tariffs == null) {
            $tarf = new Tariff();
            $tarf->title = $title;
            $tarf->tariff_index = $user_info->tariffid;
            $tarf->estate_id = $user_info->estate_id;
            $tarf->user_id = $user_info->id;
            $tarf->type = $user_info->source;
            $tarf->status = 1;
            $tarf->save();
        }

        $tariffs = Tariff::where('user_id', $user_info->id)
            ->whereIn('id', [$meter->NewTariffID, $meter->NewTariffDual])
            ->get();

        $data['tariffs'] = $tariffs;
        Audit::action('meter.validated', $meter, ['estate_id' => $estate_id]);
        $pur['min_purchase'] = (int)$min_pur;
        $pur['max_purchase'] = (int)$max_pur;
        $pur['min_vending'] = (int)$minvend;
        $data['purchase'] = $pur;


        return response()->json([
            'status' => true,
            'data' => $data

        ]);


    }

    public function calculate_token_fees(request $request) {

        $auth_user = Auth::user();

        $validator = Validator::make($request->all(), [
            'tariff_id' => ['required', 'numeric', Rule::exists('tariff_states', 'tariff_id')
                                                        ->where('estate_id', $auth_user->estate_id)
                                                        ->where('status', 2)
            ],
            'trx_id' => ['required', 'string', Rule::exists('transactions', 'trx_id')
                                                    ->where('user_id', $auth_user->id)
            ],

        ]);

        if ($validator->fails()) {

            return StandardResponse::error(422, 'Validation Error', [
                'validation_error' => $validator->errors(),
            ]);
        }

        $meter = meter();

        if (!$meter->isActive()) {

            Logger::error("User $auth_user->id failed to calculate meter fees for token due to blocked meter", [
                'user_id' => $auth_user->id,
                'meter' => $meter,
                'trx_id' => $request->trx_id,
            ]);

            return StandardResponse::error(401, 'Meter blocked please reach out to estate admin for support', [], [
                'user' => $auth_user,
                'meter' => $meter,
            ]);

        }


        $trx = Transaction::where('trx_id', $request->trx_id)->first();

        $values = $meter->calculateTokenValues($request->tariff_id, $trx);

        Audit::action('token.fees_calculated', $meter, [
            'amount' => $request->amount,
            'tariff_id' => $request->tariff_id,
        ]);
    }

    public function calculate_token_fees_by_amount(Request $request)
    {
        $auth_user = Auth::user();

        $validator = Validator::make($request->all(), [
            'tariff_id' => ['required', 'numeric', Rule::exists('tarrif_states', 'tariff_id')
                                                            ->where('status', 2)],
            'amount' => 'required|numeric|min:1',
            'meterNo' => 'required|string',
            'type' => 'required|string|in:self,others'
        ]);

        if ($validator->fails()) {
            return StandardResponse::error(422, 'Validation Error', [
                'validation_error' => $validator->errors(),
            ]);
        }

        if ($request->type === 'self' && (string) $auth_user->meterNo !== (string) $request->meterNo) {

            // Log here

            return StandardResponse::error(
                422,
                'Validation Error: for self mode you must pass your meter number',
                ['meterNo' => $request->meterNo]
            );
        } else if ($request->type === 'others' && (string) $auth_user->meterNo === (string) $request->meterNo) {
            // Log here

            return StandardResponse::error(
                422,
                'Validation Error: for others mode you must pass meter numbers other than yours',
                ['meterNo' => $request->meterNo]
            );
        }

        $meter = Meter::where('meterNo', $request->meterNo)
            ->where('estate_id', $auth_user->estate_id)
            ->first();

        if (!$meter) {
            Logger::error("User $auth_user->id failed to calculate token fees by amount meter not found", [
                'user_id' => $auth_user->id,
                'meter' => $meter,
            ]);

            return StandardResponse::error(401, 'Meter blocked please reach out to estate admin for support', []);
        }

        if (!$meter->isActive()) {
            Logger::error("User $auth_user->id failed to calculate token fees by amount due to blocked meter", [
                'user_id' => $auth_user->id,
                'meter' => $meter,
            ]);

            return StandardResponse::error(401, 'Meter blocked please reach out to estate admin for support', []);
        }

        try {
            $values = $meter->calculateTokenValuesByAmount(
                (int) $request->tariff_id,
                (int) $request->amount,
                $request->receiver_meterNo
            );

            $paymentOptions = payment_option_detail($auth_user->estate_id, $request->amount, 'vending', true);

            $values['utilityAmount'] = $values['arrearsOwed'];
            $values['paymentOptions'] = $paymentOptions;

            Audit::action('token.fees_calculated', $meter, [
                'amount' => $request->amount,
                'tariff_id' => $request->tariff_id,
            ]);

            return StandardResponse::success(200, 'Token values calculated successfully', $values);
        } catch (Exception $e) {
            return StandardResponse::error(422, $e->getMessage());
        }
    }

    public function buy_meter_token(request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'tariff_id' => 'required|integer|exists:tariffs,id',
                'trxref' => 'required_without:ref|string',
                'ref' => 'required_without:trxref|string',
            ]);

            if ($validator->fails()) {
                return StandardResponse::error(code: 422, message: 'Validation error', data: [
                    'validation_error' => $validator->errors()
                ]);
            }


            $trx_id = $request->trxref ?? $request->ref;
            $tariff_id = $request->tariff_id;
            $utility_amount = UtilitiesPayment::where('user_id', Auth::user()->id)
                ->where('status', '!=', 2)
                ->where('type', '=', 'utilities')
                ->sum('amount');

            $auth_user = Auth::user();

            if (!$trx_id) {
                return StandardResponse::error(422, "Transaction reference missing");
            }


            // ============================
            // Check Existing Transaction
            // ============================

            $trx = Transaction::where('trx_id', $trx_id)->where('user_id', Auth::user()->id)->first();

            if (!$trx) {
                return StandardResponse::error(404, 'Resource not found: Invalid transaction reference', []);
            }

            if ($trx->status === 1) {
                return StandardResponse::error(403, 'Transaction yet to be verified or failed', []);
            }

            if ($trx->status === 2) {
                // Transaction already completed - return existing receipt
                $existingCredit = CreditToken::where('trx_id', $trx_id)->first();
                $receipt = TransactionController::getReceiptData($trx->id, Auth::user()->id);

                return StandardResponse::success(200, 'Transaction has previously been completed', [
                    'receipt' => $receipt,
                ]);
            }

            if ($trx->status === 0) {
                $verifier = app()->makeWith(PaymentServiceInterface::class, ['provider' => $trx->pay_type]);
                // Payment ref is same as trx_id for paystack transaction so the switch is harmless whereas remita needs payment ref
                $verifier = $verifier->verifyTransaction($trx->payment_ref);

                if (! $verifier['is_successful']) {

                    $trx->status = 1;
                    Logger::warning("User {$auth_user->id} tried buying a token with a failed transaction {$trx->trx_id}");

                    return StandardResponse::error(403, 'Payment failed please try again', []);
                } else {
                    $trx->status = 3;

                    Logger::warning('Callback and webhook seems to have failed!', [
                        'request' => $request->all(),
                    ]);
                }

                $trx->save();
            }

            $meter = Meter::where('meterNo', Auth::user()->meterNo)
                ->where('estate_id', Auth::user()->estate_id)
                ->first();

            if (!$meter) {
                return StandardResponse::error(404, "Meter not found");
            }

            if (! $meter->isActive()) {
                return StandardResponse::error(403, 'Meter unable to perform this action reach out to your estate admin for support', []);
            }

            $estate = Estate::where('id', Auth::user()->estate_id)->first();
            $duration = $estate->duration ?? null;

            // ============================
            // Optional Utility Settlement
            // ============================

            if ($utility_amount > 0 && in_array($duration, ["weekly", "monthly", "yearly"])) {
                handle_pay_arrears(
                    $trx_id,
                    $auth_user->id,
                    'utilities'
                );
            }

            // ============================
            // Call getNewToken
            // ============================

            // Using "null" for verify since transaction is already verified
            try {
                $meter->getNewToken(
                    $tariff_id,
                    $trx_id,
                    "null",
                    '',
                    'momas_meter'
                );

            } catch (Exception $e) {
                $trx->refresh();
                if ($trx->status !== 2) {
                    throw $e;
                }
            }

            // Get the created CreditToken to retrieve the token
            $credit = CreditToken::where('trx_id', $trx_id)->first();
            $token = $credit->token ?? null;
            $total_paid = $trx->amount;

            // ============================
            // Receipt
            // ============================

            $receipt = TransactionController::getReceiptData($trx->id, Auth::user()->id);

            return StandardResponse::success(code: 200, message: 'Bought token successfully', data:[
                'receipt' => $receipt,
            ]);

        } catch (Exception $e) {

            Logger::error('MeterController error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return StandardResponse::error(code: 500, message: 'An Error Occured', debug: [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
        }
    }


    public function getEmergencyToken(Request $request)
    {
        $auth_user = Auth::user();

        if ($auth_user->role != 0) {
            return StandardResponse::error(403, 'Unauthorized: Only super admins can generate emergency tokens');
        }

        $meter = Meter::where('meterNo', $request->meterNo)->first();

        if (! $meter) {
            return StandardResponse::error(404, 'Meter not found');
        }

        $maxAmount = $meter->getEmergencyTokenMax();

        $validator = Validator::make($request->all(), [
            'meterNo' => ['required', 'integer', Rule::exists('meters', 'meterNo')],
            'tariff_id' => ['required', 'integer', Rule::exists('tariffs', 'id')],
            'amount' => 'required|numeric|min:1|max:' . $maxAmount,
        ]);

        if ($validator->fails()) {
            return StandardResponse::error(422, 'Validation Error', [
                'validation_error' => $validator->errors(),
            ]);
        }

        try {
            $result = EmergencyTokenService::generate(
                $meter,
                (int) $request->tariff_id,
                (int) $request->amount
            );
        } catch (Exception $e) {
            return StandardResponse::error(422, $e->getMessage());
        }

        return StandardResponse::success(200, 'Emergency token generated successfully', $result);
    }

    public function emergency_token_index(Request $request)
    {
        $auth_user = Auth::user();

        if ($auth_user->role != 0) {
            return redirect()->back()->with('error', 'Unauthorized: Only super admins can access emergency tokens');
        }

        $data['estate'] = Estate::all();
        $data['max_emergency_token'] = (int) (app(\App\Services\ConfigManagementService::class)
            ->getConfig('momas-max-emergency-token') ?? config('constants.momas_max_emergency_token'));
        $data['emergency_credit_tokens'] = CreditToken::where('trx_id', 'like', 'emg_ref%')
            ->latest()
            ->paginate(20);

        $data['emergency_logs'] = Logger::where('level', 'critical')
            ->where('message', 'Emergency token generated')
            ->latest()
            ->paginate(20);

        return view('admin.token.emergency-token-view', $data);
    }

    public function retry_meter_token(request $request)
    {

        $amount = $request->amount;
        $meterNo = $request->meterNo;
        $trx_id = $request->trxref;


        $trx = Transaction::where('trx_id', $trx_id)->first();
        if ($trx) {
            return response()->json([
                'status' => false,
                'message' => "Transaction not found, contact our support for more support",
            ], 422);
        }

        if ($trx->status == 2) {
            return response()->json([
                'status' => false,
                'message' => "Transaction already successful, contact our support for more support",
            ], 422);

        }


        $user_wallet = User::where('id', $trx->user_id)->first()->main_wallet;
        if($user_wallet < $trx->amount){
            return response()->json([
                'status' => false,
                'message' => "Insufficient Funds to retry vending",
            ], 422);
        }



        $tariff_index = Tariff::where('id', $trx->tariff_id)->first()->tariff_index ?? null;
        $user = User::where('id', $trx->user_id)->first();
        $meter = Meter::where('user_id', $trx->user_id)->first();
        $need_kct = $meter->NeedKCT;

        $token_gen = TokenGenerationService::generateMeterToken($meter, $tariff_index, $unit, $need_kct);



        if ($meter != null && $meter->NeedKCT == "on") {
            $databody = [
                'meterType' => $meter->KRN2,
                'meterNo' => $meter->meterNo,
                'sgc' => (int)$meter->NewSGC,
                'ti' => $tariff_index, //TRARRRIF INDEX
                'amount' => $trx->unit_amount,
            ];
            $response = Http::withOptions([
                'verify' => false,
                'timeout' => 10,
            ])->post('http://169.239.189.91:19071/tokenGen', $databody);

            if ($response->successful()) {
                $gdata = $response->json();
                $data = json_decode($gdata, true);
                $status = $data['code'] ?? null;

                if ($status == "SUCCESS") {

                    $token = $data['tokens'][0];

                    $kctdatabody = [
                        'meterType' => $meter->KRN1,
                        'tometerType' => $meter->KRN1,
                        'meterNo' => $meter->meterNo,
                        'sgc' => (int)$meter->OldSGC,
                        'tosgc' => (int)$meter->NewSGC,
                        'ti' => $tariff_index,
                        'toti' => 1,
                        'allow' => false,
                        'allowkrn' => true,
                    ];

                    $kct_response = Http::withOptions([
                        'verify' => false,
                        'timeout' => 10,
                    ])->post('http://169.239.189.91:19071/kcttokenGen', $kctdatabody);

                    if ($kct_response->successful()) {
                        $kct = $kct_response->json();
                        $kct_data = json_decode($kct, true);
                        $status = $kct_data['code'] ?? null;

                        if ($status == "SUCCESS") {

                            $met = new MeterToken ();
                            $met->user_id = $trx->user_id;
                            $met->trx_id = $trx->trx_id;
                            $met->meterNo = $meter->meterNo;
                            $met->token = $token;
                            $met->amount = $trx->amount;
                            $met->unit = $trx->unit_amount;
                            $met->kct_tokens = $kct_data['tokens'][0] . "," . $kct_data['tokens'][1];
                            $met->vat = $trx->vat;
                            $met->estate_id = $user->estate_id;
                            $met->status = 2;
                            $met->save();

                            Transaction::where('trx_id', $trx_id)->update(['status' => 2, 'note' => "Tokens generated successfully"]);


                            $data2['full_name'] = $user->first_name . " " . $user->last_name;
                            $data2['address'] = $user->address . "," . $user->city . "," . $user->state;
                            $data2['service'] = "MOMAS METER";
                            $data2['trx_id'] = $trx_id;
                            $data2['token'] = $token;
                            $data2['amount'] = "$trx->amount";
                            $data2['vending_amount'] = "$trx->vending_amount";
                            $data2['vend_amount_kw_per_naira'] = "$trx->unit_amount";
                            $data2['kct_token1'] = $kct_data['tokens'][0];
                            $data2['kct_token2'] = $kct_data['tokens'][1];
                            $data2['vat_amount'] = "$trx->vat";


                            $email = $user->email;
                            $kct_token = $kct_data['tokens'];
                            $kct_token1 = $kct_token[0];
                            $kct_token2 = $kct_token[1];


                            User::where('id', $user->id)->decrement('main_wallet', $trx->amount);


                            send_kct_email_token($email, $token, $amount, $kct_token1, $kct_token2);

                            return response()->json([
                                'status' => true,
                                'data' => $data2
                            ], 200);


                        }
                    } else {


                    }

                }


            } else {

                return response()->json([
                    'status' => false,
                    'message' => "Meter vending failed, Retry again on transaction history"
                ], 422);

            }

        }


        if ($meter != null && $meter->NeedKCT == null) {

            $databody = [
                'meterType' => $meter->KRN2,
                'meterNo' => $meter->meterNo,
                'sgc' => (int)$meter->NewSGC,
                'ti' => $tariff_index,
                'amount' => $trx->unit_amount,
            ];
            $no_kct_response = Http::withOptions([
                'verify' => false,
                'timeout' => 10,
            ])->post('http://169.239.189.91:19071/tokenGen', $databody);


            if ($no_kct_response->successful()) {
                $no_kct = $no_kct_response->json();
                $no_kct_data = json_decode($no_kct, true);
                $status = $no_kct_data['code'] ?? null;

                if ($status == "SUCCESS") {

                    $no_kct_token = $no_kct_data['tokens'][0];
                    $met = new MeterToken ();
                    $met->user_id = $trx->user_id;
                    $met->trx_id = $trx->trx_id;
                    $met->meterNo = $meter->meterNo;
                    $met->token = $no_kct_token;
                    $met->amount = $trx->amount;
                    $met->unit = $trx->unit_amount;
                    $met->vat = $trx->vat;
                    $met->estate_id = $user->estate_id;
                    $met->status = 2;
                    $met->save();

                    Transaction::where('trx_id', $trx_id)->update(['status' => 2, 'note' => "Tokens generated successfully"]);


                    $data['full_name'] = $user->first_name . " " . $user->last_name;
                    $data['address'] = $user->address . "," . $user->city . "," . $user->state;
                    $data['service'] = "MOMAS METER";
                    $data['trx_id'] = $trx_id;
                    $data['token'] = $no_kct_token;
                    $data['amount'] = "$trx->amount";
                    $data['vending_amount'] = "$trx->vending_amount";
                    $data['vend_amount_kw_per_naira'] = "$trx->unit_amount";
                    $data['vat_amount'] = "$trx->vat";

                    $email = $user->email;

                    send_email_token($email, $no_kct_token, $amount);

                    User::where('id', $user->id)->decrement('main_wallet', $trx->amount);


                    return response()->json([
                        'status' => true,
                        'data' => $data
                    ], 200);


                } else {


                    Transaction::where('trx_id', $trx_id)->update([
                        'service_type' => "token Purchase",
                        'service' => "Meter",
                        'status' => 3,
                        'note' => json_encode($no_kct_response)
                    ]);

                    return response()->json([
                        'status' => false,
                        'message' => "Meter vending failed, Retry again on transaction history"
                    ], 422);


                }


            }


        }

        return response()->json([

            'status' => false,
            'message' => "Something went wrong, Contact our support",
        ], 422);


    }


    public function pay_for_others_meter_token(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'tariff_id' => 'required|integer|exists:tariffs,id',
                'trxref' => 'required_without:ref|string',
                'ref' => 'required_without:trxref|string',
                'receiver_meterNo' => 'required|string',
                'utility_amount' => 'nullable|numeric|min:0',
            ]);

            if ($validator->fails()) {

                Logger::error('Validation Error on pay for others', ['data' => $validator->errors()]);
                return StandardResponse::error(code: 422, message: 'Validation error', data: [
                    'validation_error' => $validator->errors()
                ]);
            }

            $trx_id = $request->trxref ?? $request->ref;
            $tariff_id = $request->tariff_id;
            $utility_amount = $request->utility_amount ?? 0;
            $receiver_meterNo = $request->receiver_meterNo;
            $auth_user = Auth::user();

            // $tariff_id = $action_payload['tariff_id'];
            // $unit = $action_payload['vend_amount_kw_per_naira'];
            // $vat = $action_payload['vat_amount'];
            // $vending_amount = $action_payload['vending_amount'];
            // $receiver_meterNo = $action_payload['receiver_meterNo'] ?? '';

            if (!$trx_id) {
                return StandardResponse::error(422, "Transaction reference missing");
            }

            $buyer = Auth::user();

            $receiver_meter = Meter::where('meterNo', $receiver_meterNo)->first();
            if (!$receiver_meter) {
                return StandardResponse::error(404, "Receiver meter not found");
            }

            $trx = Transaction::where('trx_id', $trx_id)->where('user_id', Auth::user()->id)->first();

            $action_payload = [
                'tariff_id'=> $tariff_id,
                'receiver_meterNo' => $receiver_meterNo,
            ];

            $existing_payload = json_decode($trx->action_payload, true);

            $payload = array_merge($action_payload, $existing_payload);
            Transaction::where('trx_id', $trx_id)->update(['action_payload' => json_encode($payload)]);

            if (!$trx) {
                return StandardResponse::error(404, 'Resource not found: Invalid transaction reference', []);
            }

            if ($trx->status === 1) {
                return StandardResponse::error(403, 'Transaction yet to be verified or failed', []);
            }

            if ($trx->status === 2) {
                $receipt = TransactionController::getReceiptData($trx->id, Auth::user()->id, $receiver_meterNo);
                return StandardResponse::success(200, 'Transaction has previously been completed', [
                    'receipt' => $receipt,
                ]);
            }

            if ($trx->status === 0) {
                $verifier = app()->makeWith(PaymentServiceInterface::class, ['provider' => $trx->pay_type]);
                $verifier = $verifier->verifyTransaction($trx->trx_id);

                if (! $verifier['is_successful']) {
                    $trx->status = 1;
                    $trx->save();
                    Logger::warning("User {$auth_user->id} tried buying a token for another meter with a failed transaction {$trx->trx_id}");
                    return StandardResponse::error(403, 'Payment failed please try again', []);
                }
            }

            $meter = Meter::where('meterNo', Auth::user()->meterNo)->where('estate_id', Auth::user()->estate_id)->first();

            if (!$meter) {
                return StandardResponse::error(404, "Meter not found");
            }

            if (! $meter->isActive()) {
                return StandardResponse::error(403, 'Meter unable to perform this action reach out to your estate admin for support', []);
            }

            $estate = Estate::where('id', Auth::user()->estate_id)->first();
            $duration = $estate->duration ?? null;

            if ($utility_amount > 0 && in_array($duration, ["weekly", "monthly", "yearly"])) {
                handle_pay_arrears($trx_id, Auth::user()->id, 'utilities');
            }

            $meter->getNewToken($tariff_id, $trx_id, "null", $receiver_meterNo, 'momas_meter');

            $receipt = TransactionController::getReceiptData($trx->id, Auth::user()->id, $receiver_meterNo);

            return StandardResponse::success(code: 200, message: "Purchased token for another meter successfully", data:['receipt' => $receipt]);

        } catch (\Exception $e) {
            return StandardResponse::error(code: 500, message: 'An error occurred', debug: ['error' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
        }
    }

    public
    function reprint_meter_token(request $request)
    {

        $token = MeterToken::where('status', 2)->where('user_id', Auth::id())->get();

        if ($token->isNotEmpty()) {
            Audit::action('token.viewed', $token->first(), ['context' => 'reprint']);
        }

        return response()->json([
            'status' => true,
            'data' => $token
        ], 200);


    }


    public
    function get_token(request $request)
    {


        $data['token'] = MeterToken::where('id', $request->token_id)->get();

        $viewedToken = $data['token']->first();
        if ($viewedToken) {
            Audit::action('token.viewed', $viewedToken, ['context' => 'reprint']);
        }

        $data['full_name'] = Auth::user()->first_name . " " . Auth::user()->last_name;
        $data['address'] = Auth::user()->address . "," . Auth::user()->city . "," . Auth::user()->state;
        $data['service'] = "Reprint";


        return response()->json([
            'status' => true,
            'data' => $data
        ], 200);

    }


    public function filter_by_estate(request $request)
    {

        if (Auth::user()->role == 0) {

            $data['meters'] = Meter::count();
            $data['meter_lists'] = $this->applyMeterSearch(
                Meter::with(['estate', 'user'])
                    ->orderBy('created_at', 'desc')
                    ->when(trim($request->estate_id ?? '') !== '', fn($q) => $q->where('estate_id', $request->estate_id))
                    ->when($request->filled('meterNo'), fn($q) => $q->where('meterNo', $request->meterNo)),
                $request
            )
                ->paginate('20')
                ->withQueryString();
            $data['estate'] = Estate::where('status', 2)->get();
            return view('admin/meter/meter-lists', $data);

        } elseif (Auth::user()->role == 1) {


        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {

            $data['estate'] = Estate::where('id', Auth::user()->estate_id)->get();
            $data['meters'] = Meter::where('estate_id', Auth::user()->estate_id)->count();
            $data['meter_lists'] = $this->applyMeterSearch(
                Meter::with(['estate', 'user'])
                    ->orderBy('created_at', 'desc')
                    ->where('estate_id', Auth::user()->estate_id)
                    ->when($request->filled('meterNo'), fn($q) => $q->where('meterNo', $request->meterNo)),
                $request
            )
                ->paginate('20')
                ->withQueryString();
            return view('admin/meter/meter-lists', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }

    private function applyMeterSearch($query, $request)
    {
        return $query->when($request->filled('search'), function ($q) use ($request) {
            $term = $request->search;

            $q->where(function ($q) use ($term) {
                $q->where('meterNo', 'like', '%'.$term.'%')
                    ->orWhereHas('estate', fn($eq) => $eq->where('title', 'like', '%'.$term.'%'))
                    ->orWhereHas('user', function ($uq) use ($term) {
                        $uq->where('first_name', 'like', '%'.$term.'%')
                            ->orWhere('last_name', 'like', '%'.$term.'%')
                            ->orWhere('email', 'like', '%'.$term.'%')
                            ->orWhere('phone', 'like', '%'.$term.'%');
                    });
            });
        });
    }

    public function list_meter(request $request)
    {

        if (Auth::user()->role == 0) {

            $data['meters'] = Meter::count();
            $data['meter_lists'] = $this->applyMeterSearch(
                Meter::with(['estate', 'user'])->orderBy('created_at', 'desc'),
                $request
            )
                ->paginate('20')
                ->withQueryString();
            $data['estate'] = Estate::where('status', 2)->get();
            return view('admin/meter/meter-lists', $data);

        } elseif (Auth::user()->role == 1) {


        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {

            $data['meters'] = Meter::where('estate_id', Auth::user()->estate_id)->count();
            $data['meter_lists'] = $this->applyMeterSearch(
                Meter::with(['estate', 'user'])
                    ->orderBy('created_at', 'desc')
                    ->where('estate_id', Auth::user()->estate_id),
                $request
            )
                ->paginate('20')
                ->withQueryString();
            $data['estate'] = Estate::where('id', Auth::user()->estate_id)->get();

            return view('admin/meter/meter-lists', $data);

        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }


    public
    function new_meter()
    {


        if (Auth::user()->role == 0) {

            $data['estate'] = Estate::where('status', 2)->get();
            $data['transformer'] = Transformer::latest()->where('status', 2)->get();
            $data['tariff'] = Tariff::latest()->where('status', 2)->get();
            $data['tariffdual'] = Tariff::latest()->where('isDualTariff', "on")->get();


            return view('admin/meter/new-meter', $data);

        } elseif (Auth::user()->role == 1) {


        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {

            $data['estate'] = Estate::where('id', Auth::user()->estate_id)->first();
            $data['transformer'] = Transformer::latest()->where('estate_id', Auth::user()->estate_id)->get();
            $data['tariff'] = Tariff::latest()->where('status', 2)->where('estate_id', Auth::user()->estate_id)->get();
            $data['tariffdual'] = Tariff::latest()->where('isDualTariff', "on")->get();
            $data['meter'] = TarrifState::where('id', Auth::user()->estate_id)->first();


            return view('admin/meter/new-meter', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }


    public
    function add_new_meter(request $request)
    {

        $ck = Meter::where('meterNo', $request->meterNo)->first()->meterNo ?? null;
        if ($ck == $request->meterNo) {
            return back()->with('error', "Meter Already Exists");
        }

        $orphaned_user = User::where('meterNo', $request->meterNo)->first();

        // According to the system flow a meter must be created before a user thus any user already with a meter
        // number yet to be added (absent on the system) is considered orphaned

        if ($orphaned_user) {
            $orphaned_user->meterNo = null;
            $orphaned_user->meterid = null;

            $orphaned_user->save();
        }

        // Meter::create($request->all());

        // Handles the checkbox for isDualTariff and KCT fields
        $meterData = $request->all();
        $meterData['isDualTariff'] = $request->has('isDualTariff') ? 'on' : null;
        $meterData['NeedKCT'] = $request->has('NeedKCT') ? 1 : 0;

        // Normalize meterModel and CreditTypeID to lowercase for consistency
        if (isset($meterData['meterModel'])) {
            $meterData['meterModel'] = strtolower($meterData['meterModel']);
        }
        if (isset($meterData['CreditTypeID'])) {
            $meterData['CreditTypeID'] = strtolower($meterData['CreditTypeID']);
        }

        // For estate admin (role == 3), force KRN1 and KRN2 to be STS6
        if (Auth::user()->role == 3) {
            $meterData['KRN1'] = 'STS6';
            $meterData['KRN2'] = 'STS6';
        }

        Meter::create($meterData);

        return redirect('admin/meter-list')->with('message', "Meter added successfully");

    }

    public
    function view_meter(request $request)
    {

        $meter = Meter::where('id', $request->id)->first();

        // Estate admins can only view meters from their estate
        if(Auth::user()->role == 3) {
            if($meter->estate_id != Auth::user()->estate_id) {
                return redirect('admin/meter-list')->with('error', 'Unauthorized access');
            }
        }

        if ($meter->NewTariffDual && !$meter->NewTariffDualID) {
            $meter->NewTariffDualID = $meter->NewTariffDual;
        }

        if ($meter->OldTariffDual && !$meter->OldTariffDualID) {
            $meter->OldTariffDualID = $meter->OldTariffDual;
        }

        if ($meter->NewTariffDualID && !$meter->NewTariffDual) {
            $meter->NewTariffDual = $meter->NewTariffDualID;
        }

        if ($meter->OldTariffDualID && !$meter->OldTariffDual) {
            $meter->OldTariffDual = $meter->OldTariffDualID;
        }

        $meter->save();


        $data['estate'] = Estate::where('status', 2)->get();
        $data['transformer'] = Transformer::latest()->where('status', 2)->get();

        // Filter tariffs based on user role
        if(Auth::user()->role == 0) {
            $data['tariff'] = Tariff::latest()->where('status', 2)->get();
        } else {
            $data['tariff'] = Tariff::latest()->where('status', 2)->where('estate_id', Auth::user()->estate_id)->get();
        }

        $data['meter'] = $meter;
        $data['trans_title'] = Transformer::where('id', $data['meter']->TransformerID)->first()->Title ?? null;
        // $data['NewTariffID'] = Tariff::where('id', $data['meter']->NewTariffID)->first()->title ?? null;
        // $data['OldTariffID'] = Tariff::where('id', $data['meter']->OldTariffID)->first()->title ?? null;
        // $data['tariffdual'] = Tariff::latest()->where('isDualTariff', "on")->get();
        // $data['new_tariff_title'] = Tariff::where('id', $data['meter']->NewTariffID)->first()->title ?? "No title set";
        // $data['old_tariff_title'] = Tariff::where('id', $data['meter']->OldTariffID)->first()->title ?? "No title set";

        $data['new_tariff_title'] = "No tariff set";
        $data['old_tariff_title'] = "No tariff set";
        $data['new_gen_tariff_title'] = "No Gen tariff set";
        $data['old_gen_tariff_title'] = "No Gen tariff set";

         if($meter->NewTariffID) {
            // Try to find by ID first
            $newTariff = Tariff::find($meter->NewTariffID);

            // If not found or doesn't belong to meter's estate, try finding by index (for legacy data)
            if(!$newTariff || $newTariff->estate_id != $meter->estate_id) {
                $newTariff = Tariff::where('estate_id', $meter->estate_id)
                    ->where(function ($q) use ($meter) {
                        $q->where('id', $meter->NewTariffID)
                            ->orWhere('tariff_index', $meter->NewTariffID);
                    })
                    ->whereIn('type', ['nepa', 'Grid'])
                    ->first(); // Get first match if multiple tariffs have same index
            }

            $data['new_tariff_title'] = $newTariff
                ? $newTariff->title . " (Index: " . $newTariff->tariff_index . ")"
                : "Tariff ID: " . $meter->NewTariffID;
        }

        if($meter->OldTariffID) {
            // Try to find by ID first
            $oldTariff = Tariff::find($meter->OldTariffID);

            // If not found or doesn't belong to meter's estate, try finding by index (for legacy data)
            if(!$oldTariff || $oldTariff->estate_id != $meter->estate_id) {
                $oldTariff = Tariff::where('estate_id', $meter->estate_id)
                    ->where(function ($q) use ($meter) {
                        $q->where('id', $meter->OldTariffID)
                            ->orWhere('tariff_index', $meter->OldTariffID);
                    })
                    ->whereIn('type', ['nepa', 'Grid'])
                    ->first(); // Get first match if multiple tariffs have same index
            }

            $data['old_tariff_title'] = $oldTariff
                ? $oldTariff->title . " (Index: " . $oldTariff->tariff_index . ")"
                : "Tariff ID: " . $meter->OldTariffID;
        }

        // Handle dual tariff data - use correct column name with ID suffix
        if($meter->NewTariffDualID) {
            // Try to find by ID first
            $newGenTariff = Tariff::find($meter->NewTariffDualID);

            // If not found or doesn't belong to meter's estate, try finding by index (for legacy data)
            if(!$newGenTariff || $newGenTariff->estate_id != $meter->estate_id) {
                $newGenTariff = Tariff::where('estate_id', $meter->estate_id)
                    ->where(function ($q) use ($meter) {
                        $q->where('id',  $meter->NewTariffDualID)
                            ->orWhere('tariff_index',  $meter->NewTariffDualID);
                    })
                    ->whereIn('type', ['gen', 'Off Grid'])
                    ->first(); // Get first match if multiple tariffs have same index
            }

            if($newGenTariff) {
                $title = $newGenTariff->title ?? 'Untitled Tariff';
                $index = $newGenTariff->tariff_index ?? 'N/A';
                $data['new_gen_tariff_title'] = $title . " (Index: " . $index . ")";
            } else {
                $data['new_gen_tariff_title'] = "Gen Tariff ID: " . $meter->NewTariffDualID . " (Not Found)";
            }
        }

        if($meter->OldTariffDualID) {
            // Try to find by ID first
            $oldGenTariff = Tariff::find($meter->OldTariffDualID);

            // If not found or doesn't belong to meter's estate, try finding by index (for legacy data)
            if(!$oldGenTariff || $oldGenTariff->estate_id != $meter->estate_id) {
                $oldGenTariff = Tariff::where('estate_id', $meter->estate_id)
                    ->where(function ($q) use ($meter) {
                        $q->where('id', $meter->OldTariffDualID)
                            ->orWhere('tariff_index', $meter->OldTariffDualID);
                    })
                    ->whereIn('type', ['gen', 'Off Grid'])
                    ->first(); // Get first match if multiple tariffs have same index
            }

            if($oldGenTariff) {
                $title = $oldGenTariff->title ?? 'Untitled Tariff';
                $index = $oldGenTariff->tariff_index ?? 'N/A';
                $data['old_gen_tariff_title'] = $title . " (Index: " . $index . ")";
            } else {
                $data['old_gen_tariff_title'] = "Gen Tariff ID: " . $meter->OldTariffDualID . " (Not Found)";
            }
        }

        $data['transactions'] = CreditToken::latest()->where('meterNo', $data['meter']->meterNo)->where('status', 2)->paginate(20);

        return view('admin/meter/view-meter', $data);

    }


    public function fetchMeterTariffs(Request $request)
        {
            $estate_id = $request->input('estate_id');
            $meterNo = $request->input('meterNo');

            // Find the user and meter
            $user_info = User::where('meterNo', $meterNo)->first();
            if (!$user_info) {
                return 1; // User not found
            }

            // For estate admin, use their estate_id
            if (Auth::user()->role == 3) {
                $estate_id = Auth::user()->estate_id;
            } else {
                $estate_id = $user_info->estate_id ?? $estate_id;
            }

            if ($estate_id == null) {
                return 1; // User not attached to any estate
            }

            // Get the meter details
            $meter = Meter::where('meterNo', $meterNo)->first();
            if (!$meter) {
                return 1; // Meter not found
            }

            // Get only the tariffs assigned to this specific meter
            // Check both column variations (with and without ID suffix)
            $assignedTariffIds = array_filter([
                $meter->NewTariffID,
                $meter->OldTariffID,
                $meter->NewTariffDual,
                $meter->OldTariffDual,
                $meter->NewTariffDualID,
                $meter->OldTariffDualID
            ]);

            if (empty($assignedTariffIds)) {
                return 3; // No tariffs assigned to this meter
            }

            // Fetch only the assigned tariffs
            $tariffs = Tariff::whereIn('id', $assignedTariffIds)
                            ->select('id', 'title', 'type', 'tariff_index')
                            ->get();

            if ($tariffs->isEmpty()) {
                return 2; // Assigned tariffs not found in database
            }

            // Return tariffs along with meter info
            return response()->json([
                'tariffs' => $tariffs,
                'meter' => [
                    'isDualTariff' => $meter->isDualTariff,
                    'NewTariffID' => $meter->NewTariffID,
                    'OldTariffID' => $meter->OldTariffID,
                    'NewTariffDual' => $meter->NewTariffDual,
                    'OldTariffDual' => $meter->OldTariffDual,
                    'NewTariffDualID' => $meter->NewTariffDualID,
                    'OldTariffDualID' => $meter->OldTariffDualID
                ]
            ]);
        }


    public
    function delete_meter(request $request)
    {

        $meter = Meter::where('id', $request->id)->first();

        if (!$meter) {
            return redirect('admin/meter-list')->with('error', "Meter not found");
        }

        // Estate admins can only delete meters from their estate
        if (Auth::user()->role == 3) {
            if ($meter->estate_id != Auth::user()->estate_id) {
                return redirect('admin/meter-list')->with('error', 'You can only delete meters from your estate');
            }
        }

        DB::transaction(function () use ($meter) {
            // Detach the meter from any customer
            User::where('meterNo', $meter->meterNo)->update(['meterNo' => null, 'meterid' => null]);
            User::where('meterid', $meter->id)->update(['meterNo' => null, 'meterid' => null]);

            $meter->user_id = null;
            $meter->save();

            $meter->delete();
        });

        return redirect('admin/meter-list')->with('message', "Meter deleted successfully");

    }

    public
    function update_meter_info(request $request)
    {


        $meter = Meter::find($request->id);

        // Estate admins can only update meters from their estate
        if(Auth::user()->role == 3) {
            if($meter->estate_id != Auth::user()->estate_id) {
                return back()->with('error', 'You can only update meters from your estate');
            }
        }

        // Get all request data
        $updateData = $request->all();

        // Handle checkbox: checked = "on", unchecked = null
        $updateData['isDualTariff'] = $request->has('isDualTariff') ? 'on' : null;
        $updateData['NeedKCT'] = $request->has('NeedKCT') ? 1 : 0;

        // Normalize meterModel and CreditTypeID to lowercase for consistency
        if (isset($updateData['meterModel'])) {
            $updateData['meterModel'] = strtolower($updateData['meterModel']);
        }
        if (isset($updateData['CreditTypeID'])) {
            $updateData['CreditTypeID'] = strtolower($updateData['CreditTypeID']);
        }

        $meter->update($updateData);

        return redirect('admin/meter-list')->with('message', "Meter updated successfully");


    }


    public function migrate_meter_estate(request $request)
    {
        if (Auth::user()->role != 0) {
            return back()->with('error', 'Only super admins can migrate meters between estates');
        }

        $meter = Meter::find($request->meter_id);

        if (!$meter) {
            return back()->with('error', 'Meter not found');
        }

        $new_estate = Estate::find($request->estate_id);

        if (!$new_estate) {
            return back()->with('error', 'Estate not found');
        }

        if ($meter->estate_id == $new_estate->id) {
            return back()->with('error', 'Meter already belongs to this estate');
        }

        $old_estate = Estate::find($meter->estate_id);

        $old_values = [
            'meter_id' => $meter->id,
            'meter_no' => $meter->meterNo,
            'estate_id' => $meter->estate_id,
            'estate_name' => $old_estate->title ?? null,
            'TransformerID' => $meter->TransformerID,
            'OldTariffID' => $meter->OldTariffID,
            'NewTariffID' => $meter->NewTariffID,
            'OldTariffDualID' => $meter->OldTariffDualID,
            'NewTariffDualID' => $meter->NewTariffDualID,
            'customers' => [],
        ];

        $map_tariff = function ($tariff_id, $types, $estate_id) {
            if (!$tariff_id) {
                return null;
            }

            $old_tariff = Tariff::find($tariff_id);

            if (!$old_tariff || !$old_tariff->tariff_index) {
                return null;
            }

            $match = Tariff::where('estate_id', $estate_id)
                ->where('tariff_index', $old_tariff->tariff_index)
                ->whereIn('type', $types)
                ->where('status', 2)
                ->first();

            return $match ? $match->id : null;
        };

        $old_tariff_id = $meter->OldTariffID;
        $new_tariff_id = $meter->NewTariffID;
        $old_tariff_dual_id = $meter->OldTariffDualID;
        $new_tariff_dual_id = $meter->NewTariffDualID;

        $meter->OldTariffID = $map_tariff($old_tariff_id, ['nepa', 'Grid'], $new_estate->id);
        $meter->NewTariffID = $map_tariff($new_tariff_id, ['nepa', 'Grid'], $new_estate->id);
        $meter->OldTariffDualID = $map_tariff($old_tariff_dual_id, ['gen', 'Off Grid'], $new_estate->id);
        $meter->NewTariffDualID = $map_tariff($new_tariff_dual_id, ['gen', 'Off Grid'], $new_estate->id);
        $meter->OldTariffDual = $meter->OldTariffDualID;
        $meter->NewTariffDual = $meter->NewTariffDualID;
        $meter->TransformerID = null;
        $meter->estate_id = $new_estate->id;

        $customer_ids = User::where('id', $meter->user_id)
            ->orWhere('meterid', $meter->id)
            ->orWhere('meterNo', $meter->meterNo)
            ->pluck('id');

        $customers = User::whereIn('id', $customer_ids)->get();

        foreach ($customers as $customer) {
            $old_values['customers'][] = [
                'id' => $customer->id,
                'name' => $customer->first_name . ' ' . $customer->last_name,
                'estate_id' => $customer->estate_id,
                'estate_name' => $customer->estate_name,
            ];
        }

        DB::transaction(function () use ($meter, $customers, $new_estate) {
            $meter->save();

            User::whereIn('id', $customers->pluck('id'))->update([
                'estate_id' => $new_estate->id,
                'estate_name' => $new_estate->title,
            ]);
        });

        $new_values = [
            'meter_id' => $meter->id,
            'meter_no' => $meter->meterNo,
            'estate_id' => $meter->estate_id,
            'estate_name' => $new_estate->title,
            'TransformerID' => $meter->TransformerID,
            'OldTariffID' => $meter->OldTariffID,
            'NewTariffID' => $meter->NewTariffID,
            'OldTariffDualID' => $meter->OldTariffDualID,
            'NewTariffDualID' => $meter->NewTariffDualID,
            'customers' => $customers->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->first_name . ' ' . $c->last_name,
                'estate_id' => $new_estate->id,
                'estate_name' => $new_estate->title,
            ])->values()->all(),
        ];

        $aud = new Auditlog();
        $aud->estate_id = $new_estate->id;
        $aud->user_id = Auth::id();
        $aud->user_type = Auth::user() ? get_class(Auth::user()) : null;
        $aud->user_name = trim(Auth::user()->first_name . ' ' . Auth::user()->last_name);
        $aud->old_values = $old_values;
        $aud->new_values = $new_values;
        $aud->action = 'Meter Estate Migration';
        $aud->action_identifier = 'meter.estate_migrated';
        $aud->description = 'Meter Estate Migration';
        $aud->save();

        return back()->with('message', "Meter and its customer migrated to " . strtoupper($new_estate->title) . " successfully");
    }


    public
    function update_meter(request $request)
    {

        if ($request->meterNo !== null) {
            $m_id = Meter::where('meterNo', $request->meterNo)->first()->id ?? null;

            if ($m_id == null) {
                return back()->with('error', "Meter not found, contact admin");
            }

            Meter::where('meterNo', $request->old_value)->update(['user_id' => null]);

            User::where('id', $request->user_id)->update(['meterNo' => $request->meterNo, 'meterid' => $m_id]);

            Meter::where('meterNo', $request->meterNo)->update(['user_id' => $request->user_id]);

            return back()->with('message', "Meter Attached  successfully");

        }


    }


    // public
    // function meter_deactivate(request $request)
    // {
    //     $meter = Meter::where('id', $request->id)->first();

    //     if (!$meter) {
    //         return redirect('/admin/meter-list')->with('message', 'Meter Deactivated successfully.');
    //     }

    //     // Get the user_id before nullifying
    //     $user_id = $meter->user_id;

    //     // Update meter: set status to blocked (3), remove user assignment and account number
    //     Meter::where('id', $request->id)->update([
    //         'status' => 0,  // 0 = Blocked status
    //         // 'AccountNo' => null
    //     ]);

    //     // If meter was assigned to a customer, remove meter reference from customer
    //     if ($user_id) {
    //         User::where('id', $user_id)->update([
    //             'meterNo' => null
    //         ]);
    //     }

    //     return redirect('/admin/meter-list')->with('message', 'Meter Deactivated successfully.');

    // }


    public
    function meter_activate(request $request)
    {

        $meter = Meter::where('id', $request->id)->first();
        $user = User::where('id', $meter->user_id)->first();
        Meter::where('id', $request->id)->update(['status' => 2, 'user_id' => $user->id]);
        User::where('id', $meter->user_id)->update(['meterNo' => $meter->meterNo]);

        return redirect('/admin/meter-list')->with('message', 'Meter Activated successfully.');


    }


    public function meter_block(request $request)
    {
        Meter::where('id', $request->id)->update(['status' => 0]);

        return redirect('/admin/meter-list')->with('message', 'Meter blocked successfully.');
    }

    public function meter_unblock(request $request)
    {
        Meter::where('id', $request->id)->update(['status' => 2]);

        return redirect('/admin/meter-list')->with('message', 'Meter Unblocked successfully.');
    }

    public
    function vending_properties(request $request)
    {

        $duration = Utility::where('estate_id', Auth::user()->estate_id)->serviceCharge()->first()->duration ?? null;
        $estate_id = Auth::user()->estate_id ?? null;
        $user_id = Auth::id();

        if ($duration == null || $estate_id == null) {
            $minvend = "Not set";
        } else {
            $get_vend = vend($duration, $estate_id, $user_id);
            if ($get_vend == null) {
                $minvend = "Not set";
            } else {
                $minvend = $get_vend;
            }
        }

        $min_pur = Estate::where('id', Auth::user()->estate_id)->first()->min_pur ?? null;

        return response()->json([
            'status' => true,
            'min_purchase' => (int)$min_pur,
            'min_vend' => (int)$minvend
        ]);


    }

    public
    function generate_kct_token(request $request)
    {

        $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
        if ($meter == null) {
            return back()->with('error', "Meter Not found");
        }

        if ($meter->OldSGC == null) {
            return back()->with('error', "Meter Not properly configured");
        }

        $trx = "TRX-" . random_int(000000, 999999);

        $kctdatabody = [
            'meterType' => $meter->KRN1,
            'tometerType' => $meter->KRN1,
            'meterNo' => $request->meterNo,
            'sgc' => (int)$meter->OldSGC,
            'tosgc' => (int)$meter->NewSGC,
            'ti' => 1,
            'toti' => 1,
            'allow' => false,
            'allowkrn' => true,
        ];

        $kct_response = Http::withOptions([
            'verify' => false,
            'timeout' => 10,
        ])->post('http://169.239.189.91:19071/kcttokenGen', $kctdatabody);

        $estate_id = User::where('id', $request->user_id)->first()->estate_id;

        if ($kct_response->successful()) {
            $kct = $kct_response->json();
            $kct_data = json_decode($kct, true);
            $status = $kct_data['code'] ?? null;

            if ($status == "SUCCESS") {

                $vat = TarrifState::where('tariff_id', $request->tariff_id)->where('status', 2)->first()->amount ?? 0;
                $met = new KctMeterToken();
                $met->user_id = $request->user_id;
                $met->meterNo = $request->meterNo;
                $met->NewSGC = $request->NewSGC;
                $met->OldSGC = $request->OldSGC;
                $met->kct_token = $kct_data['tokens'][0] . "," . $kct_data['tokens'][1];
                $met->estate_id = $estate_id;
                $met->save();

                return back()->with('message', "Meter KCT token has been generated");

            }


            return back()->with('error', "An error occurred");


        }


    }

    public
    function generate_meter_token(request $request)
    {


        $trx = "TRX-" . random_int(000000, 999999);


        $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
        $databody = [
            'meterType' => $meter->KRN1,
            'meterNo' => Auth::user()->meterNo,
            'sgc' => (int)$meter->OldSGC,
            'ti' => 1,
            'amount' => $request->amount,
        ];
        $no_kct_response = Http::withOptions([
            'verify' => false,
            'timeout' => 10,
        ])->post('http://169.239.189.91:19071/tokenGen', $databody);

        if ($no_kct_response->successful()) {
            $no_kct = $no_kct_response->json();
            $no_kct_data = json_decode($no_kct, true);
            $status = $no_kct_data['code'] ?? null;

            $user = User::where('id', $request->user_id)->first() ?? null;


            if ($status == "SUCCESS") {

                $vat = TarrifState::where('tariff_id', $request->tariff_id)->where('status', 2)->first()->amount ?? 0;


                $met = new MeterToken ();
                $met->user_id = $request->user_id;
                $met->trx_id = $trx;
                $met->meterNo = $request->MeterNo;
                $met->amount = $request->amount;
                $met->vat = $vat;
                $met->token = $no_kct_data['tokens'][0];
                $met->estate_id = $user->estate_id;
                $met->save();


                $amount = $request->amount;
                $email = $user->email;
                $token = $no_kct_data['tokens'][0];
                send_email_token($email, $token, $amount);

                return back()->with('message', "Meter token has been generated");


            }

            return back()->with('error', "Meter token can not be generated");


        }

        return back()->with('error', "An error occured");

    }


    public
    function detach_meter(request $request)
    {

        Meter::where('meterNo', $request->meterNo)->update(['user_id' => null]);
        User::where('meterNo', $request->meterNo)->update(['meterNo' => null]);

        return back()->with('message', 'Meter has been successfully detached');

    }


    public function fetchTariff(request $request)
    {
        $estate_id = $request->input('estate_id');
        $meterNo = $request->input('meterNo');


        $user_info = User::where('meterNo', $request->meterNo)->first();
        $meter = Meter::where('meterNo', $meterNo)->first();
        $estate_id = $user_info->estate_id ?? null;
        if ($estate_id == null) {
            return 1;
        }

        $title = Tariff::where('estate_id', $user_info->estate_id)->first()->title ?? null;
        if ($title == null) {
            return 2;
        }

        $tariffs = Tariff::where('estate_id', $user_info->estate_id)
            ->where(function ($q) use ($meter) {
                $q->whereIn('id', [$meter->NewTariffID, $meter->NewTariffDualID])
                    ->orWhereIn('tariff_index', [$meter->NewTariffID, $meter->NewTariffDualID]);
            })
            ->get(['id', 'title', 'type']);

        return response()->json(['tariffs' => $tariffs, 'meter' => [$meter->NewTariffID, $meter->NewTariffDualID]]);
    }


    public function request_meter(request $request)
    {


        $ck_email = MeterRequest::where('email', $request->email)->where('status', 0)->first() ?? null;
        if ($ck_email) {


            return response()->json([
                'status' => false,
                'message' => "Your request is processing...."
            ], 200);


        } else {

            $met = new MeterRequest();
            $met->user_id = Auth::user()->id;
            $met->email = $request->email;
            $met->fullName = $request->fullName;
            $met->phoneNumber = $request->phoneNumber;
            $met->address = $request->address;
            $met->save();

            Audit::action('meter.requested', $met, ['estate_id' => Auth::user()->estate_id]);

            return response()->json([
                'status' => true,
                'message' => "We have received your request, We will get back to you shortly"
            ], 200);

        }
    }


    public function meter_report(request $request)
    {

        if (Auth::user()->role == 0) {

            $data['meters'] = Meter::count();
            $data['meter_lists'] = Meter::orderBy('created_at', 'desc')->paginate('20');
            $data['estate'] = Estate::where('status', 2)->get();
            return view('admin/report/metersreport', $data);

        } elseif (Auth::user()->role == 1) {


        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {

            $data['meters'] = Meter::where('estate_id', Auth::user()->estate_id)->count();
            $data['meter_lists'] = Meter::orderBy('created_at', 'desc')->where('estate_id', Auth::user()->estate_id)->paginate('20');
            $data['estate'] = Estate::where('id', Auth::user()->estate_id)->get();

            return view('admin/report/metersreport', $data);

        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }



    }

    public function meter_transaction_report(request $request)
    {
        if (Auth::user()->role == 0) {
            $data['total_amount'] = (float) CreditToken::where('status', 2)->sum('amount');
            $data['total_vat'] = (float) CreditToken::where('status', 2)->sum('vatAmount');
            $data['total_units'] = (float) CreditToken::where('status', 2)->sum('unitkwh');

            $data['meter_transactions'] = CreditToken::with(['user:id,first_name,last_name,email,phone'])
                ->where('status', 2)
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            $data['estate'] = Estate::where('status', 2)->get(['id', 'title']);

            return view('admin/report/meter-transaction-report', $data);

        } elseif (Auth::user()->role == 1) {
        } elseif (Auth::user()->role == 2) {
        } elseif (Auth::user()->role == 3) {

            $data['total_amount'] = (float) CreditToken::where('estate_id', Auth::user()->estate_id)
                ->where('status', 2)
                ->sum('amount');

            $data['total_vat'] = (float) CreditToken::where('estate_id', Auth::user()->estate_id)
                ->where('status', 2)
                ->sum('vatAmount');

            $data['total_units'] = (float) CreditToken::where('estate_id', Auth::user()->estate_id)
                ->where('status', 2)
                ->sum('unitkwh');

            $data['meter_transactions'] = CreditToken::with(['user:id,first_name,last_name,email,phone'])
                ->where('estate_id', Auth::user()->estate_id)
                ->where('status', 2)
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return view('admin/report/meter-transaction-report', $data);

        } elseif (Auth::user()->role == 4) {
        } elseif (Auth::user()->role == 5) {
        } else {
        }
    }

    public function search_meter_transactions_report(Request $request)
    {
        $search = $request->search;

        $query = CreditToken::with(['user:id,first_name,last_name,email,phone'])
            ->where('status', 2)
            ->when(Auth::user()->role == 3, fn($q) => $q->where('estate_id', Auth::user()->estate_id));

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('meterNo', 'like', '%' . $search . '%')
                    ->orWhere('trx_id', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $data['meter_transactions'] = (clone $query)->orderBy('created_at', 'desc')->paginate(20)->withQueryString();
        $data['total_amount'] = (float) (clone $query)->sum('amount');
        $data['total_vat'] = (float) (clone $query)->sum('vatAmount');
        $data['total_units'] = (float) (clone $query)->sum('unitkwh');

        return view('admin.report.meter-transaction-report', $data);
    }

    public function search_meter_transactions(request $request)
    {
        if (!in_array(Auth::user()->role, [0, 3])) {
            return back()->with('error', 'Unauthorized access');
        }

        $meterNo = $request->meter_no;
        $startofday = $request->from;
        $endofday = $request->to;
        $estateId = $request->estate_id;

        $query = CreditToken::with(['user:id,first_name,last_name,email,phone'])
            ->where('status', 2)
            ->when(Auth::user()->role == 3, fn($q) => $q->where('estate_id', Auth::user()->estate_id))
            ->when(Auth::user()->role == 0 && $estateId, fn($q) => $q->where('estate_id', $estateId));

        if ($startofday && $endofday) {
            $query->whereBetween('created_at', [$startofday . ' 00:00:00', $endofday . ' 23:59:59']);
        }

        if ($meterNo) {
            $query->where('meterNo', 'LIKE', '%' . $meterNo . '%');
        }

        $data['meter_transactions'] = $query->orderBy('created_at', 'desc')
            ->take(50000)
            ->paginate(50);

        $data['total_amount'] = $query->sum('amount');
        $data['total_vat'] = $query->sum('vatAmount');
        $data['total_units'] = $query->sum('unitkwh');
        $data['from_date'] = $startofday;
        $data['to_date'] = $endofday;
        $data['meterNo'] = $meterNo;
        $data['estate_id'] = $estateId;
        $data['estate'] = Estate::where('status', 2)->get(['id', 'title']);

        return view('admin/report/meter-transaction-report', $data);
    }

    private function baseNotVendedMetersQuery($from = null, $to = null)
    {
        $query = Meter::with([
                'user:id,first_name,last_name,email,phone,estate_id,estate_name,status,created_at',
                'estate:id,title',
            ])
            ->whereNotNull('user_id')
            ->whereNotNull('meterNo')
            ->whereHas('user', fn ($q) => $q->where('role', 2))
            ->notVended($from, $to);

        if (Auth::user()->role == 3) {
            $query->where('meters.estate_id', Auth::user()->estate_id);
        }

        return $query;
    }

    private function notVendedSummary($query)
    {
        return [
            'total_meters' => (clone $query)->count(),
            'total_customers' => (clone $query)->distinct()->count('user_id'),
            'total_estates' => (clone $query)->distinct()->count('estate_id'),
        ];
    }

    public function non_vended_customers_report(request $request)
    {
        if (!in_array(Auth::user()->role, [0, 3])) {
            abort(403);
        }

        $query = $this->baseNotVendedMetersQuery();

        $data = $this->notVendedSummary($query);
        $data['from_date'] = null;
        $data['to_date'] = null;
        $data['meterNo'] = null;
        $data['estate_id'] = null;
        $data['meters'] = $query->orderBy('meterNo')->paginate(20);
        $data['estate'] = Estate::where('status', 2)->get(['id', 'title']);

        return view('admin/report/customers-not-vended-report', $data);
    }

    public function search_non_vended_customers_report(Request $request)
    {
        if (!in_array(Auth::user()->role, [0, 3])) {
            abort(403);
        }

        $search = $request->search;

        $query = $this->baseNotVendedMetersQuery();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('meterNo', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%')
                            ->orWhere('phone', 'like', '%' . $search . '%');
                    });
            });
        }

        $data = $this->notVendedSummary($query);
        $data['from_date'] = null;
        $data['to_date'] = null;
        $data['meterNo'] = null;
        $data['estate_id'] = null;
        $data['meters'] = $query->orderBy('meterNo')->paginate(20)->withQueryString();
        $data['estate'] = Estate::where('status', 2)->get(['id', 'title']);

        return view('admin/report/customers-not-vended-report', $data);
    }

    public function search_non_vended_customers(Request $request)
    {
        if (!in_array(Auth::user()->role, [0, 3])) {
            return back()->with('error', 'Unauthorized access');
        }

        $meterNo = $request->meter_no;
        $startofday = $request->from;
        $endofday = $request->to;
        $estateId = $request->estate_id;

        $query = $this->baseNotVendedMetersQuery($startofday, $endofday);

        if (Auth::user()->role == 0 && $estateId) {
            $query->where('meters.estate_id', $estateId);
        }

        if ($meterNo) {
            $query->where('meterNo', 'LIKE', '%' . $meterNo . '%');
        }

        $data = $this->notVendedSummary($query);
        $data['meters'] = $query->orderBy('meterNo')
            ->paginate(50)
            ->withQueryString();
        $data['from_date'] = $startofday;
        $data['to_date'] = $endofday;
        $data['meterNo'] = $meterNo;
        $data['estate_id'] = $estateId;
        $data['estate'] = Estate::where('status', 2)->get(['id', 'title']);

        return view('admin/report/customers-not-vended-report', $data);
    }

}
