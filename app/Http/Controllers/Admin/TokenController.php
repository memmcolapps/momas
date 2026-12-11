<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Transaction\TransactionController;
use App\Models\Auditlog;
use App\Models\ClearcreditToken;
use App\Models\CompensationToken;
use App\Models\CreditToken;
use App\Models\Estate;
use App\Models\KctToken;
use App\Models\Meter;
use App\Models\MeterToken;
use App\Models\Setting;
use App\Models\TamperToken;
use App\Models\Tariff;
use App\Models\TarrifState;
use App\Models\TokenLedger;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UtilitiesPayment;
use App\Models\PostpaidAccumulationPayment;
use App\Services\LedgerService;
use App\Services\PaystackPaymentService;
use App\Services\RemitaPaymentService;
use App\Services\StandardResponse;
use App\Services\VatCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\Logger;
use Illuminate\Support\Str;
use Lcobucci\JWT\Exception;


class TokenController extends Controller
{


    public function credit_token_index()
    {
        if (Auth::user()->role == 0) {
            $data['estate'] = Estate::all();
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['preview'] = null;
            $data['credit_tokens'] = CreditToken::query()
                ->join('transactions', 'transactions.trx_id', '=', 'credit_tokens.trx_id')
                ->join('estates', 'estates.id', '=', 'credit_tokens.estate_id')
                ->join('users', 'users.id', '=', 'transactions.user_id')
                ->select([
                    DB::raw('COALESCE(NULLIF(TRIM(credit_tokens.receiver_meterNo), ""), credit_tokens.meterNo) AS "owner_meterNo"'),
                    'credit_tokens.meterNo as meterNo',
                    'users.first_name as firstname',
                    'users.last_name as lastname',
                    'estates.title as title',
                    'transactions.service as service',
                    'transactions.service_type as service_type',
                    'transactions.amount as amount',
                    'credit_tokens.tariff_id as tariff_id',
                    'credit_tokens.unitkwh as unitkwh',
                    'credit_tokens.status as status',
                    'credit_tokens.created_at as created_at',
                ])
                ->latest()
                ->paginate(20);

            return view('admin.token.credit-token-view', $data);

        } elseif (Auth::user()->role == 3) {
            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['preview'] = null;
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['credit_tokens'] = CreditToken::query()
                ->join('transactions', 'transactions.trx_id', '=', 'credit_tokens.trx_id')
                ->join('estates', 'estates.id', '=', 'credit_tokens.estate_id')
                ->join('users', 'users.id', '=', 'transactions.user_id')
                ->where('credit_tokens.estate_id', Auth::user()->estate_id)
                ->select([
                    DB::raw('COALESCE(NULLIF(TRIM(credit_tokens.receiver_meterNo), ""), credit_tokens.meterNo) AS "owner_meterNo"'),
                    'credit_tokens.meterNo as meterNo',
                    'users.first_name as firstname',
                    'users.last_name as lastname',
                    'estates.title as title',
                    'transactions.service as service',
                    'transactions.service_type as service_type',
                    'transactions.amount as amount',
                    'credit_tokens.tariff_id as tariff_id',
                    'credit_tokens.unitkwh as unitkwh',
                    'credit_tokens.status as status',
                    'credit_tokens.created_at as created_at',
                ])
                ->latest()
                ->paginate(20);

            return view('admin.token.credit-token-view', $data);
        }
    }


    public function search_credit_token(Request $request)
    {
        $search = $request->search;
        $trxId = $request->trx_id;

        if (Auth::user()->role == 0) {
            $data['estate'] = Estate::all();
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['preview'] = null;

            $query = CreditToken::query();
        } elseif (Auth::user()->role == 3) {
            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['preview'] = null;

            $query = CreditToken::where('estate_id', Auth::user()->estate_id);
        }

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

        if ($trxId) {
            $query->where('trx_id', $trxId);
        }

        $data['credit_tokens'] = $query->latest()->paginate(20)->withQueryString();

        return view('admin.token.credit-token-view', $data);
    }


    /**
     * Retry module: list all transactions stuck at status 0 (payment pending)
     * or status 3 (service pending) so they can be retried.
     */
    public function retry_token_transactions_index(Request $request)
    {
        if (Auth::user()->role !== 0) {
            return back()->with('error', 'Unauthorized');
        }

        $query = Transaction::whereIn('status', [
            TransactionStatus::PAYMENT_PENDING->value,
            TransactionStatus::SERVICE_PENDING->value,
        ]);

        $search = $request->search;
        $trxId = $request->trx_id;
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('trx_id', 'like', '%' . $search . '%')
                    ->orWhereHas('creditToken', function ($q) use ($search) {
                        $q->where('meterNo', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($trxId) {
            $query->where('trx_id', $trxId);
        }

        $data['transactions'] = $query->with(['creditToken', 'user', 'estate'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.token.retry-token-view', $data);
    }

    /**
     * Retry a stuck credit token transaction. Mirrors the retry_credit_token
     * flow on TransactionController: verify payment for status 0/1, credit the
     * wallet, then generate the token. If the meter is not dual tariff and no
     * tariff can be resolved from the transaction, fall back to the meter's
     * single tariff (NewTariffID, then OldTariffID).
     */
    public function retry_credit_token_web(Request $request)
    {
        try {
            if (Auth::user()->role !== 0) {
                return back()->with('error', 'Unauthorized');
            }

            $trx_id = $request->trx_id;

            $trx = Transaction::where('trx_id', $trx_id)->first();

            if (! $trx) {
                return back()->with('error', 'Resource not found: Invalid transaction reference');
            }

            if ($trx->status === 2) {
                return redirect("admin/recepit?trx_id=$trx_id&type=credit_token");
            }

            $paystack = new PaystackPaymentService();
            $user = User::find($trx->user_id);

            if ($trx->status === 0) {
                $verify = $paystack->verifyTransaction($trx_id);

                if (! isset($verify['is_successful']) || ! $verify['is_successful']) {
                    $trx->status = 1;
                    $trx->save();
                    Logger::warning("retry_credit_token_web: payment re-verification failed for {$trx_id}");

                    return back()->with('error', 'Transaction failed');
                }

                $user && $user->creditWallet($trx->vending_amount ?? $trx->amount);
                $trx->status = 3;
                $trx->wallet_creditted = $trx->vending_amount ?? $trx->amount;
                $trx->save();
            }

            if ($trx->status === 1) {
                $verify = $paystack->verifyTransaction($trx_id);

                if (! isset($verify['is_successful']) || ! $verify['is_successful']) {
                    return back()->with('error', 'Transaction failed');
                }

                $user && $user->creditWallet($trx->vending_amount ?? $trx->amount);
                $trx->status = 3;
                $trx->wallet_creditted = $trx->vending_amount ?? $trx->amount;
                $trx->save();
            }

            if (! $user) {
                return back()->with('error', 'User not found for this transaction');
            }

            $meter = Meter::where('user_id', $trx->user_id)->first();

            if (! $meter) {
                return back()->with('error', 'Meter not found for this transaction');
            }

            $action_payload = json_decode($trx->action_payload, true) ?? [];
            $tariff_id = $trx->tariff_id ?? ($action_payload['tariff_id'] ?? null);
            $receiver_meterNo = $action_payload['receiver_meterNo'] ?? '';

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
                return back()->with('error', 'Unable to determine tariff for this transaction');
            }

            try {
                $meter->getNewToken($tariff_id, $trx_id, 'null', $receiver_meterNo, 'momas_meter');

                $shouldDebit = $trx->pay_type !== 'wallet' || (float) $trx->wallet_creditted > 0;

                if ($shouldDebit) {
                    $user->debitWallet($trx->vending_amount ?? $trx->amount);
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

                return back()->with('error', 'Token Retry Failed: ' . $e->getMessage());
            }

            return redirect("admin/recepit?trx_id=$trx_id&type=credit_token");
        } catch (Exception $e) {
            Logger::error('retry_credit_token_web error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'An Error Occurred: ' . $e->getMessage());
        }
    }


    public function clear_credit_token_index()
    {


        if (Auth::user()->role == 0) {


            $data['estate'] = Estate::all();
            $data['preview'] = null;
            $data['credit_tokens'] = ClearcreditToken::latest()->paginate('50');
            $data['amount'] = Setting::where('id', 1)->first()?->clear_credit_fee ?? 0;

            return view('admin.token.clear-credit-token-view', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {


            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['preview'] = null;
            $data['credit_tokens'] = ClearcreditToken::latest()->where('estate_id', Auth::user()->estate_id)->paginate('50');
            $data['amount'] = Setting::where('id', 1)->first()?->clear_credit_fee ?? 0;


            return view('admin.token.clear-credit-token-view', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }


    public function compensation_index()
    {


        if (Auth::user()->role == 0) {


            $data['estate'] = Estate::all();
            $data['preview'] = null;
            $data['credit_tokens'] = CompensationToken::latest()->paginate('50');

            return view('admin.token.compensation-token-view', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {


            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['preview'] = null;
            $data['credit_tokens'] = CompensationToken::latest()->where('estate_id', Auth::user()->estate_id)->paginate('50');

            return view('admin.token.compensation-token-view', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }

    public function tamper_index()
    {


        if (Auth::user()->role == 0) {


            $data['estate'] = Estate::all();
            $data['preview'] = null;
            $data['tamper_amount'] = Setting::where('id', 1)->first()?->clear_tamper_fee ?? 0;
            $data['credit_tokens'] = TamperToken::latest()->paginate('50');


            return view('admin.token.tamper-token-view', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {


            $data['estate_id'] = Auth::user()->estate_id;
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['preview'] = null;
            $data['tamper_amount'] = Setting::where('id', 1)->first()?->clear_tamper_fee ?? 0;
            $data['tamper_tokens'] = TamperToken::latest()->where('estate_id', Auth::user()->estate_id)->paginate('50');

            return view('admin.token.tamper-token-view', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }




    public function kct_token_index()
    {


        if (Auth::user()->role == 0) {


            $data['estate'] = Estate::all();
            $data['preview'] = null;
            $data['credit_tokens'] = KctToken::latest()->paginate('50');
            $data['kct_amount'] = Setting::where('id', 1)->first()?->kct_fee ?? 0;


            return view('admin.token.kct-token-view', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {


            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['preview'] = null;
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['kct_amount'] = Setting::where('id', 1)->first()?->kct_fee ?? 0;
            $data['credit_tokens'] = KctToken::latest()->where('estate_id', Auth::user()->estate_id)->paginate('50');

            return view('admin.token.kct-token-view', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }


    // Check if meter has dual tariff capability
    public function check_meter_dual_tariff(Request $request)
    {
        $meterNo = $request->meterNo;
        $meter = Meter::where('meterNo', $meterNo)->first();

        if (!$meter) {
            return response()->json(['isDualTariff' => false]);
        }

        // Check if meter has dual tariff (on/true) or not
        $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);

        return response()->json(['isDualTariff' => $isDualTariff]);
    }


    //Validate
    public function validate_compensation_meter(request $request)
    {
        Logger::info('validate_compensation_meter', [
            'request' => $request->all(),
        ]);

        if (Auth::user()->role == 0) {

            $estate_id = Estate::where('id', $request->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;

            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            $tariffAmount = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->amount ?? 0;
            $vat = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $request->amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            if($vat  == 0 ){
                $vatAmount = 0;
                $costOfUnit = $request->amount;
            }else{
                $vatAmount = $calculator->calculateVatAmount($params);
                $costOfUnit = $calculator->calculateCostOfUnit($params);
            }

            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);

            if ($tariffPerKWatt < 1) {
                return back()->with('error', 'Kwh purchase cannot be less than 1 KWh. Please increase the amount entered.');
            }



            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->first();
            $data['preview'] = "on";
            $data['amount'] = $request->amount;
            $data['vat'] = $vat;
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['credit_tokens'] = CreditToken::latest()->paginate('50');

            // Get tariff_index from Tariff model
            try {
                $tariff = Tariff::find($request->tariff_id);
                $data['tarrif_index'] = $tariff ? $tariff->tariff_index : null;
                $data['tariff_id'] = $request->tariff_id;
                if ($data['tarrif_index'] === null) {
                    return back()->with('error', 'Tariff Index is not set for the selected tariff. Please contact admin to set it in tariff configuration.');
                }
            } catch (\Exception $e) {
                return back()->with('error', 'Error retrieving tariff index: ' . $e->getMessage());
            }

            Logger::info('CompensationToken data returned', $data);

            return view('admin.token.compensation-token-view', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {


            $estate_id = Estate::where('id', $request->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;

            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            $tariffAmount = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->amount ?? 0;
            $vat = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $request->amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            $vatAmount = $calculator->calculateVatAmount($params);
            $costOfUnit = $calculator->calculateCostOfUnit($params);
            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);

            if ($tariffPerKWatt < 1) {
                return back()->with('error', 'Kwh purchase cannot be less than 1 KWh. Please increase the amount entered.');
            }

            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->first();
            $data['amount'] = $request->amount;
            $data['vat'] = $vat;
            $data['estate_name'] = Auth::user()->estate_id; // Estate Admin uses their assigned estate ID
            $data['credit_tokens'] = CreditToken::latest()->where('estate_id', Auth::user()->estate_id)->paginate('50');
            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['preview'] = "on";

            // Get tariff_index from Tariff model
            try {
                $tariff = Tariff::find($request->tariff_id);
                $data['tarrif_index'] = $tariff ? $tariff->tariff_index : null;
                $data['tariff_id'] = $request->tariff_id;
                if ($data['tarrif_index'] === null) {
                    return back()->with('error', 'Tariff Index is not set for the selected tariff. Please contact admin to set it in tariff configuration.');
                }
            } catch (\Exception $e) {
                return back()->with('error', 'Error retrieving tariff index: ' . $e->getMessage());
            }


            Logger::info('CompensationToken data returned', $data);

            return view('admin.token.compensation-token-view', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }

    public function validate_clear_credit_meter(request $request)
    {

        Logger::info('validate_clear_credit_meter called', [
            'user_id' => Auth::id(),
            'user_role' => Auth::user()->role ?? null,
            'request' => $request->all(),
        ]);

        if (Auth::user()->role == 0) {


            $estate_id = $request->estate_id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;

            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            $tariffAmount = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->amount ?? 0;
            $vat = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $request->amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            $vatAmount = $calculator->calculateVatAmount($params);
            $costOfUnit = $calculator->calculateCostOfUnit($params);
            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);

            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->first();
            $data['preview'] = "clear_credit";
            $data['amount'] = $request->amount;
            $data['vat'] = $vat;
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['tariff_id'] = $request->tariff_id;
            $data['credit_tokens'] = ClearcreditToken::latest()->paginate('50');

            // Log all data before returning the view
            Logger::info('Clear credit token preview data', $data);

            return view('admin.token.clear-credit-preview', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {



            $estate_id = $request->estate_id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;

            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            $tariffAmount = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->amount ?? 0;
            $vat = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $request->amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            $vatAmount = $calculator->calculateVatAmount($params);
            $costOfUnit = $calculator->calculateCostOfUnit($params);
            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);

            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['tarrif_amount'] = $tariffAmount;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->first();
            $data['amount'] = $request->amount;
            $data['vat'] = $vat;
            $data['estate_name'] = $request->estate_id;
            $data['tariff_id'] = $request->tariff_id;
            $data['credit_tokens'] = ClearcreditToken::latest()->where('estate_id', Auth::user()->estate_id)->paginate('50');
            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['preview'] = "clear_credit";

            // Log all data before returning the view
            Logger::info('Clear credit token preview data', $data);

            return view('admin.token.clear-credit-preview', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }

    public function validate_meter(request $request)
    {

        Logger::info('validate_meter called', [
            'user_id' => Auth::id(),
            'user_role' => Auth::user()->role ?? null,
            'request' => $request->all(),
        ]);

        $momas_min_vend = config('constants.momas_minimum_vend');

        if (Auth::user()->role == 0) {


            $estate_id = Estate::where('id', $request->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;

            $meter_handler = handle_block_meter($meter->meterNo, true, log_data: $request->all());
            if ($meter_handler) return $meter_handler;


            $user = User::where('meterNo', $request->meterNo)->first() ?? null;

            $ck_meter = Meter::where('MeterNo', $request->meterNo)->first() ?? null;

            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->first()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }

            backfill_utility_payments($user->id, $estate_id);

            if ($request->amount < $momas_min_vend) {
                return back()->with('error', 'Amount can not be less than NGN ' . $momas_min_vend);
            }

            try {
                $values = $meter->calculateTokenValuesByAmount(
                    (int) $request->tariff_id,
                    (int) $request->amount,
                    $request->receiver_meterNo ?? null
                );

                $values['utilityAmount'] = $values['arrearsOwed'];
            } catch (\Exception $e) {
                return back()->with('error', $e->getMessage());
            }

            $est = Estate::where('id', $estate_id)->first();
            $min_pur = $est->getUserMinPur($user->id) ?? null;

            if ($values['vendingAmount'] < $min_pur) {
                return back()->with("error", "Amount after charges can't be less than " . $min_pur);
            }

            $data['vatAmount'] = $values['vatAmount'];
            $data['costOfUnit'] = $values['vendingAmount'];
            $data['tariffPerKWatt'] = $values['unit'];
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = $est;
            $data['preview'] = "on";
            $data['amount'] = $request->amount;
            $data['vat'] = $values['vat'];
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['tarrif_amount'] = $values['tariffAmount'];
            $data['utility_owed'] = $values['utilityOwed'];
            $data['arrears_owed'] = $values['arrearsOwed'];
            $data['serviceFee'] = $values['serviceFee'];
            $data['estateFee'] = $values['estateFee'];
            $data['fixedCharge'] = $values['fixedCharge'];

            // Get tariff_index from Tariff model
            $tariff = Tariff::find($request->tariff_id);
            $data['tarrif_index'] = $tariff ? $tariff->tariff_index : null;
            $data['tariff_id'] = $request->tariff_id;

            if ($data['tarrif_index'] === null) {
                return back()->with('error', 'Tariff Index is not set for the selected tariff. Please contact admin to set it (1-99) in tariff configuration.');
            }

            $data['credit_tokens'] = CreditToken::latest()->paginate('50');

            // Log all data before returning the view
            Logger::info('Credit token preview data', $data);

            return view('admin.token.credit-token-preview', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {

            $estate_id = Estate::where('id', Auth::user()->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;
            $ck_meter = Meter::where('MeterNo', $request->meterNo)->first() ?? null;
            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->first()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }


            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }

            // Estate Admin already has $estate_id from line 634 (Auth::user()->estate_id)
            // No need to get from request

            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }

            // if ($request->amount < 1000) {
            //     return back()->with('error', 'Amount can not be less than NGN 1,000');
            // }

            if ($request->amount < $momas_min_vend) {
                return back()->with('error', 'Amount can not be less than NGN ' . $momas_min_vend);
            }

            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }

            backfill_utility_payments($user->id, $estate_id);


            try {
                $values = $meter->calculateTokenValuesByAmount(
                    (int) $request->tariff_id,
                    (int) $request->amount,
                    $request->receiver_meterNo ?? null
                );

                $values['utilityAmount'] = $values['arrearsOwed'];
            } catch (\Exception $e) {
                return back()->with('error', $e->getMessage());
            }

            $est = Estate::where('id', $estate_id)->first();
            $min_pur = $est->getUserMinPur($user->id) ?? null;

            if ($values['vendingAmount'] < $min_pur) {
                return back()->with("error", "Amount after charges can't be less than " . $min_pur);
            }

            $data['vatAmount'] = $values['vatAmount'];
            $data['costOfUnit'] = $values['vendingAmount'];
            $data['tariffPerKWatt'] = $values['unit'];
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = $est;
            $data['preview'] = "on";
            $data['amount'] = $request->amount;
            $data['vat'] = $values['vat'];
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $estate_id;
            $data['tarrif_amount'] = $values['tariffAmount'];
            $data['utility_owed'] = $values['utilityOwed'];
            $data['arrears_owed'] = $values['arrearsOwed'];
            $data['serviceFee'] = $values['serviceFee'];
            $data['estateFee'] = $values['estateFee'];
            $data['fixedCharge'] = $values['fixedCharge'];

            // Get tariff_index from Tariff model
            $tariff = Tariff::find($request->tariff_id);
            $data['tarrif_index'] = $tariff ? $tariff->tariff_index : null;
            $data['tariff_id'] = $request->tariff_id;

            if ($data['tarrif_index'] === null) {
                return back()->with('error', 'Tariff Index is not set for the selected tariff. Please contact admin to set it (1-99) in tariff configuration.');
            }

            $data['credit_tokens'] = CreditToken::latest()->paginate('50');

            // Log all data before returning the view
            Logger::info('Credit token preview data', $data);

            return view('admin.token.credit-token-preview', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }

    public function validate_kct_meter(request $request)
    {

            Logger::info('validate_kct_meter called', [
            'user_id' => Auth::id(),
            'user_role' => Auth::user()->role ?? null,
            'request' => $request->all(),
        ]);


        if (Auth::user()->role == 0) {


            $estate_id = Estate::where('id', $request->estate_id)->firstOrFail()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->firstOrFail() ?? null;
            $user = User::where('meterNo', $request->meterNo)->firstOrFail() ?? null;

            $ck_meter = Meter::where('MeterNo', $request->meterNo)->firstOrFail() ?? null;
            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->firstOrFail()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter->NeedKCT == null || $ck_meter->NeedKCT == 0) {
                return back()->with('error', 'NeedKCT is not activated for meter');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }

            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }

            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            // Determine tariff type based on meter's dual tariff capability
            $tariff_type = $request->tariff_type ?? 'nepa';  // Default to nepa if not specified

            // Determine which tariff IDs to use
            $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);

            if ($isDualTariff && $tariff_type === 'gen') {
                // Use Generator (Dual) tariff IDs
                $newTariffID = $meter->NewTariffDualID;
                $oldTariffID = $meter->OldTariffDualID;
            } else {
                // Use NEPA tariff IDs (default)
                $newTariffID = $meter->NewTariffID;
                $oldTariffID = $meter->OldTariffID;
            }

            // Get tariff amount from TarrifState using the determined tariff ID
            $tariffState = TarrifState::where('tariff_id', $newTariffID ?? $oldTariffID)->where('estate_id', $estate_id)->where('status', 2)->firstOrFail();
            $tariffAmount = $tariffState->amount ?? 0;
            $vat = $tariffState->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $request->amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            $vatAmount = $calculator->calculateVatAmount($params);
            $costOfUnit = $calculator->calculateCostOfUnit($params);
            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);


            $est = Estate::where('id', $estate_id)->firstOrFail();
            if ($est->charge_fee < 0) {

                $fee_in_percent = $est->charge_fee_percent;
                $fee = ($fee_in_percent / $request->amount) * 100;
            } else {
                $fee = $est->charge_fee;
            }


            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->firstOrFail();
            $data['preview'] = "kct_token";
            $data['amount'] = $request->amount + $fee;
            $data['vat'] = $vat;
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['tarrif_amount'] = $tariffAmount;
            $data['tariff_type'] = $tariff_type;  // Pass tariff type to the view
            $data['credit_tokens'] = KctToken::latest()->paginate('50');

            // Log all data before returning the view
            Logger::info('KCT token preview data', $data);

            return view('admin.token.kct-preview', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {


            $estate_id = Estate::where('id', Auth::user()->estate_id)->firstOrFail()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->firstOrFail() ?? null;
            $user = User::where('meterNo', $request->meterNo)->firstOrFail() ?? null;

            $ck_meter = Meter::where('MeterNo', $request->meterNo)->firstOrFail() ?? null;
            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->firstOrFail()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }


            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }

            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            // Determine tariff type based on meter's dual tariff capability
            $tariff_type = $request->tariff_type ?? 'nepa';  // Default to nepa if not specified

            // Determine which tariff IDs to use
            $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);

            if ($isDualTariff && $tariff_type === 'gen') {
                // Use Generator (Dual) tariff IDs
                $newTariffID = $meter->NewTariffDualID;
                $oldTariffID = $meter->OldTariffDualID;
            } else {
                // Use NEPA tariff IDs (default)
                $newTariffID = $meter->NewTariffID;
                $oldTariffID = $meter->OldTariffID;
            }

            // Get tariff amount from TarrifState using the determined tariff ID
            $tariffState = TarrifState::where('tariff_id', $newTariffID ?? $oldTariffID)->where('estate_id', $estate_id)->where('status', 2)->firstOrFail();
            $tariffAmount = $tariffState->amount ?? 0;
            $vat = $tariffState->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $request->amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            $vatAmount = $calculator->calculateVatAmount($params);
            $costOfUnit = $calculator->calculateCostOfUnit($params);
            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);

            $est = Estate::where('id', $estate_id)->firstOrFail();
            if ($est->charge_fee < 0) {

                $fee_in_percent = $est->charge_fee_percent;
                $fee = ($fee_in_percent / $request->amount) * 100;
            } else {
                $fee = $est->charge_fee;
            }


            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->firstOrFail();
            $data['preview'] = "kct_token";
            $data['amount'] = $request->amount + $fee;
            $data['vat'] = $vat;
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['tarrif_amount'] = $tariffAmount;
            $data['tariff_type'] = $tariff_type;  // Pass tariff type to the view
            $data['credit_tokens'] = KctToken::latest()->paginate('50');


            // Log all data before returning the view
            Logger::info('KCT token preview data', $data);

            return view('admin.token.kct-preview', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }

    public function validate_tamper_meter(request $request)
    {
        Logger::info('validate_tamper_meter called', [
            'user_id' => Auth::id(),
            'user_role' => Auth::user()->role ?? null,
            'request' => $request->all(),
        ]);

        if (Auth::user()->role == 0) {


            $estate_id = Estate::where('id', $request->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;
            $ck_meter = Meter::where('MeterNo', $request->meterNo)->first() ?? null;
            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->first()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }


            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            // Get tamper amount from settings (set by super admin)
            $tamper_amount = Setting::where('id', 1)->first()->clear_tamper_fee ?? 0;

            $tariffAmount = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->amount ?? 0;
            $vat = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $tamper_amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            $vatAmount = $calculator->calculateVatAmount($params);
            $costOfUnit = $calculator->calculateCostOfUnit($params);
            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);


            $est = Estate::where('id', $estate_id)->first();
            if ($est->charge_fee < 0) {

                $fee_in_percent = $est->charge_fee_percent;
                $fee = ($fee_in_percent / $tamper_amount) * 100;
            } else {
                $fee = $est->charge_fee;
            }


            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->first();
            $data['preview'] = "on";
            $data['amount'] = $tamper_amount;
            $data['vat'] = $vat;
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['tarrif_amount'] = TarrifState::where('tariff_id', $request->tariff_id)->first()->amount;
            $data['tariff_id'] = $request->tariff_id;
            $data['credit_tokens'] = TamperToken::latest()->paginate('50');
            $data['preview'] = "clear_tamper";

            // Log all data before returning the view
            Logger::info('tamper token preview data', $data);

            return view('admin.token.tamper-preview', $data);


        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {


            $estate_id = Estate::where('id', Auth::user()->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;
            $ck_meter = Meter::where('MeterNo', $request->meterNo)->first() ?? null;
            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->first()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }


            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter not does not belong to estate selected');
            }


            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }


            // Get tamper amount from settings (set by super admin)
            $tamper_amount = Setting::where('id', 1)->first()->clear_tamper_fee ?? 0;

            $tariffAmount = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->amount ?? 0;
            $vat = TarrifState::where('estate_id', $estate_id)->where('status', 2)->first()->vat ?? 0;


            $calculator = new VatCalculator();
            $params = [
                'amountText' => $tamper_amount,
                'tariffAmount' => $tariffAmount,
                'utilitiesAmount' => 0,
                'vat' => $vat,
            ];

            $vatAmount = $calculator->calculateVatAmount($params);
            $costOfUnit = $calculator->calculateCostOfUnit($params);
            $tariffPerKWatt = $calculator->calculateTariffAmountPerKWatt($params);

            $est = Estate::where('id', $estate_id)->first();
            if ($est->charge_fee < 0) {

                $fee_in_percent = $est->charge_fee_percent;
                $fee = ($fee_in_percent / $tamper_amount) * 100;
            } else {
                $fee = $est->charge_fee;
            }


            $data['vatAmount'] = $vatAmount;
            $data['costOfUnit'] = $costOfUnit;
            $data['tariffPerKWatt'] = $tariffPerKWatt;
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = Estate::where('id', $estate_id)->first();
            $data['preview'] = "on";
            $data['amount'] = $tamper_amount;
            $data['vat'] = $vat;
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['tarrif_amount'] = TarrifState::where('tariff_id', $request->tariff_id)->first()->amount;
            $data['tariff_id'] = $request->tariff_id;
            $data['credit_tokens'] = TamperToken::latest()->paginate('50');
            $data['preview'] = "clear_tamper";

            // Log all data before returning the view
            Logger::info('tamper token preview data', $data);

            return view('admin.token.tamper-preview', $data);


        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }


    }


    //Generate
    public function generate_credit_meter_token(request $request)
    {
        Logger::info('generate_credit_meter_token called', [
            'request' => $request->all(),
        ]);

        $est = Estate::where('id', $request->estate_name)->first();

        if ($est->charge_fee_flat == null) {
            $fee = ($est->charge_fee_precent / 100) * (int)$request->amount;
        } else {
            $fee = $est->charge_fee_flat;
        }


        $customer_email = User::where('meterNo', $request->meterNo)->first()->email;

        $amount = $request->amount - $fee;
        $user_id = User::where('meterNo', $request->meterNo)->firstOrFail()->id;
        // $trx_id = "TRX" . random_int(000000000, 9999999999);
        $estate_id = Estate::where('id', $request->estate_name)->first()->id;

        // $cdt = new CreditToken();
        // $cdt->user_id = $request->user_id;
        // $cdt->trx_id = $trx_id;
        // $cdt->meterNo = $request->meterNo;
        // $cdt->amount = $amount;
        // $cdt->amount_charged = $request->amount;
        // $cdt->customer_email = $customer_email;
        // $cdt->fee = $fee;
        // $cdt->vat = $request->vat;
        // $cdt->estate_name = Estate::where('id', $request->estate_name)->first()->title;;
        // $cdt->estate_id = $estate_id;
        // $cdt->tariff_id = $request->t_index;     //Tariff index used
        // $cdt->tariff_amount = $request->tariff_amount;
        // $cdt->vatAmount = $request->vatAmount;
        // $cdt->costOfUnit = $request->costOfUnit;
        // $cdt->unitkwh = $request->unit;
        // $cdt->tariffPerKWatt = $request->tariffPerKWatt;

        // // Log before saving
        // Logger::info('CreditToken about to be saved', $cdt->attributesToArray());

        // $cdt->save();


        try {

            if ($request->pay_type == 'flutterwave') {


                $estate_id = $request->estate_id;
                $est = Estate::where('id', $estate_id)->first();
                if ($est->charge_fee_flat == null) {
                    $fee = ($est->charge_fee_precent / 100) * (int)$request->amount;
                } else {
                    $fee = $est->charge_fee_flat;
                }


                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $fl = Setting::where('id', 1)->first();
                $secretKey = $fl->flutterwave_secret;
                $fpublic = $fl->flutterwave_public;
                $url = url('');

                $databody = array(
                    'title' => 'Payment for services',
                    'amount' => $request->amount,
                    'currency' => 'NGN',
                    'redirect_url' => $url . "/admin/pay-flutter-web",
                    'customer' => [
                        'email' => $customer_email,
                        'phonenumber' => $phone,
                        'name' => Auth::user()->first_name . " " . Auth::user()->last_name,
                    ],
                    'tx_ref' => $trx_id,

                );

                $body = json_encode($databody);
                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.flutterwave.com/v3/payments',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => array(
                        'Accept: application/json',
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $secretKey,
                    ),
                ));

                $var = curl_exec($curl);
                curl_close($curl);
                $var = json_decode($var);
                $status = $var->status ?? null;


                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->estate_id = Auth::user()->estate_id;
                $trx->pay_type = "flutterwave";
                $trx->service_type = $request->service;
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->save();

                if ($status == "success") {
                    return redirect()->away($var->data->link);

                }


            }

        } catch (Exception $e) {
            return back()->with('error', $e);
        }


        // if ($request->pay_type === 'test_bypass' && !app()->environment('staging')) {
        //     abort(403, 'Payment bypass is not allowed. Bypass can only be used in staging environment.');
        // }

        // // --- PAYMENT BYPASS / TEST MODE ---
        // if ($request->pay_type == 'test_bypass') {

        //     // 1. Create a successful transaction record
        //     $trx = new Transaction();
        //     $trx->user_id = Auth::id();
        //     $trx->estate_id = $estate_id;
        //     $trx->pay_type = "bypass_test";
        //     $trx->service_type = $request->service ?? 'credit_token';
        //     $trx->amount = $request->amount;
        //     $trx->fee = $fee;
        //     $trx->trx_id = $trx_id;
        //     $trx->payment_ref = $this->generateBypassReference();
        //     $trx->status = 2; // 2 = Successful
        //     $trx->save();

        //     // 2. Get meter details
        //     $meter = Meter::where('meterNo', $request->meterNo)->first();

        //     if (!$meter) {
        //         return back()->with('error', 'Meter not found');
        //     }

        //     // 3. Get tariff_index from the selected tariff
        //     // try {
        //     //     $tariff_index = $this->getTariffIndexWithValidation($request->tariff_id);
        //     // } catch (\Exception $e) {
        //     //     return back()->with('error', 'Tariff Index Error: ' . $e->getMessage());
        //     // }

        //     $tariff_index = $request->t_index;

        //     // 4. Prepare token generation API payload using UNITS (not costOfUnit)
        //     $unitsKwh = $request->unit ?? 0;

        //     $databody = [
        //         'meterType' => $meter->KRN1,
        //         'meterNo'   => $meter->meterNo,
        //         'sgc'       => (int)$meter->NewSGC,
        //         'ti'        => $tariff_index,
        //         'amount'    => (float)1.00, // USING UNITS HERE - with decimals
        //     ];

        //     Logger::info('Credit token data body', ['request body' => $databody]);

        //     try {
        //         // 4. Call Token Generation API
        //         $response = Http::withOptions([
        //             'verify' => false,
        //             'timeout' => 15,
        //         ])->post('http://169.239.189.91:19071/tokenGen', $databody);

        //         if ($response->successful()) {
        //             $json_response = $response->json();
        //             $decoded_data = json_decode($json_response, true);
        //             $status = $decoded_data['code'] ?? null;

        //             if ($status == "SUCCESS") {
        //                 $generated_token = $decoded_data['tokens'][0];

        //                 // 5. Update Credit Token Record
        //                 CreditToken::where('trx_id', $trx_id)->update([
        //                     'token' => $generated_token,
        //                     'status' => 2
        //                 ]);

        //                 // 6. Redirect to Receipt
        //                 $type = "credit_token";
        //                 return redirect("admin/recepit?trx_id=$trx_id&type=$type");

        //             } else {
        //                 return back()->with('error', "Payment Bypass Failed: " . ($decoded_data['msg'] ?? 'Token generation failed'));
        //             }
        //         } else {
        //             return back()->with('error', "Payment Bypass: Failed to connect to Token Server");
        //         }
        //     } catch (\Exception $e) {
        //         return back()->with('error', "Payment Bypass Exception: " . $e->getMessage());
        //     }
        // }
        // --- END PAYMENT BYPASS ---


        if ($request->pay_type == 'paystack') {

            try {
                $estate_id = $request->estate_id ?? null;
                if ($estate_id === null) {
                    $estate_id = Auth::user()->estate_id;
                }
                $est = Estate::where('id', $estate_id)->first();

                if ($est->charge_fee_flat == null) {
                    $fee = ($est->charge_fee_precent / 100) * (int)$request->amount;
                } else {
                    $fee = $est->charge_fee_flat;
                }

                if (! $est->paystack_subaccount) {
                    return redirect('/admin/credit-token')->with(
                        'error',
                        "Estate {$est->title} does not have paystack subaccount reach out to momas support"
                    );
                }

                // Use PaystackPaymentService for payment initialization
                $databody = [
                    "amount" => $request->amount * 100,
                    "email" => strtolower(trim($customer_email)),
                    "sub_account" => $est->paystack_subaccount,
                    "metadata" => [],
                ];

                $payment_init = app(\App\Services\PaystackPaymentService::class)->makePayment($databody);
                $status = $payment_init['status'];

                if (! $status) {

                    Logger::warning("Payment init by {$customer_email} Failed", [
                        'payment_engine' => $payment_init,
                    ]);

                    return redirect('/admin/credit-token')->with(
                        'error',
                        $payment_init['message'] ?? "Payment not available at the moment, kindly select another payment option"
                    );
                }

                $trx_id = $payment_init['reference'];

                if ($status === true) {
                    $utilityAmount = (float) ($request->utility_owed ?? 0);
                    $vendingAmount = (float) $request->amount - $utilityAmount;

                    // Build action_payload for RequestActionHandler
                    $action_payload = [
                        'action' => 'momas_meter_web',
                        'tariff_id' => $request->tariff_id,
                        'vend_amount_kw_per_naira' => $request->unit,
                        'utility_amount' => $utilityAmount,
                        'total_paid_amount' => $request->amount,
                        'vat_amount' => $request->vatAmount ?? 0,
                        'vending_amount' => $vendingAmount,
                        'amount' => $amount,
                        'user_id' => $user_id,
                        'meterNo' => $request->meterNo,
                    ];

                    // dd($action_payload);

                    $trx = new Transaction();
                    $trx->user_id = $request->user_id;
                    $trx->estate_id = $estate_id;
                    $trx->pay_type = "paystack";
                    $trx->amount = $request->amount;
                    $trx->fee = $fee;
                    $trx->trx_id = $trx_id;
                    $trx->payment_ref = $trx_id;
                    $trx->service_type = "credit_token";
                    $trx->status = 0;
                    $trx->action_payload = json_encode($action_payload);

                    $trx->save();

                    // dd($trx->toArray());

                    $cdt = CreditToken::create([
                        'trx_id' => $trx_id,
                        'user_id' => $action_payload['user_id'],
                        'meterNo' => $action_payload['meterNo'],
                        'amount' => $action_payload['vending_amount'],
                        'amount_charged' => $action_payload['vending_amount'],
                        // 'customer_email' => $email,
                        'unitkwh' => $action_payload['vend_amount_kw_per_naira'],
                        'vat' => $action_payload['vat_amount'],
                        'estate_id' => $estate_id,
                        'estate_name' => $request->estate_name,
                        'token' => null,
                        'status' => 0
                    ]);

                    // Log before saving
                    Logger::info('Transaction about to be saved', $trx->attributesToArray());
                    Logger::info('Transaction about to be saved', [
                    'user_id' => Auth::id(),
                    'user_id2' => Auth::user()->id,
                    ]);

                    return redirect()->away($payment_init['data']['authorization_url']);
                }

            } catch (Exception $e) {
                //    return back()->with('error', $e);
                Logger::error('Paystack transaction error', ['exception' => $e]);
                return redirect('/admin/credit-token')->with('error', $e->getMessage());
           }

        }


        if ($request->pay_type == 'remita') {
            try {
                $estate_id = $request->estate_id ?? Auth::user()->estate_id;
                $est = Estate::where('id', $estate_id)->first();

                if ($est->charge_fee_flat == null) {
                    $fee = ($est->charge_fee_precent / 100) * (int)$request->amount;
                } else {
                    $fee = $est->charge_fee_flat;
                }

                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $userName = Auth::user()->first_name . " " . Auth::user()->last_name;

                // $bank = $est->getBank();
                // if (!$est->account_no || !$bank || !$bank->remita_code) {
                //     return redirect('/admin/credit-token')->with(
                //         'error',
                //         "Estate {$est->title} does not have complete Remita subaccount details (account_no / bank remita_code). Please contact support."
                //     );
                // }

                $remitaService = new RemitaPaymentService();
                $payment_init = $remitaService->makePayment([
                    'amount' => $request->amount,
                    'email' => strtolower(trim($email)),
                    'name' => $userName,
                    'phone' => $phone,
                    'description' => 'Payment for credit token',
                ], estateId: $est->id);

                if (!isset($payment_init['status']) || !$payment_init['status']) {
                    Logger::warning("Remita payment init failed", ['response' => $payment_init]);
                    return redirect('/admin/credit-token')->with('error',
                        $payment_init['message'] ?? 'Payment not available, kindly select another option');
                }

                $trx_id = $payment_init['reference'];
                $rrr = $payment_init['rrr'];

                $utilityAmount = (float) ($request->utility_owed ?? 0);
                $vendingAmount = (float) $request->amount - $utilityAmount;

                $action_payload = [
                    'action' => 'momas_meter_web',
                    'tariff_id' => $request->tariff_id,
                    'vend_amount_kw_per_naira' => $request->unit,
                    'utility_amount' => $utilityAmount,
                    'total_paid_amount' => $request->amount,
                    'vat_amount' => $request->vatAmount ?? 0,
                    'vending_amount' => $vendingAmount,
                    'amount' => $amount,
                    'user_id' => $user_id,
                    'meterNo' => $request->meterNo,
                ];

                $trx = new Transaction();
                $trx->user_id = $request->user_id;
                $trx->estate_id = $estate_id;
                $trx->pay_type = "remita";
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->payment_ref = $rrr;
                $trx->service_type = "credit_token";
                $trx->status = 0;
                $trx->action_payload = json_encode($action_payload);
                $trx->save();

                CreditToken::create([
                    'trx_id' => $trx_id,
                    'user_id' => $action_payload['user_id'],
                    'meterNo' => $action_payload['meterNo'],
                    'amount' => $action_payload['vending_amount'],
                    'amount_charged' => $action_payload['vending_amount'],
                    'unitkwh' => $action_payload['vend_amount_kw_per_naira'],
                    'vat' => $action_payload['vat_amount'],
                    'estate_id' => $estate_id,
                    'estate_name' => $request->estate_name,
                    'token' => null,
                    'status' => 0,
                ]);

                return redirect()->route('remita.pay', ['trx_id' => $trx_id]);

            } catch (Exception $e) {
                Logger::error('Remita credit token transaction error', ['exception' => $e]);
                return redirect('/admin/credit-token')->with('error', $e->getMessage());
            }
        }


        try {
            if ($request->pay_type == 'wallet') {
                $trx_id = "TRX" . random_int(0000000, 9999999);
                $email = Auth::user()->email;


                if (Auth::user()->main_wallet < $request->amount) {
                    $code = 422;
                    $message = "Insufficient Funds";
                    return error($message, $code);
                }


                User::where('id', Auth::id())->decrement('main_wallet', $request->amount);

                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->pay_type = "wallet";
                $trx->amount = $request->amount;
                $trx->service_type = $request->service;
                $trx->trx_id = $trx_id;
                $trx->save();

                return response()->json([
                    'status' => "success",
                    'ref' => $trx_id,
                ], 200);

            }


        } catch (Exception $e) {
            return back()->with('error', $e);
        }


    }

    public function generate_tamper_meter_token(request $request)
    {

         // 1. Log ALL input data to see exactly what the form submitted
        Logger::info("--- START TAMPER TOKEN GENERATION ---\n" . Carbon::now()->toIsoString() . "\n\n");
        Logger::info('Full Request Data:', $request->all());


        $est = Estate::where('id', $request->estate_name)->first();

        if ($request->amount > 0) {

            if ($est->charge_fee < 0) {
                $fee_in_percent = $est->charge_fee_percent;
                $fee = ($fee_in_percent / $request->amount) * 100;
            } else {
                $fee = $est->charge_fee;
            }

        }


        $amount = $request->amount ?? 0;
        $trx_id = null;
        $estate_id = Estate::where('id', $request->estate_name)->first()->id;

        // Create after initializing payment
        $cdt = new TamperToken();
        $cdt->user_id = $request->user_id;
        $cdt->meterNo = $request->meterNo;
        $cdt->amount = $amount ?? 0;
        $cdt->amount_charged = $request->amount ?? 0;
        $cdt->fee = 0;
        $cdt->vat = $request->vat ?? 0;
        $cdt->estate_name = Estate::where('id', $request->estate_name)->first()->title;;
        $cdt->estate_id = $estate_id;
        $cdt->tariff_id = $request->tariff_id;
        $cdt->tariff_amount = $request->tariff_amount;
        $cdt->vatAmount = $request->vatAmount;
        $cdt->costOfUnit = $request->costOfUnit;
        $cdt->unitkwh = $request->unit;
        $cdt->tariffPerKWatt = $request->tariffPerKWatt;


        try {

            if ($request->pay_type == 'flutterwave') {


                $estate_id = $request->estate_id;
                $est = Estate::where('id', $estate_id)->first();
                if ($est->charge_fee < 0) {

                    $fee_in_percent = $est->charge_fee_percent;
                    $fee = ($fee_in_percent / $request->amount) * 100;
                } else {
                    $fee = $est->charge_fee;
                }


                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $fl = Setting::where('id', 1)->first();
                $secretKey = $fl->flutterwave_secret;
                $fpublic = $fl->flutterwave_public;
                $url = url('');

                $databody = array(
                    'title' => 'Payment for services',
                    'amount' => $request->amount,
                    'currency' => 'NGN',
                    'redirect_url' => $url . "/admin/flutter-verify-tamper",
                    'customer' => [
                        'email' => $email,
                        'phonenumber' => $phone,
                        'name' => Auth::user()->first_name . " " . Auth::user()->last_name,
                    ],
                    'tx_ref' => $trx_id,

                );

                $body = json_encode($databody);
                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.flutterwave.com/v3/payments',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => array(
                        'Accept: application/json',
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $secretKey,
                    ),
                ));

                $var = curl_exec($curl);
                curl_close($curl);
                $var = json_decode($var);
                $status = $var->status ?? null;


                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->estate_id = Auth::user()->estate_id;
                $trx->pay_type = "flutterwave";
                $trx->service_type = "tamper_token";
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->save();

                if ($status == "success") {
                    return redirect()->away($var->data->link);

                }
            }

        } catch (Exception $e) {
            return back()->with('error', $e);
        }


        if ($request->pay_type == 'paystack') {

            try {

                $estate_id = $request->estate_id ?? null;
                if ($estate_id === null) {
                    $estate_id = Auth::user()->estate_id;
                }
                $est = Estate::where('id', $estate_id)->first();
                if ($est->charge_fee < 0) {

                    $fee_in_percent = $est->charge_fee_percent;
                    $fee = ($fee_in_percent / $request->amount) * 100;
                } else {
                    $fee = $est->charge_fee;
                }

                $amount -= $fee;


                $fl = Setting::where('id', 1)->first();
                $flkey['flutterwave_secret'] = $fl->flutterwave_secret;
                $flkey['flutterwave_public'] = $fl->flutterwave_public;
                $paystackkey = $fl->paystack_secret;
                $pkkey['paystack_public'] = $fl->paystack_public;

                $email = Auth::user()->email;


                $databody = array(
                    "amount" => $request->amount * 100,
                    "email" => strtolower(trim($email)),
                    // 'callback_url' => url('') . "/admin/paystack-check-web-tamper",
                    // 'subaccount' => $est->paystack_subaccount,
                    'sub_account' => 'ACCT_nd2zcvugcv5zfqp',   //Hardcoded MEMMCOL subaccount for tamper payments
                    'metadata' => [],
                );

                // $var = null;

                $payment = (new PaystackPaymentService())->makePayment($databody);

                Logger::info('Tamper Paystack Response', [
                    'raw_response' => $payment,
                    'trx_id' => $trx_id,
                    'amount' => $request->amount,
                ]);

                $status = $payment['status'] ?? false;

                $action_payload = [];
                $action_payload['action'] = 'momas_tamper_token';
                $action_payload['tariff_id'] = $request->tariff_id;
                $action_payload['vending_amount'] = $amount;
                $action_payload['estate_id'] = $est->id;
                $action_payload['meterNo'] = $request->meterNo;
                $action_payload['user_id'] = User::where('meterNo', $request->meterNo)->firstOrFail()->id;


                if ($status == true) {
                    $trx_id = $payment['reference'];
                    $action_payload['reference'] = $trx_id;

                    $trx = new Transaction();
                    $trx->user_id = Auth::id();
                    $trx->estate_id = Auth::user()->estate_id;
                    $trx->pay_type = "paystack";
                    $trx->amount = $request->amount;
                    $trx->fee = $fee;
                    $trx->trx_id = $trx_id;
                    $trx->payment_ref = $payment['data']['reference'] ?? null;
                    $trx->service_type = "tamper_token";
                    $trx->action_payload = json_encode($action_payload);
                    $trx->save();

                    $cdt->trx_id = $trx_id;
                    $cdt->save();

                    return redirect()->away($payment['data']['authorization_url']);

                }

                Logger::error('Tamper Paystack Failed', [
                    'response' => $payment,
                    'message' => $payment['data']['code'] ?? 'Unknown error',
                ]);

                $code = 422;
                $message = $payment['data']['code'] ?? "Payment not available at the moment, Kindly select other payment option";
                return back()->with('error', $message);

            } catch (Exception $e) {
                return back()->with('error', $e->getMessage());
            }

        }


        if ($request->pay_type == 'remita') {
            try {
                $estate_id = $request->estate_id ?? Auth::user()->estate_id;
                $est = Estate::where('id', $estate_id)->first();
                if ($est->charge_fee < 0) {
                    $fee = ($est->charge_fee_percent / $request->amount) * 100;
                } else {
                    $fee = $est->charge_fee;
                }
                $amount -= $fee;

                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $userName = Auth::user()->first_name . " " . Auth::user()->last_name;

                $remitaService = new RemitaPaymentService();
                $payment_init = $remitaService->makePayment([
                    'amount' => $request->amount,
                    'email' => strtolower(trim($email)),
                    'name' => $userName,
                    'phone' => $phone,
                    'description' => 'Payment for tamper token',
                ]);

                if (!isset($payment_init['status']) || !$payment_init['status']) {
                    return back()->with('error', $payment_init['message'] ?? 'Payment not available');
                }

                $trx_id = $payment_init['reference'];
                $rrr = $payment_init['rrr'];

                $action_payload = [
                    'action' => 'momas_tamper_token',
                    'tariff_id' => $request->tariff_id,
                    'vending_amount' => $amount,
                    'estate_id' => $est->id,
                    'meterNo' => $request->meterNo,
                    'user_id' => User::where('meterNo', $request->meterNo)->firstOrFail()->id,
                    'reference' => $trx_id,
                ];

                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->estate_id = Auth::user()->estate_id;
                $trx->pay_type = "remita";
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->payment_ref = $rrr;
                $trx->service_type = "tamper_token";
                $trx->action_payload = json_encode($action_payload);
                $trx->save();

                $cdt->trx_id = $trx_id;
                $cdt->save();

                return response()->json([
                    'status' => true,
                    'rrr' => $rrr,
                    'trx_id' => $trx_id,
                ], 200);

            } catch (Exception $e) {
                return back()->with('error', $e->getMessage());
            }
        }


        try {
            if ($request->pay_type == 'wallet') {
                $trx_id = "TRX" . random_int(0000000, 9999999);
                $email = Auth::user()->email;


                if (Auth::user()->main_wallet < $request->amount) {
                    $code = 422;
                    $message = "Insufficient Funds";
                    return error($message, $code);
                }


                User::where('id', Auth::id())->decrement('main_wallet', $request->amount);

                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->pay_type = "wallet";
                $trx->amount = $request->amount;
                $trx->service_type = $request->service;
                $trx->trx_id = $trx_id;
                $trx->save();

                return response()->json([
                    'status' => "success",
                    'ref' => $trx_id,
                ], 200);

            }


        } catch (Exception $e) {
            return back()->with('error', $e);
        }


        if ($request->pay_type == 'vend') {


            try {


                $meterNo = $request->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = TamperToken::where('trx_id', $trx_id)->first();
                $traff_id = TamperToken::where('trx_id', $trx_id)->first();



                // Get tariff_index from Tariff model
                // try {
                //     $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                // } catch (\Exception $e) {
                //     return redirect('admin/tamper-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
                // }

                    $tariff_index = $request->t_index;
                    Logger::info("Clear tamper Tariff index: $tariff_index");
                    Logger::info("Clear tamper SGC: $meter->NewSGC");

                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC,
                    'ti' => $tariff_index,
                    'sbc' => 5,
                    'amount' => 10, // Amount not needed for tamper tokens
                ];

                Logger::info('Tamper Token data body', ['request body' => $databody]);

                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/msetokenGen', $databody);
                $error = $no_kct_response->json() ?? null;


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;

                    Logger::info('Clear tamper response Body:', $no_kct_data);


                    if ($status == "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        TamperToken::where('trx_id', $trx_id)->update([
                            'token' => $no_kct_token,
                            'status' => 2
                        ]);

                        $trx_id = $trx_id;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;

                        send_email_kct_token($email, $token, $meterNo);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "tamper";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");

                    } else {

                        Transaction::where('trx_id', $trx_id)->update([
                            'service' => "TAMPER TOKEN PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->t_index,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)
                        ]);

                        User::where('id', Auth::id())->increment('main_wallet', $trx->amount);


                        return redirect('admin/tamper-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));
                    }


                    $code = 422;
                    $message = "Payment not available at the moment, Kindly select other payment option";
                    return error($message, $code);


                }
            } catch (Exception $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        // if ($request->pay_type === 'test_bypass' && !app()->environment('staging')) {
        //     abort(403, 'Payment bypass is not allowed. Bypass can only be used in staging environment.');
        // }

        // if ($request->pay_type == 'test_bypass') {


        //     try {

        //         // 1. Create a successful transaction record
        //         $trx = new Transaction();
        //         $trx->user_id = Auth::id();
        //         $trx->estate_id = $estate_id;
        //         $trx->pay_type = "bypass_test";
        //         $trx->service_type = $request->service ?? 'tamper_token';
        //         $trx->amount = $request->amount;
        //         $trx->fee = $fee;
        //         $trx->trx_id = $trx_id;
        //         $trx->payment_ref = $this->generateBypassReference();
        //         $trx->status = 2; // 2 = Successful
        //         $trx->save();


        //         $meterNo = $request->meterNo;
        //         $meter = Meter::where('meterNo', $meterNo)->first();
        //         $trx = TamperToken::where('trx_id', $trx_id)->first();
        //         $traff_id = TamperToken::where('trx_id', $trx_id)->first();



        //         // Get tariff_index from Tariff model
        //         try {
        //             $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
        //         } catch (\Exception $e) {
        //             return redirect('admin/tamper-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
        //         }

        //             Logger::info("Clear tamper Tariff index: $tariff_index");
        //             Logger::info("Clear tamper SGC: $meter->NewSGC");

        //         $databody = [
        //             'meterType' => $meter->KRN2,
        //             'meterNo' => $meter->meterNo,
        //             'sgc' => (int)$meter->NewSGC,
        //             'ti' => $tariff_index,
        //             'sbc' => 5,
        //             'amount' => 10, // Amount not needed for tamper tokens
        //         ];

        //         Logger::info('Tamper Token data body', ['request body' => $databody]);

        //         $no_kct_response = Http::withOptions([
        //             'verify' => false,
        //             'timeout' => 10,
        //         ])->post('http://169.239.189.91:19071/msetokenGen', $databody);
        //         $error = $no_kct_response->json() ?? null;


        //         if ($no_kct_response->successful()) {
        //             $no_kct = $no_kct_response->json();
        //             $no_kct_data = json_decode($no_kct, true);
        //             $status = $no_kct_data['code'] ?? null;

        //             Logger::info('Clear tamper response Body:', $no_kct_data);


        //             if ($status == "SUCCESS") {

        //                 $no_kct_token = $no_kct_data['tokens'][0];
        //                 TamperToken::where('trx_id', $trx_id)->update([
        //                     'token' => $no_kct_token,
        //                     'status' => 2
        //                 ]);

        //                 $trx_id = $trx_id;
        //                 $user = User::where('id', $trx->user_id)->first();
        //                 $email = $user->email;
        //                 $token = $no_kct_token;

        //                 send_email_kct_token($email, $token, $meterNo);


        //                 Transaction::where('trx_id', $trx_id)->update([
        //                     'status' => 2,
        //                 ]);

        //                 $type = "tamper";
        //                 return redirect("admin/recepit?trx_id=$trx_id&type=$type");

        //             } else {

        //                 Transaction::where('trx_id', $trx_id)->update([
        //                     'service' => "TAMPER TOKEN PURCHASE",
        //                     'service_type' => "meter",
        //                     'status' => 3,
        //                     'tariff_id' => $request->tariff_id,
        //                     'note' => json_encode($no_kct_data) . "|" . json_encode($databody)
        //                 ]);

        //                 User::where('id', Auth::id())->increment('main_wallet', $trx->amount);


        //                 return redirect('admin/tamper-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));
        //             }


        //             $code = 422;
        //             $message = "Payment not available at the moment, Kindly select other payment option";
        //             return error($message, $code);


        //         }
        //     } catch (Exception $e) {
        //         return back()->with('error', $e->getMessage());
        //     }
        // }


    }

    public function generate_kctclear_token(request $request)
    {
        Logger::info('generate_kctclear_token called', [
            'request' => $request->all(),
        ]);

        $est = Estate::where('id', $request->estate_name)->first();

        // Initialize fee and amount
        $fee = 0;
        $amount = $request->amount;

        if ($request->amount != 0) {
            if ($est->charge_fee < 0) {
                $fee_in_percent = $est->charge_fee_percent;
                $fee = ($fee_in_percent / $request->amount) * 100;
            } else {
                $fee = $est->charge_fee;
            }
            $amount = $request->amount - $fee;

        }


        // $trx_id = "TRX" . random_int(000000000, 9999999999);
        $estate_id = Estate::where('id', $request->estate_name)->first()->id;

        // Get the meter to determine tariff type
        $meter = Meter::where('meterNo', $request->meterNo)->first();
        $tariff_type = $request->tariff_type ?? 'nepa';
        $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);

        // Get appropriate tariff_id based on tariff type
        if ($isDualTariff && $tariff_type === 'gen') {
            $tariffId = $meter->NewTariffDualID ?? $meter->OldTariffDualID;
        } else {
            $tariffId = $meter->NewTariffID ?? $meter->OldTariffID;
        }

        $cdt = new KctToken();
        $cdt->user_id = $request->user_id;

        $cdt->meterNo = $request->meterNo;
        $cdt->amount = $amount ?? 0;
        $cdt->amount_charged = $request->amount ?? 0;
        $cdt->fee = $fee ?? 0;
        $cdt->vat = $request->vat ?? 0;
        $cdt->estate_name = Estate::where('id', $request->estate_name)->first()->title;;
        $cdt->estate_id = $estate_id;
        $cdt->tariff_id = $tariffId;
        $cdt->tariff_amount = $request->tariff_amount ?? 0;
        $cdt->vatAmount = $request->vatAmount ?? 0;
        $cdt->costOfUnit = $request->costOfUnit ?? 0;
        $cdt->unitkwh = $request->unit ?? 0;
        $cdt->tariffPerKWatt = $request->tariffPerKWatt ?? 0;


        // $chk_kct = Meter::where('meterNo', $request->meterNo)->first()->NeedKCT;  //Not neccessary to NeedKCT field check
        // if ($chk_kct == 0) {
        //     return redirect('/admin/kct-token')->with(
        //         'error',
        //         "Meter is not configured to vend KCT"
        //     );
        // }


        // --- PAYMENT BYPASS / TEST MODE FOR KCT ---
        // if ($request->pay_type == 'test_bypass') {

        //     // 1. Create a successful transaction record
        //     $trx = new Transaction();
        //     $trx->user_id = Auth::id();
        //     $trx->estate_id = $estate_id;
        //     $trx->pay_type = "bypass_test";
        //     $trx->service_type = "kct_token";
        //     $trx->amount = $request->amount;
        //     $trx->fee = $fee ?? 0;
        //     $trx->trx_id = $trx_id;
        //     $trx->payment_ref = $this->generateBypassReference();
        //     $trx->status = 2; // 2 = Successful
        //     $trx->save();

        //     // 2. Get meter details
        //     $meter = Meter::where('meterNo', $request->meterNo)->first();

        //     if (!$meter) {
        //         return back()->with('error', 'Meter not found');
        //     }

        //     // Determine tariff type and get appropriate tariff IDs
        //     $tariff_type = $request->tariff_type ?? 'nepa';
        //     $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);

        //     Logger::info("=== KCT Token Generation - Meter Details ===", [
        //         'MeterNo' => $request->meterNo,
        //         'TariffType_Requested' => $tariff_type,
        //         'isDualTariff' => $isDualTariff ? 'YES' : 'NO',
        //         'Meter_NewTariffID' => $meter->NewTariffID,
        //         'Meter_OldTariffID' => $meter->OldTariffID,
        //         'Meter_NewTariffDualID' => $meter->NewTariffDualID,
        //         'Meter_OldTariffDualID' => $meter->OldTariffDualID,
        //     ]);

        //     // Get tariff_index values for KCT token (old and new tariff)
        //     try {
        //         if ($isDualTariff && $tariff_type === 'gen') {
        //             // Use Generator (Dual) tariff indices
        //             $ti = $this->getTariffIndexWithValidation($meter->OldTariffDualID);
        //             $toti = $this->getTariffIndexWithValidation($meter->NewTariffDualID);
        //             $sgc = (int)$meter->OldSGCDual;
        //             $tosgc = (int)$meter->NewSGCDual;

        //             Logger::info("=== Using GENERATOR Tariff Indices ===", [
        //                 'ti (tariff_index from OldTariffDualID)' => $ti,
        //                 'toti (tariff_index from NewTariffDualID)' => $toti,
        //                 'sgc (OldSGCDual)' => $sgc,
        //                 'tosgc (NewSGCDual)' => $tosgc,
        //             ]);
        //         } else {
        //             // Use NEPA tariff indices (default)
        //             $ti = $this->getTariffIndexWithValidation($meter->OldTariffID);
        //             $toti = $this->getTariffIndexWithValidation($meter->NewTariffID);
        //             $sgc = (int)$meter->OldSGC;
        //             $tosgc = (int)$meter->NewSGC;

        //             Logger::info("=== Using NEPA Tariff Indices ===", [
        //                 'ti (tariff_index from OldTariffID)' => $ti,
        //                 'toti (tariff_index from NewTariffID)' => $toti,
        //                 'sgc (OldSGC)' => $sgc,
        //                 'tosgc (NewSGC)' => $tosgc,
        //             ]);
        //         }
        //     } catch (\Exception $e) {
        //         Transaction::where('trx_id', $trx_id)->update(['status' => 0]);
        //         KctToken::where('trx_id', $trx_id)->update(['status' => 0]);
        //         return back()->with('error', 'Tariff Index Error: ' . $e->getMessage());
        //     }



        //     // 3. Prepare KCT token generation payload
        //     $kctdatabody = [
        //         'meterType' => $meter->KRN1,
        //         'tometerType' => $meter->KRN2,
        //         'meterNo' => $request->meterNo,
        //         'sgc' => $sgc,
        //         'tosgc' => $tosgc,
        //         'ti' => $ti,
        //         'toti' => $toti,
        //         'allow' => false,
        //         'allowkrn' => true,
        //     ];

        //     Logger::info('KCT Data body (Bye-pass)', ['request body' => $kctdatabody]);

        //     // 4. Generate KCT token
        //     $kct_response = Http::withOptions([
        //         'verify' => false,
        //         'timeout' => 10,
        //     ])->post('http://169.239.189.91:19071/kcttokenGen', $kctdatabody);

        //     if ($kct_response->successful()) {
        //         $kct = $kct_response->json();
        //         $kct_data = json_decode($kct, true);
        //         $status = $kct_data['code'] ?? null;

        //         Logger::info('KCT Response Body:', $kct_data);


        //         if ($status == "SUCCESS") {
        //             // 5. Update KCT token record with generated tokens
        //             KctToken::where('trx_id', $trx_id)->update([
        //                 'kct_token1' => $kct_data['tokens'][0],
        //                 'kct_token2' => $kct_data['tokens'][1],
        //                 'status' => 2
        //             ]);

        //             Transaction::where('trx_id', $trx_id)->update([
        //                 'status' => 2,
        //             ]);

        //             // 6. Redirect to receipt page
        //             $token = "kct_token";
        //             return redirect("admin/recepit?trx_id=$trx_id&type=$token");

        //         } else {
        //             // Token generation failed
        //             Transaction::where('trx_id', $trx_id)->update([
        //                 'status' => 0,
        //                 'note' => json_encode($kct_data) . "|" . json_encode($kctdatabody)
        //             ]);

        //             KctToken::where('trx_id', $trx_id)->update([
        //                 'status' => 0
        //             ]);

        //             return back()->with('error', 'KCT Token generation failed: ' . ($kct_data['message'] ?? 'Unknown error'));
        //         }
        //     } else {
        //         // API call failed
        //         Transaction::where('trx_id', $trx_id)->update([
        //             'status' => 0,
        //         ]);

        //         KctToken::where('trx_id', $trx_id)->update([
        //             'status' => 0
        //         ]);

        //         return back()->with('error', 'Failed to connect to token generation service');
        //     }
        // }


        try {

            if ($request->pay_type == 'flutterwave') {

                // Get estate from request (form sends estate_id with the ID value)
                $estate_id = $request->estate_id ?? $request->estate_name;
                $est = Estate::where('id', $estate_id)->first();

                // Recalculate fee based on estate settings
                if ($request->amount != 0) {
                    if ($est->charge_fee < 0) {
                        $fee_in_percent = $est->charge_fee_percent;
                        $fee = ($fee_in_percent / $request->amount) * 100;
                    } else {
                        $fee = $est->charge_fee;
                    }
                } else {
                    $fee = 0;
                }

                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $fl = Setting::where('id', 1)->first();
                $secretKey = $fl->flutterwave_secret;
                $fpublic = $fl->flutterwave_public;
                $url = url('');

                $databody = array(
                    'title' => 'Payment for services',
                    'amount' => $request->amount,
                    'currency' => 'NGN',
                    'redirect_url' => $url . "/admin/flutter-verify-kct",
                    'customer' => [
                        'email' => $email,
                        'phonenumber' => $phone,
                        'name' => Auth::user()->first_name . " " . Auth::user()->last_name,
                    ],
                    'tx_ref' => $trx_id,

                );

                $body = json_encode($databody);
                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.flutterwave.com/v3/payments',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => array(
                        'Accept: application/json',
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $secretKey,
                    ),
                ));

                $var = curl_exec($curl);
                curl_close($curl);
                $var = json_decode($var);
                $status = $var->status ?? null;


                    $trx = new Transaction();
                    $trx->user_id = $user_id;
                    $trx->estate_id = $estate_id;
                $trx->pay_type = "flutterwave";
                $trx->service_type = "kct_token";
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->save();

                if ($status == "success") {
                    return redirect()->away($var->data->link);

                }


            }

        } catch (Exception $e) {
            return back()->with('error', $e);
        }


        if ($request->pay_type == 'paystack') {
            try {
                // Get estate from request (form sends estate_id with the ID value)
                $estate_id = $request->estate_id ?? $request->estate_name;
                $est = Estate::where('id', $estate_id)->first();

                // Recalculate fee based on estate settings
                if ($request->amount != 0) {
                    if ($est->charge_fee < 0) {
                        $fee_in_percent = $est->charge_fee_percent;
                        $fee = ($fee_in_percent / $request->amount) * 100;
                    } else {
                        $fee = $est->charge_fee;
                    }
                } else {
                    $fee = 0;
                }

                $fl = Setting::where('id', 1)->first();
                $flkey['flutterwave_secret'] = $fl->flutterwave_secret;
                $flkey['flutterwave_public'] = $fl->flutterwave_public;
                $paystackkey = $fl->paystack_secret;
                $pkkey['paystack_public'] = $fl->paystack_public;

                // Use the existing $trx_id created at the beginning of the function
                $email = Auth::user()->email;


                $databody = array(
                    "amount" => $request->amount * 100,
                    "email" => strtolower(trim($email)),
                    // "ref" => $trx_id,
                    // 'callback_url' => url('') . "/admin/paystack-check-kct",
                    // 'subaccount' => $est->paystack_subaccount,
                    'sub_account' => 'ACCT_nd2zcvugcv5zfqp',
                    'metadata' => [],
                );

                $payment = (new PaystackPaymentService())->makePayment($databody);


                $status = $payment['status'] ?? false;

                if ($status == true) {

                    $trx_id = $payment['reference'];

                    $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);
                    $isGenTariff = $isDualTariff && ($request->tariff_id === $meter->NewTariffDualID || $request->tariff_id == $meter->OldTariffDualID);


                    try {
                        if ($isGenTariff) {
                            $ti = $this->getTariffIndexWithValidation($meter->OldTariffDualID);
                            $toti = $this->getTariffIndexWithValidation($meter->NewTariffDualID);
                            $sgc = (int)$meter->OldSGCDual;
                            $tosgc = (int)$meter->NewSGCDual;
                        } else {
                            $ti = $this->getTariffIndexWithValidation($meter->OldTariffID);
                            $toti = $this->getTariffIndexWithValidation($meter->NewTariffID);
                            $sgc = (int)$meter->OldSGC;
                            $tosgc = (int)$meter->NewSGC;
                        }
                    } catch (\Exception $e) {
                        KctToken::where('trx_id', $trx_id)->update(['status' => 3]);
                        Transaction::where('trx_id', $trx_id)->update(['status' => 3]);
                        return redirect('admin/kct-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
                    }

                    $user = User::where('meterNo', $request->meterNo)->first();
                    // dump('got here', $user?->toArray());
                    $action_payload = [
                        'action' => 'momas_kct_token',
                        'user_id' => User::where('meterNo', $request->meterNo)->firstOrFail()->id,
                        'ti' => $ti,
                        'toti' => $toti,
                        'sgc' => $sgc,
                        'tosgc' => $tosgc,
                        'meterNo' => $request->meterNo,
                    ];

                    // dump('got here');


                    $trx = new Transaction();
                    $trx->user_id = $request->user_id;
                    $trx->estate_id = $estate_id;
                    $trx->pay_type = "paystack";
                    $trx->amount = $request->amount;
                    $trx->fee = $fee;
                    $trx->trx_id = $trx_id;
                    $trx->payment_ref = $payment['reference'] ?? null;
                    $trx->service_type = "kct_token";
                    $trx->status = 0; // 0 = Pending payment verification
                    $trx->action_payload = json_encode($action_payload);
                    $trx->save();

                    $cdt->trx_id = $trx_id;
                    $cdt->save();

                    return redirect()->away($payment['data']['authorization_url']);

                }

                return back()->with('error', 'Payment not available at the moment, Kindly select other payment option');

            } catch (Exception $e) {
                return back()->with('error', $e);
            }

        }


        if ($request->pay_type == 'remita') {
            try {
                $estate_id = $request->estate_id ?? $request->estate_name;
                $est = Estate::where('id', $estate_id)->first();
                if ($request->amount != 0) {
                    if ($est->charge_fee < 0) {
                        $fee = ($est->charge_fee_percent / $request->amount) * 100;
                    } else {
                        $fee = $est->charge_fee;
                    }
                } else {
                    $fee = 0;
                }

                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $userName = Auth::user()->first_name . " " . Auth::user()->last_name;

                $remitaService = new RemitaPaymentService();
                $payment_init = $remitaService->makePayment([
                    'amount' => $request->amount,
                    'email' => strtolower(trim($email)),
                    'name' => $userName,
                    'phone' => $phone,
                    'description' => 'Payment for KCT token',
                ]);

                if (!isset($payment_init['status']) || !$payment_init['status']) {
                    return back()->with('error', $payment_init['message'] ?? 'Payment not available');
                }

                $trx_id = $payment_init['reference'];
                $rrr = $payment_init['rrr'];

                $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);
                $isGenTariff = $isDualTariff && ($request->tariff_id === $meter->NewTariffDualID || $request->tariff_id == $meter->OldTariffDualID);

                try {
                    if ($isGenTariff) {
                        $ti = $this->getTariffIndexWithValidation($meter->OldTariffDualID);
                        $toti = $this->getTariffIndexWithValidation($meter->NewTariffDualID);
                        $sgc = (int)$meter->OldSGCDual;
                        $tosgc = (int)$meter->NewSGCDual;
                    } else {
                        $ti = $this->getTariffIndexWithValidation($meter->OldTariffID);
                        $toti = $this->getTariffIndexWithValidation($meter->NewTariffID);
                        $sgc = (int)$meter->OldSGC;
                        $tosgc = (int)$meter->NewSGC;
                    }
                } catch (\Exception $e) {
                    return back()->with('error', 'Tariff Index Error: ' . $e->getMessage());
                }

                $user = User::where('meterNo', $request->meterNo)->first();

                $action_payload = [
                    'action' => 'momas_kct_token',
                    'meterNo' => $request->meterNo,
                    'sgc' => $sgc,
                    'tosgc' => $tosgc,
                    'ti' => $ti,
                    'toti' => $toti,
                    'user_id' => $user?->id,
                    'email' => $email,
                ];

                $trx = new Transaction();
                $trx->user_id = $user_id;
                $trx->estate_id = $estate_id;
                $trx->pay_type = "remita";
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->payment_ref = $rrr;
                $trx->service_type = "kct_token";
                $trx->status = 0;
                $trx->action_payload = json_encode($action_payload);
                $trx->save();

                $cdt->trx_id = $trx_id;
                $cdt->save();

                return response()->json([
                    'status' => true,
                    'rrr' => $rrr,
                    'trx_id' => $trx_id,
                ], 200);

            } catch (Exception $e) {
                return back()->with('error', $e->getMessage());
            }
        }


        try {
            if ($request->pay_type == 'wallet') {
                $trx_id = "TRX" . random_int(0000000, 9999999);
                $email = Auth::user()->email;


                if (Auth::user()->main_wallet < $request->amount) {
                    $code = 422;
                    $message = "Insufficient Funds";
                    return error($message, $code);
                }


                User::where('id', Auth::id())->decrement('main_wallet', $request->amount);

                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->pay_type = "wallet";
                $trx->amount = $request->amount;
                $trx->service_type = $request->service;
                $trx->trx_id = $trx_id;
                $trx->save();

                return response()->json([
                    'status' => "success",
                    'ref' => $trx_id,
                ], 200);

            }


        } catch (Exception $e) {
            return back()->with('error', $e);
        }


        if ($request->pay_type == 'vend') {


            try {

                $meterNo = KctToken::where('trx_id', $trx_id)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = KctToken::where('trx_id', $trx_id)->first();
                $traff_id = KctToken::where('trx_id', $trx_id)->first();

                if ($meter != null && $meter->NeedKCT == "on") {
                    $databody = [
                        'meterType' => $meter->KRN1,
                        'meterNo' => $meterNo,
                        'sgc' => (int)$meter->OldSGC,
                        'ti' => $trx->tariff_id, //TRARRRIF INDEX
                        'amount' => (float)$trx->tariffPerKWatt,
                    ];


                    $kctdatabody = [
                        'meterType' => $meter->KRN1,
                        'tometerType' => $meter->KRN1,
                        'meterNo' => $meterNo,
                        'sgc' => (int)$meter->OldSGC,
                        'tosgc' => (int)$meter->NewSGC,
                        'ti' => $trx->tariff_id,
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

                            KctToken::where('trx_id', $trx_id)->update([
                                'kct_token1' => $kct_data['tokens'][0],
                                'kct_token2' => $kct_data['tokens'][1],
                                'status' => 2
                            ]);


                            Transaction::where('trx_id', $trx_id)->update([
                                'status' => 2,
                            ]);

                            $token = "kct_token";
                            return redirect("admin/recepit?trx_id=$trx_id&type=$token");


                        } else {

                            Transaction::where('trx_id', $trx_id)->update([
                                'service' => "METER PURCHASE",
                                'service_type' => "meter",
                                'status' => 0,
                                'tariff_id' => $request->tariff_id,
                                'note' => json_encode($kct_data) . "|" . json_encode($databody)


                            ]);


                            return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $kct_response->json() . " | " . json_encode($databody));

                        }


                    }
                }


            } catch (Exception $e) {
                return back()->with('error', $e);

            }
        }


    }

    public function generate_clear_credit_meter_token(request $request)
    {
        Logger::info('generate_clear_credit_meter_token called', [
            'request' => $request->all(),
        ]);


        $trx_id = "TRX" . random_int(000000000, 9999999999);
        // $estate_id = TarrifState::where('estate_id', $request->estate_name)->first()->id;
        // $cdt = new ClearcreditToken();
        // $cdt->user_id = $request->user_id;
        // $cdt->trx_id = $trx_id;
        // $cdt->meterNo = $request->meterNo;
        // $cdt->amount = $request->amount;
        // $cdt->vat = $request->vat;
        // $cdt->estate_name = $request->estate_name;
        // $cdt->estate_id = $request->estate_name;
        // $cdt->tariff_id = $request->tariff_id;
        // $cdt->vatAmount = $request->vatAmount;
        // $cdt->costOfUnit = $request->costOfUnit;
        // $cdt->tariffPerKWatt = $request->tariffPerKWatt;
        // $cdt->save();


        try {

            if ($request->pay_type == 'vend') {

                    Transaction::where('trx_id', $trx_id)->update(['status' => 2]);
                    $meterNo = ClearcreditToken::where('trx_id', $trx_id)->first()->meterNo;
                    $meter = Meter::where('meterNo', $meterNo)->first();
                    $trx = ClearcreditToken::where('trx_id', $trx_id)->first();
                    $traff_id = ClearcreditToken::where('trx_id', $trx_id)->first();
                    $amount = (float)number_format((float)$trx->tariffPerKWatt, 2, '.', '');

                    // UPDATED: Get tariff_index from Tariff model using helper method
                    try {
                        $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                    } catch (\Exception $e) {
                        ClearcreditToken::where('trx_id', $trx_id)->update(['status' => 0]);
                        Transaction::where('trx_id', $trx_id)->update(['status' => 0]);
                        return redirect('admin/clear-credit-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
                    }

                    Logger::info("Clear credit Tariff index: $tariff_index");
                    Logger::info("Clear credit SGC: $meter->NewSGC");

                    $databody = [
                        'meterType' => $meter->KRN2,
                        'meterNo' => $meter->meterNo,
                        'sgc' => (int)$meter->NewSGC,
                        'ti' => $tariff_index, // UPDATED: Use tariff_index instead of tariff_id
                        'sbc' => 1,
                        'amount' => 10, // Amount not needed for clear credit tokens
                    ];

                    Logger::info('Clear Credit Token data body (Bye-pass)', ['request body' => $databody]);

                    $no_kct_response = Http::withOptions([
                        'verify' => false,
                        'timeout' => 10,
                    ])->post('http://169.239.189.91:19071/msetokenGen', $databody);
                    $error = $no_kct_response->json() ?? null;


                    if ($no_kct_response->successful()) {
                        $no_kct = $no_kct_response->json();
                        $no_kct_data = json_decode($no_kct, true);
                        $status = $no_kct_data['code'] ?? null;


                        if ($status == "SUCCESS") {

                            $no_kct_token = $no_kct_data['tokens'][0];
                            ClearcreditToken::where('trx_id', $trx_id)->update([

                                'token' => $no_kct_token,
                                'status' => 2

                            ]);

                            $trx_id = $trx_id;
                            $user = User::where('id', $trx->user_id)->first();
                            $email = $user->email;
                            $token = $no_kct_token;
                            $title = "Clear Credit Token";


                            send_email_token_others($email, $token, $meterNo, $title);


                            Transaction::where('trx_id', $trx_id)->update([
                                'status' => 2,
                            ]);

                            $type = "clear_credit";
                            return redirect("admin/recepit?trx_id=$trx_id&type=$type");


                        } else {

                            Transaction::where('trx_id', $trx_id)->update([
                                'service' => "CLEAR CREDIT TOKEN PURCHASE",
                                'service_type' => "meter",
                                'status' => 0,
                                'tariff_id' => $request->tariff_id,
                                'note' => json_encode($no_kct_data) . "|" . json_encode($databody)
                            ]);

                            User::where('id', Auth::id())->increment('main_wallet', $trx->amount);


                            return redirect('admin/clear-credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                        }


                    }


                    return redirect('admin/clear-credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


            }

        }catch (Exception $e) {
                return back()->with('error', $e);
        }


            try {

            if ($request->pay_type == 'flutterwave') {


                $estate_id = $request->estate_id;
                $est = Estate::where('id', $estate_id)->first();
                if ($est->charge_fee < 0) {

                    $fee_in_percent = $est->charge_fee_percent;
                    $fee = ($fee_in_percent / $request->amount) * 100;
                } else {
                    $fee = $est->charge_fee;
                }


                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $fl = Setting::where('id', 1)->first();
                $secretKey = $fl->flutterwave_secret;
                $fpublic = $fl->flutterwave_public;
                $url = url('');

                $databody = array(
                    'title' => 'Payment for services',
                    'amount' => $request->amount,
                    'currency' => 'NGN',
                    'redirect_url' => $url . "/admin/flutter-verify-clear-credit",
                    'customer' => [
                        'email' => $email,
                        'phonenumber' => $phone,
                        'name' => Auth::user()->first_name . " " . Auth::user()->last_name,
                    ],
                    'tx_ref' => $trx_id,

                );

                $body = json_encode($databody);
                $curl = curl_init();

                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.flutterwave.com/v3/payments',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => array(
                        'Accept: application/json',
                        'Content-Type: application/json',
                        'Authorization: Bearer ' . $secretKey,
                    ),
                ));

                $var = curl_exec($curl);
                curl_close($curl);
                $var = json_decode($var);
                $status = $var->status ?? null;


                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->estate_id = Auth::user()->estate_id;
                $trx->pay_type = "flutterwave";
                $trx->service_type = $request->service;
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->save();

                if ($status == "success") {
                    return redirect()->away($var->data->link);

                }


            }

        } catch (Exception $e) {
            return back()->with('error', $e);
        }


        if ($request->pay_type == 'paystack') {

            try {

                $estate_id = $request->estate_id ?? null;
                if ($estate_id === null) {
                    $estate_id = Auth::user()->estate_id;
                }
                $est = Estate::where('id', $estate_id)->first();
                if ($est->charge_fee < 0) {

                    $fee_in_percent = $est->charge_fee_percent;
                    $fee = ($fee_in_percent / $request->amount) * 100;
                } else {
                    $fee = $est->charge_fee;
                }

                $email = Auth::user()->email;

                // // UPDATED: Get tariff_index from Tariff model using helper method
                // try {
                //     $tariff_index = $this->getTariffIndexWithValidation($cdt->tariff_id);
                // } catch (\Exception $e) {
                //     ClearcreditToken::where('trx_id', $trx_id)->update(['status' => 0]);
                //     Transaction::where('trx_id', $trx_id)->update(['status' => 0]);
                //     return redirect('admin/clear-credit-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
                // }

                // Get user_id from meter number
                $user_id = User::where('meterNo', $request->meterNo)->firstOrFail()->id;

                // Use PaystackPaymentService for payment initialization
                $databody = [
                    "amount" => $request->amount * 100,
                    "email" => strtolower(trim($email)),
                    "sub_account" => 'ACCT_nd2zcvugcv5zfqp',
                    "metadata" => [],
                ];

                $payment_init = app(\App\Services\PaystackPaymentService::class)->makePayment($databody);
                $status = $payment_init['status'];

                if (!$status) {
                    Logger::warning("Payment init by {$email} Failed for clear credit token");
                    return redirect('/admin/clear-credit-token')->with(
                        'error',
                        $payment_init['message'] ?? "Payment not available at the moment, kindly select another payment option"
                    );
                }

                $trx_id = $payment_init['reference'];

                if ($status === true) {
                    // Build action_payload for RequestActionHandler
                    $action_payload = [
                        'action' => 'momas_clear_credit_token',
                        'tariff_id' => $request->tariff_id,
                        'user_id' => $user_id,
                        'email' => $email,
                        'meterNo' => $request->meterNo,
                    ];

                    $cdt = new ClearcreditToken();
                    $cdt->user_id = $request->user_id;
                    $cdt->trx_id = $trx_id;
                    $cdt->meterNo = $request->meterNo;
                    $cdt->amount = $request->amount;
                    $cdt->vat = $request->vat;
                    $cdt->estate_name = $request->estate_name;
                    $cdt->estate_id = $request->estate_name;
                    $cdt->tariff_id = $request->tariff_id;
                    $cdt->vatAmount = $request->vatAmount;
                    $cdt->costOfUnit = $request->costOfUnit;
                    $cdt->tariffPerKWatt = $request->tariffPerKWatt;
                    $cdt->status = 0;
                    $cdt->save();

                    // Create ClearcreditToken record before payment
                    // $cdt = ClearcreditToken::create([
                    //     'trx_id' => $trx_id,
                    //     'user_id' => $user_id,
                    //     'meterNo' => $request->meterNo,
                    //     'amount' => $request->amount ?? 0,
                    //     'amount_charged' => $request->amount ?? 0,
                    //     'customer_email' => $email,
                    //     'fee' => $fee ?? 0,
                    //     'vat' => $request->vat ?? 0,
                    //     'estate_id' => $estate_id,
                    //     'estate_name' => $request->estate_name,
                    //     'tariff_id' => $request->tariff_id,
                    //     'tariff_amount' => $request->tariff_amount ?? 0,
                    //     'vatAmount' => $request->vatAmount ?? 0,
                    //     'costOfUnit' => $request->costOfUnit ?? 0,
                    //     'unitkwh' => $request->unit ?? 0,
                    //     'tariffPerKWatt' => $request->tariffPerKWatt ?? 0,
                    //     'token' => null,
                    //     'status' => 0
                    // ]);

                    // Create transaction record with action_payload
                    $trx = new Transaction();
                    $trx->user_id = Auth::id();
                    $trx->estate_id = $estate_id;
                    $trx->pay_type = "paystack";
                    $trx->amount = $request->amount;
                    $trx->fee = $fee;
                    $trx->trx_id = $trx_id;
                    $trx->payment_ref = $trx_id;
                    $trx->service_type = "clear_credit_token";
                    $trx->status = 0; // 0 = Pending payment verification
                    $trx->action_payload = json_encode($action_payload);
                    $trx->save();

                    return redirect()->away($payment_init['data']['authorization_url']);
                }

            } catch (Exception $e) {
                Logger::error('Paystack clear credit token transaction error', ['exception' => $e]);
                return redirect('/admin/clear-credit-token')->with('error', $e->getMessage());
            }

        }


        if ($request->pay_type == 'remita') {
            try {
                $estate_id = $request->estate_id ?? Auth::user()->estate_id;
                $est = Estate::where('id', $estate_id)->first();
                if ($est->charge_fee < 0) {
                    $fee = ($est->charge_fee_percent / $request->amount) * 100;
                } else {
                    $fee = $est->charge_fee;
                }

                $email = Auth::user()->email;
                $phone = Auth::user()->phone ?? "012345678";
                $userName = Auth::user()->first_name . " " . Auth::user()->last_name;
                $user_id = User::where('meterNo', $request->meterNo)->firstOrFail()->id;

                $remitaService = new RemitaPaymentService();
                $payment_init = $remitaService->makePayment([
                    'amount' => $request->amount,
                    'email' => strtolower(trim($email)),
                    'name' => $userName,
                    'phone' => $phone,
                    'description' => 'Payment for clear credit token',
                ]);

                if (!isset($payment_init['status']) || !$payment_init['status']) {
                    Logger::warning("Remita payment init failed for clear credit token");
                    return redirect('/admin/clear-credit-token')->with('error',
                        $payment_init['message'] ?? 'Payment not available');
                }

                $trx_id = $payment_init['reference'];
                $rrr = $payment_init['rrr'];

                $action_payload = [
                    'action' => 'momas_clear_credit_token',
                    'tariff_id' => $request->tariff_id,
                    'user_id' => $user_id,
                    'email' => $email,
                    'meterNo' => $request->meterNo,
                ];

                $cdt->trx_id = $trx_id;
                $cdt->save();

                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->estate_id = $estate_id;
                $trx->pay_type = "remita";
                $trx->amount = $request->amount;
                $trx->fee = $fee;
                $trx->trx_id = $trx_id;
                $trx->payment_ref = $rrr;
                $trx->service_type = "clear_credit_token";
                $trx->status = 0;
                $trx->action_payload = json_encode($action_payload);
                $trx->save();

                return response()->json([
                    'status' => true,
                    'rrr' => $rrr,
                    'trx_id' => $trx_id,
                ], 200);

            } catch (Exception $e) {
                Logger::error('Remita clear credit token error', ['exception' => $e]);
                return redirect('/admin/clear-credit-token')->with('error', $e->getMessage());
            }
        }


        try {
            if ($request->pay_type == 'wallet') {
                $trx_id = "TRX" . random_int(0000000, 9999999);
                $email = Auth::user()->email;


                if (Auth::user()->main_wallet < $request->amount) {
                    $code = 422;
                    $message = "Insufficient Funds";
                    return error($message, $code);
                }


                User::where('id', Auth::id())->decrement('main_wallet', $request->amount);

                $trx = new Transaction();
                $trx->user_id = Auth::id();
                $trx->pay_type = "wallet";
                $trx->amount = $request->amount;
                $trx->service_type = $request->service;
                $trx->trx_id = $trx_id;
                $trx->save();

                return response()->json([
                    'status' => "success",
                    'ref' => $trx_id,
                ], 200);

            }


        } catch (Exception $e) {
            return back()->with('error', $e);
        }


    }


    public function generate_compensation_meter_token(request $request)
    {
        try
            {

                Logger::info('generate_compensation_meter_token called', [
                    'request' => $request->all(),
                ]);

                $trx_id = "COMP" . random_int(000000, 999999);
                $estate_id = $request->estate_id;
                $cdt = new CompensationToken();
                $cdt->user_id = $request->user_id;
                $cdt->trx_id = $trx_id;
                $cdt->meterNo = $request->meterNo;
                $cdt->amount = $request->amount;
                $cdt->vat = $request->vat;
                $cdt->estate_name = $request->estate_name;
                $cdt->estate_id = $estate_id;
                $cdt->tariff_id = $request->t_index;
                $cdt->vatAmount = $request->vatAmount;
                $cdt->costOfUnit = $request->costOfUnit;
                $cdt->tariffPerKWatt = $request->tariffPerKWatt;
                // Log before saving
                Logger::info('CompensationToken about to be saved', $cdt->attributesToArray());

                $cdt->save();


                $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
                if ($meter == null) {
                    return back()->with('error', "meter not found");
                }

                // Get tariff_index from the selected tariff
                // try {
                //     $tariff_index = $this->getTariffIndexWithValidation($request->tariff_id);
                // } catch (\Exception $e) {
                //     return back()->with('error', 'Tariff Index Error: ' . $e->getMessage());
                // }

                $tariff_index = $request->t_index;

                $databody = [
                    'meterType' => $meter->KRN1 ?? "STS6",
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC ?? 901102,
                    'ti' => $tariff_index,
                    'amount' => (int)$request->amount,
                ];
                Logger::info('CompensationToken data body', ['request body' => $databody]);


                $response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/tokenGen', $databody);
                $error = $response->json() ?? null;


                if ($response->successful()) {

                    $get_token = $response->json();
                    $token_data = json_decode($get_token, true);

                    Logger::info('CompensationToken response', ['response' => $token_data]);

                    $status = $token_data['code'] ?? null;


                    if ($status == "SUCCESS") {

                        $token = $token_data['tokens'][0];
                        $user = User::where('id', $meter->user_id)->first();
                        $email = $user->email;
                        $amount = $request->amount;
                        send_email_token($email, $token, $amount);


                        $trx = new Transaction();
                        $trx->trx_id = $trx_id;
                        $trx->user_id = $meter->user_id;
                        $trx->estate_id = $estate_id;
                        $trx->pay_type = null;
                        $trx->service_type = "compensation_token";
                        $trx->tariff_id = $request->t_index;
                        $trx->payment_ref = "Meter Token";
                        $trx->amount = $request->amount;
                        $trx->unit_amount = $request->costOfUnit;

                        // Log before saving
                        Logger::info('Transaction to be saved', $trx->attributesToArray());

                        $trx->save();

                        CompensationToken::where('id', $cdt->id)->update(['token' => $token, 'status' => 2]);

                        return redirect("admin/recepit?trx_id=$trx->trx_id&type=compensation");


                    } else {

                        $trx = new Transaction();
                        $trx->trx_id = "COMP" . random_int(000000, 999999);
                        $trx->user_id = $meter->user_id;
                        $trx->estate_id = $estate_id;
                        $trx->pay_type = null;
                        $trx->service_type = "compensation_token";
                        $trx->tariff_id = $request->t_index;
                        $trx->payment_ref = "Meter Token";
                        $trx->amount = $request->amount;
                        $trx->unit_amount = $request->costOfUnit;
                        // Log before saving
                        Logger::info('Transaction to be saved', $trx->attributesToArray());
                        $trx->save();

                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->t_index,
                            'note' => json_encode($get_token) . "|" . json_encode($databody)

                        ]);

                        User::where('id', Auth::id())->increment('main_wallet', $trx->amount);


                        return redirect('admin/compensation-token')->with('error', $error['errors'][0]['title'] ?? $error . " | " . json_encode($databody));

                    }


                }


                return redirect('admin/compensation-token')->with('error', $error['errors'][0]['title'] ?? $error . " | " . json_encode($databody));

            }
        catch (Exception $e) {
            //    return back()->with('error', $e);
                Logger::error('Paystack validation error', ['exception' => $e]);
                return back()->with('error', $e->getMessage());
                // return redirect('/admin/credit-token')->with('error', $e->getMessage());
            }
    }

        // Paystack verification for web
        // Added try catch block for error handling

    public function paystack_verify_web(request $request)
    {
        // return null;
        try {


        Logger::info('paystack_verify_web called', [
            'request' => $request->all(),
        ]);

        $fl = Setting::where('id', 1)->first();
        $pksecret = $fl->paystack_secret;
        $transactionId = $request->reference;

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.paystack.co/transaction/verify/$transactionId",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer $pksecret",
                "Cache-Control: no-cache",
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);

         // Log the decoded object as JSON for readability
        Logger::info('Paystack verify response', ['response' => $var]);

        $status1 = $var->status ?? null;
        $status = $var->data->status ?? null;
        $ref = $var->data->reference ?? null;
        $trx_id = $var->data->metadata->ref ?? null;


        // Added null and false checks
        if ($status1 === null) {
            return redirect('/admin/credit-token')->with(
                'error',
                "Paystack error: No response. Check internet connection."
            );
        }

        if ($status1 === false) {
            CreditToken::where('trx_id', $trx_id)->update(['status' => 3]);
            Transaction::where('trx_id', $trx_id)->update(['status' => 3]);

            return redirect('/admin/credit-token')->with(
                'error',
                $var->message ?? "Payment not available at the moment, kindly select another payment option"
            );
        }


        $ck_transaction = Transaction::where('trx_id', $var->data->metadata->ref)->first()->status ?? null;
        if ($ck_transaction === null) {


            if ($status === 'success') {


                Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2, 'payment_ref' => $ref]);
                $meterNo = CreditToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = CreditToken::where('trx_id', $var->data->metadata->ref)->first();
                $traff_id = CreditToken::where('trx_id', $var->data->metadata->ref)->first();



                // Get tariff_index from Tariff model
                // try {
                //     $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                // } catch (\Exception $e) {
                //     CreditToken::where('trx_id', $var->data->metadata->ref)->update(['status' => 3]);
                //     Transaction::where('trx_id', $trx->trx_id)->update(['status' => 3]);
                //     return redirect()->back()->with('error', 'Tariff Index Error: ' . $e->getMessage());
                // }

                $tariff_index = $trx->tariff_id;   //Tariff index directly from CreditToken table

                $databody = [
                    'meterType' => $meter->KRN1,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC,
                    'ti' => $tariff_index,
                    'amount' => (float)$trx->unitkwh,
                ];

                 Logger::info('Credit token data body', ['request body' => $databody]);

                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/tokenGen', $databody);
                $error = $no_kct_response->json() ?? null;


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);

                    Logger::info('Credit token response', ['response' => $no_kct_data]);

                    $status = $no_kct_data['code'] ?? null;


                    if ($status === "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        CreditToken::where('trx_id', $var->data->metadata->ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $var->data->metadata->ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "credit_token";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");


                    } else {

                        Transaction::where('trx_id', $trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($error['errors'][0]['title'] ?? $no_kct_response->json()) . "|" . json_encode($databody)


                        ]);

                        User::where('id', Auth::id())->increment('main_wallet', $trx->amount);


                        return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                    }


                }


                return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


            } else {
                $ref = Transaction::where('trx_id', $var->data->metadata->ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }

        if ($ck_transaction === 0) {

            if ($status === 'success') {

                Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2]);
                $meterNo = CreditToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = CreditToken::where('trx_id', $var->data->metadata->ref)->first();
                $traff_id = CreditToken::where('trx_id', $var->data->metadata->ref)->first();
                $user = User::where('meterNo', $meterNo)->first();

                // Get tariff_index from Tariff model
                // try {
                //     $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                // } catch (\Exception $e) {
                //     CreditToken::where('trx_id', $var->data->metadata->ref)->update(['status' => 3]);
                //     Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 3]);
                //     return redirect()->back()->with('error', 'Tariff Index Error: ' . $e->getMessage());
                // }

                $tariff_index = $trx->tariff_id;   //Tariff index directly from CreditToken table

                $databody = [
                    'meterType' => $meter->KRN1,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC,
                    'ti' => $tariff_index,
                    'amount' => (float)$trx->unitkwh,
                ];

                Logger::info('Credit token data body', ['request body' => $databody]);

                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/tokenGen', $databody);


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);

                    Logger::info('Credit token response', ['response' => $no_kct_data]);

                    $status = $no_kct_data['code'] ?? null;

                    if ($status == "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        CreditToken::where('trx_id', $var->data->metadata->ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $var->data->metadata->ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "credit_token";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");

                    } else {

                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);
                        return redirect('admin/credit-token')->with('error', json_encode($no_kct_data) . " | " . json_encode($databody));

                    }


                }


            } else {
                $ref = Transaction::where('trx_id', $var->data->metadata->ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }
           } catch (Exception $e) {
            //    return back()->with('error', $e);
                Logger::error('Paystack validation error', ['exception' => $e]);
                return redirect('/admin/credit-token')->with('error', $e->getMessage());
           }

    }

    public function retry_generate_credit_token(request $request)
    {
        $access_point = $request->header('Access-Point') ?? 'web';

        try {
            Logger::info('retry_generate_credit_token called', [
                'request' => $request->all(),
            ]);

            $type = "credit_token";
            $trx_id = $request->trx_id ?? $request->trxref;

            $get_trx =  Transaction::where('trx_id', $trx_id)->first() ?? null;

            if($get_trx){

                if ($get_trx->status == 2) {
                    return redirect("admin/recepit?trx_id=$trx_id&type=$type");
                }

                if($get_trx->pay_type == "paystack"){

                    $transactionId = $get_trx->trx_id;

                    // Use PaystackPaymentService for transaction verification
                    $verify_result = app(\App\Services\PaystackPaymentService::class)->verifyTransaction($transactionId);
                    Logger::info('Paystack verify response', ['response' => $verify_result]);

                    if (!$verify_result['status']) {
                        return back()->with('error', $verify_result['message'] ?? 'Transaction verification failed');
                    }

                    $status = $verify_result['data']['status'] ?? null;
                    $ref = $verify_result['data']['reference'] ?? null;
                    $trx_id = $verify_result['data']['reference'] ?? null;


                    $ck_transaction = Transaction::where('trx_id', $trx_id)->first()->status ?? null;

                    if ($verify_result['is_successful']) {
                        Transaction::where('trx_id', $trx_id)->update(['status' => 3]);
                    }
                    // dd($request->all(), $trx_id);
                    $cdt = CreditToken::where('trx_id', $trx_id)->first();
                    $meterNo = $cdt->meterNo;
                    $meter = Meter::where('meterNo', $meterNo)->first();
                    $trx = Transaction::where('trx_id', $trx_id)->first();
                    $user = User::where('meterNo', $meterNo)->first();


                    $action_payload = json_decode($trx->action_payload, true);

                    /**
                     * tariff_id by trx
                     * unit by cred_tk
                     * vat by cdt
                     * $vending amount by cdt
                     */

                    $tariff_id = $trx->tariff_id;
                    $unit = $cdt->unitkwh;
                    $vat = $cdt->vat;
                    $vending_amount = $cdt->costOfUnit;


                    if ($action_payload) {

                        $tariff_id = $action_payload['tariff_id'];
                        $unit = $action_payload['vend_amount_kw_per_naira'];
                        $vat = $action_payload['vat_amount'];
                        $vending_amount = $action_payload['vending_amount'];
                        $receiver_meterNo = $action_payload['receiver_meterNo'] ?? '';
                    }


                    $access_point = $request->header('Access-Point') ?? 'web';
                    $action = $access_point == 'mobile' ? 'momas_meter' : 'momas_meter_web';

                    handle_pay_arrears($trx_id, $trx->user_id, 'utilities');

                    $meter->getNewToken($tariff_id, $trx_id, verify:"verify", receiver_meterNo:$receiver_meterNo, action:$action);



                    // if ($ck_transaction === null) {
                    //     if ($status === 'success') {
                    //         Transaction::where('trx_id', $trx_id)->update(['status' => 2, 'payment_ref' => $ref]);
                    //         $meterNo = CreditToken::where('trx_id', $trx_id)->first()->meterNo;
                    //         $meter = Meter::where('meterNo', $meterNo)->first();
                    //         $trx = CreditToken::where('trx_id', $trx_id)->first();
                    //         $traff_id = CreditToken::where('trx_id', $trx_id)->first();

                    //         $databody = [
                    //             'meterType' => $meter->KRN2,
                    //             'meterNo' => $meter->meterNo,
                    //             'sgc' => (int)$meter->NewSGC,
                    //             'ti' => $trx->tariff_id,
                    //             'amount' => (float)$trx->unitkwh,
                    //         ];

                    //         Logger::info('Credit token data body', ['request body' => $databody]);

                    //         $url = "http://169.239.189.91:19071/tokenGen";

                    //         $no_kct_response = Http::withOptions([
                    //             'verify' => false,
                    //             'timeout' => 10,
                    //         ])->post($url, $databody);
                    //         $error = $no_kct_response->json() ?? null;


                    //         if ($no_kct_response->successful()) {
                    //             $no_kct = $no_kct_response->json();
                    //             $no_kct_data = json_decode($no_kct, true);
                    //             Logger::info('Credit token response', ['response' => $no_kct_data]);
                    //             $status1 = $no_kct_data['code'] ?? null;


                    //             if ($status1 === "SUCCESS") {

                    //                 $no_kct_token = $no_kct_data['tokens'][0];
                    //                 CreditToken::where('trx_id', $trx_id)->update([

                    //                     'token' => $no_kct_token,
                    //                     'status' => 2

                    //                 ]);

                    //                 $user = User::where('id', $trx->user_id)->first();
                    //                 $email = $user->email;
                    //                 $token = $no_kct_token;
                    //                 $amount = $trx->amount;


                    //                 send_email_token($email, $token, $amount);


                    //                 Transaction::where('trx_id', $trx_id)->update([
                    //                     'status' => 2,
                    //                 ]);

                    //                 $type = "credit_token";
                    //                 return redirect("admin/recepit?trx_id=$trx_id&type=$type");


                    //             } else {

                    //                 Transaction::where('trx_id', $trx_id)->update([
                    //                     'service' => "METER PURCHASE",
                    //                     'service_type' => "meter",
                    //                     'status' => 3,
                    //                     'tariff_id' => $request->tariff_id,
                    //                     'note' => json_encode($error['errors'][0]['title'] ?? $no_kct_response->json()) . "|" . json_encode($databody)


                    //                 ]);

                    //                 User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);


                    //                 return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                    //             }


                    //         }


                    //         return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


                    //     } else {
                    //         return back()->with('error', "Payment not found or failed on Paystack, Please try again");
                    //     }

                    // }

                    // if ($ck_transaction === 0) {

                    //     if ($status === 'success') {


                    //         Transaction::where('trx_id', $trx_id)->update(['status' => 2]);
                    //         $meterNo = CreditToken::where('trx_id', $trx_id)->first()->meterNo;
                    //         $meter = Meter::where('meterNo', $meterNo)->first();
                    //         $trx = CreditToken::where('trx_id', $trx_id)->first();
                    //         $traff_id = CreditToken::where('trx_id', $trx_id)->first()->tariff_id;
                    //         $user = User::where('meterNo', $meterNo)->first();


                    //         $databody = [
                    //             'meterType' => $meter->KRN2,
                    //             'meterNo' => $meter->meterNo,
                    //             'sgc' => (int)$meter->OldSGC,
                    //             'ti' => $trx->tariff_id,
                    //             'amount' => $trx->costOfUnit,
                    //         ];

                    //         Logger::info('Credit token data body', ['request body' => $databody]);

                    //         $no_kct_response = Http::withOptions([
                    //             'verify' => false,
                    //             'timeout' => 10,
                    //         ])->post('http://169.239.189.91:19071/tokenGen', $databody);


                    //         if ($no_kct_response->successful()) {
                    //             $no_kct = $no_kct_response->json();
                    //             $no_kct_data = json_decode($no_kct, true);
                    //             Logger::info('Credit token response', ['response' => $no_kct_data]);
                    //             $status1 = $no_kct_data['code'] ?? null;

                    //             if ($status1 === "SUCCESS") {

                    //                 $no_kct_token = $no_kct_data['tokens'][0];
                    //                 CreditToken::where('trx_id', $trx_id)->update([

                    //                     'token' => $no_kct_token,
                    //                     'status' => 2

                    //                 ]);

                    //                 $user = User::where('id', $trx->user_id)->first();
                    //                 $email = $user->email;
                    //                 $token = $no_kct_token;
                    //                 $amount = $trx->amount;


                    //                 send_email_token($email, $token, $amount);


                    //                 Transaction::where('trx_id', $trx_id)->update([
                    //                     'status' => 2,
                    //                 ]);

                    //                 $type = "credit_token";
                    //                 return redirect("admin/recepit?trx_id=$trx_id&type=$type");

                    //             } else {

                    //                 Transaction::where('trx_id', $trx_id)->update([
                    //                     'service' => "METER PURCHASE",
                    //                     'service_type' => "meter",
                    //                     'status' => 3,
                    //                     'tariff_id' => $request->tariff_id,
                    //                     'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                    //                 ]);

                    //                 User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);
                    //                 return redirect('admin/credit-token')->with('error', json_encode($no_kct_data) . " | " . json_encode($databody));

                    //             }


                    //         }

                    //     } else {
                    //         $ref = $trx_id;
                    //         $url = url('') . "/payment?ref=$ref&status=failure";
                    //         return redirect($url);
                    //     }

                    // }

                    // if ($ck_transaction === 3) {
                    //     return back()->with('error', "Payment not found or failed on Paystack, Please initiate a new purchase");
                    // } else {
                    //     return back()->with('error', "Payment not found or failed on Paystack, Please initiate a new purchase");
                    // }

                    if ($access_point === 'mobile') {
                        return StandardResponse::success(201, 'Generated token successfully', [
                            'receipt' => TransactionController::getReceiptData($trx_id, $user->id),
                        ]);
                    }

                    return redirect("admin/recepit?trx_id=$trx_id&type=$type");
                }
            }

            if ($access_point === 'mobile') {
                return StandardResponse::success(404, 'Transaction Not Found', []);
            }

            return back()->with('error', 'Transction Not Found');

        } catch (Exception $e) {
        //    return back()->with('error', $e);
            Logger::error('retry_generate_credit_token error: ', ['exception' => $e]);


            if ($access_point === 'mobile') {
                return StandardResponse::success(404, 'An Error Occurred', []);
            }

            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Retry generating a tamper token for a failed transaction
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function retry_generate_tamper_token(Request $request)
    {
        try {
            Logger::info('retry_generate_tamper_token called', [
                'request' => $request->all(),
            ]);

            $get_trx = Transaction::where('trx_id', $request->trx_id)->first() ?? null;

            if ($get_trx) {
                if ($get_trx->pay_type == "paystack") {
                    $transactionId = $get_trx->payment_ref;

                    // Use PaystackPaymentService for transaction verification
                    $verify_result = app(\App\Services\PaystackPaymentService::class)->verifyTransaction($transactionId);
                    Logger::info('Paystack verify response for tamper token', ['response' => $verify_result]);

                    if (!$verify_result['status']) {
                        return back()->with('error', $verify_result['message'] ?? 'Transaction verification failed');
                    }

                    $status = $verify_result['data']['status'] ?? null;
                    $ref = $verify_result['data']['reference'] ?? null;
                    $trx_id = $verify_result['data']['reference'] ?? null;

                    $ck_transaction = Transaction::where('trx_id', $trx_id)->first()->status ?? null;

                    $meterNo = TamperToken::where('trx_id', $trx_id)->first()->meterNo;
                    $meter = Meter::where('meterNo', $meterNo)->first();
                    $trx = Transaction::where('trx_id', $trx_id)->first();
                    $user = User::where('meterNo', $meterNo)->first();

                    $action_payload = json_decode($trx->action_payload, true);
                    $tariff_id = $action_payload['tariff_id'];
                    $vending_amount = $action_payload['vending_amount'];
                    $email = $action_payload['email'] ?? $user->email;

                    // Call getNewTamperToken method on the meter
                    $meter->getNewTamperToken($tariff_id, $trx_id, $vending_amount, $email, $verify = 'null');

                    return back()->with('success', 'Tamper token generated successfully');
                }

                return back()->with('error', 'Payment type not supported for tamper token retry');
            }

            return back()->with('error', 'Transaction Not Found');

        } catch (Exception $e) {
            Logger::error('retry_generate_tamper_token error: ', ['exception' => $e]);
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Retry generating a KCT token for a failed transaction
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function retry_generate_kct_token(Request $request)
    {
        try {
            Logger::info('retry_generate_kct_token called', [
                'request' => $request->all(),
            ]);

            $get_trx = Transaction::where('trx_id', $request->trx_id)->first() ?? null;

            if ($get_trx) {
                if ($get_trx->pay_type == "paystack") {
                    $transactionId = $get_trx->payment_ref;

                    // Use PaystackPaymentService for transaction verification
                    $verify_result = app(\App\Services\PaystackPaymentService::class)->verifyTransaction($transactionId);
                    Logger::info('Paystack verify response for KCT token', ['response' => $verify_result]);

                    if (!$verify_result['status']) {
                        return back()->with('error', $verify_result['message'] ?? 'Transaction verification failed');
                    }

                    $status = $verify_result['data']['status'] ?? null;
                    $ref = $verify_result['data']['reference'] ?? null;
                    $trx_id = $verify_result['data']['reference'] ?? null;

                    $ck_transaction = Transaction::where('trx_id', $trx_id)->first()->status ?? null;

                    $meterNo = KctToken::where('trx_id', $trx_id)->first()->meterNo;
                    $meter = Meter::where('meterNo', $meterNo)->first();
                    $trx = Transaction::where('trx_id', $trx_id)->first();
                    $user = User::where('meterNo', $meterNo)->first();

                    $action_payload = json_decode($trx->action_payload, true);
                    $meterNo = $action_payload['meterNo'];
                    $sgc = $action_payload['sgc'];
                    $tosgc = $action_payload['tosgc'];
                    $ti = $action_payload['ti'];
                    $toti = $action_payload['toti'] ?? 1;

                    // Call getNewKctToken method on the meter with verify='null' to skip payment verification
                    $meter->getNewKctToken($trx_id, $meterNo, $sgc, $tosgc, $ti, $toti, $verify = 'null');

                    return back()->with('success', 'KCT token generated successfully');
                }

                return back()->with('error', 'Payment type not supported for KCT token retry');
            }

            return back()->with('error', 'Transaction Not Found');

        } catch (Exception $e) {
            Logger::error('retry_generate_kct_token error: ', ['exception' => $e]);
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Retry generating a clear credit token for a failed transaction
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function retry_generate_clear_credit_token(Request $request)
    {
        try {
            Logger::info('retry_generate_clear_credit_token called', [
                'request' => $request->all(),
            ]);

            $get_trx = Transaction::where('trx_id', $request->trx_id)->first() ?? null;

            if ($get_trx) {
                if ($get_trx->pay_type == "paystack") {
                    $transactionId = $get_trx->payment_ref;

                    // Use PaystackPaymentService for transaction verification
                    $verify_result = app(\App\Services\PaystackPaymentService::class)->verifyTransaction($transactionId);
                    Logger::info('Paystack verify response for clear credit token', ['response' => $verify_result]);

                    if (!$verify_result['status']) {
                        return back()->with('error', $verify_result['message'] ?? 'Transaction verification failed');
                    }

                    $status = $verify_result['data']['status'] ?? null;
                    $ref = $verify_result['data']['reference'] ?? null;
                    $trx_id = $verify_result['data']['reference'] ?? null;

                    $ck_transaction = Transaction::where('trx_id', $trx_id)->first()->status ?? null;

                    $meterNo = ClearcreditToken::where('trx_id', $trx_id)->first()->meterNo;
                    $meter = Meter::where('meterNo', $meterNo)->first();
                    $trx = Transaction::where('trx_id', $trx_id)->first();
                    $user = User::where('meterNo', $meterNo)->first();

                    $action_payload = json_decode($trx->action_payload, true);
                    $tariff_id = $action_payload['tariff_id'];
                    $email = $action_payload['email'] ?? $user->email;

                    // Call getNewClearCreditToken method on the meter with verify='null' to skip payment verification
                    $meter->getNewClearCreditToken($tariff_id, $trx_id, $email, $verify = 'null');

                    return back()->with('success', 'Clear credit token generated successfully');
                }

                return back()->with('error', 'Payment type not supported for clear credit token retry');
            }

            return back()->with('error', 'Transaction Not Found');

        } catch (Exception $e) {
            Logger::error('retry_generate_clear_credit_token error: ', ['exception' => $e]);
            return back()->with('error', $e->getMessage());
        }
    }

    public function paystack_verify_kct(request $request)
    {
        Logger::info('paystack_verify_kct called', [
            'request' => $request->all(),
        ]);

        $fl = Setting::where('id', 1)->first();
        $pksecret = $fl->paystack_secret;
        $transactionId = $request->reference;

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.paystack.co/transaction/verify/$transactionId",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer $pksecret",
                "Cache-Control: no-cache",
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);
        $status = $var->data->status ?? null;
        $reff = $var->data->reference ?? null;
        $ref = $var->data->metadata->ref ?? null;
        $trx_id = $var->data->metadata->ref ?? null;


        $ck_transaction = Transaction::where('trx_id', $ref)->first()->status ?? null;
        $service_type = Transaction::where('trx_id', $ref)->first()->service_type ?? null;

        // Route KCT tokens to proper handler when transaction status is 0 (pending)
        if ($ck_transaction === 0 && $service_type === 'kct_token' && $status === 'success') {
            $meterNo = KctToken::where('trx_id', $ref)->first()->meterNo ?? null;

            if (!$meterNo) {
                return redirect('admin/kct-token')->with('error', 'KCT Token record not found');
            }

            $meter = Meter::where('meterNo', $meterNo)->first();
            $trx = KctToken::where('trx_id', $ref)->first();

            if (!$meter) {
                return redirect('admin/kct-token')->with('error', 'Meter not found');
            }

            // Check if meter is configured for KCT (same logic as bypass)
            // $chk_kct = $meter->NeedKCT ?? 0;
            // if ($chk_kct === 0) {
            //     return redirect('admin/kct-token')->with('error', 'Meter is not configured to vend KCT');
            // }

            $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);
            $isGenTariff = $isDualTariff && ($trx->tariff_id === $meter->NewTariffDualID || $trx->tariff_id == $meter->OldTariffDualID);

            try {
                if ($isGenTariff) {
                    $ti = $this->getTariffIndexWithValidation($meter->OldTariffDualID);
                    $toti = $this->getTariffIndexWithValidation($meter->NewTariffDualID);
                    $sgc = (int)$meter->OldSGCDual;
                    $tosgc = (int)$meter->NewSGCDual;
                } else {
                    $ti = $this->getTariffIndexWithValidation($meter->OldTariffID);
                    $toti = $this->getTariffIndexWithValidation($meter->NewTariffID);
                    $sgc = (int)$meter->OldSGC;
                    $tosgc = (int)$meter->NewSGC;
                }
            } catch (\Exception $e) {
                KctToken::where('trx_id', $ref)->update(['status' => 3]);
                Transaction::where('trx_id', $ref)->update(['status' => 3]);
                return redirect('admin/kct-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
            }

            $kctdatabody = [
                'meterType' => $meter->KRN1,
                'tometerType' => $meter->KRN2,
                'meterNo' => $meterNo,
                'sgc' => $sgc,
                'tosgc' => $tosgc,
                'ti' => $ti,
                'toti' => $toti,
                'allow' => false,
                'allowkrn' => true,
            ];

            Logger::info('KCT Token data body', ['request body' => $kctdatabody]);

            $kct_response = Http::withOptions([
                'verify' => false,
                'timeout' => 10,
            ])->post('http://169.239.189.91:19071/kcttokenGen', $kctdatabody);

            if ($kct_response->successful()) {
                $kct = $kct_response->json();
                $kct_data = json_decode($kct, true);
                $status_code = $kct_data['code'] ?? null;

                if ($status_code == "SUCCESS") {
                    KctToken::where('trx_id', $ref)->update([
                        'kct_token1' => $kct_data['tokens'][0],
                        'kct_token2' => $kct_data['tokens'][1],
                        'status' => 2
                    ]);

                    Transaction::where('trx_id', $ref)->update(['status' => 2]);

                    return redirect("admin/recepit?trx_id=$ref&type=kct_token");
                } else {
                    Transaction::where('trx_id', $ref)->update([
                        'status' => 3,
                        'note' => json_encode($kct_data) . "|" . json_encode($kctdatabody)
                    ]);

                    KctToken::where('trx_id', $ref)->update(['status' => 0]);

                    return redirect('admin/kct-token')->with('error', 'KCT Token generation failed: ' . ($kct_data['message'] ?? 'Unknown error'));
                }
            } else {
                Transaction::where('trx_id', $ref)->update(['status' => 3]);
                KctToken::where('trx_id', $ref)->update(['status' => 3]);

                return redirect('admin/kct-token')->with('error', 'Failed to connect to KCT token generation service');
            }
        }

        // if ($ck_transaction === 0) {

        //     if ($status === 'success') {


        //         Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2]);
        //         $meterNo = CreditToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
        //         $meter = Meter::where('meterNo', $meterNo)->first();
        //         $trx = CreditToken::where('trx_id', $var->data->metadata->ref)->first();
        //         $traff_id = CreditToken::where('trx_id', $var->data->metadata->ref)->first();


        //         $databody = [
        //             'meterType' => $meter->KRN1,
        //             'meterNo' => $meter->meterNo,
        //             'sgc' => (int)$meter->OldSGC,
        //             'ti' => $trx->tariff_id,
        //             'amount' => $trx->costOfUnit,
        //         ];
        //         Logger::info('Credit token data body', ['request body' => $databody]);

        //         $no_kct_response = Http::withOptions([
        //             'verify' => false,
        //             'timeout' => 10,
        //         ])->post('http://169.239.189.91:19071/tokenGen', $databody);


        //         if ($no_kct_response->successful()) {
        //             $no_kct = $no_kct_response->json();
        //             $no_kct_data = json_decode($no_kct, true);
        //             $status = $no_kct_data['code'] ?? null;

        //             if ($status == "SUCCESS") {

        //                 $no_kct_token = $no_kct_data['tokens'][0];
        //                 CreditToken::where('trx_id', $var->data->metadata->ref)->update([

        //                     'token' => $no_kct_token,
        //                     'status' => 2

        //                 ]);

        //                 $trx_id = $var->data->metadata->ref;
        //                 $user = User::where('id', $trx->user_id)->first();
        //                 $email = $user->email;
        //                 $token = $no_kct_token;
        //                 $amount = $trx->amount;


        //                 send_email_token($email, $token, $amount);


        //                 Transaction::where('trx_id', $trx_id)->update([
        //                     'status' => 2,
        //                 ]);

        //                 return redirect("admin/recepit?trx_id=$ref&type=kct_token");

        //             } else {

        //                 Transaction::where('trx_id', $trx_id)->update([
        //                     'service' => "METER PURCHASE",
        //                     'service_type' => "meter",
        //                     'status' => 3,
        //                     'tariff_id' => $request->tariff_id,
        //                     'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


        //                 ]);

        //                 User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);
        //                 return redirect('admin/credit-token')->with('error', json_encode($no_kct_data) . " | " . json_encode($databody));

        //             }


        //         }


        //     } else {
        //         $ref = Transaction::where('trx_id', $var->data->metadata->ref)->first()->trx_id;
        //         $url = url('') . "/payment?ref=$ref&status=failure";
        //         return redirect($url);
        //     }

        // }


    }

    public function paystack_verify_web_tamper(request $request)
    {
        Logger::info('paystack_verify_web_tamper called', [
            'request' => $request->all(),
        ]);

        $fl = Setting::where('id', 1)->first();
        $pksecret = $fl->paystack_secret;
        $transactionId = $request->reference;

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.paystack.co/transaction/verify/$transactionId",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer $pksecret",
                "Cache-Control: no-cache",
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);
        $status = $var->data->status ?? null;
        // $ref = $var->data->reference ?? null;


        $ck_transaction = Transaction::where('trx_id', $var->data->metadata->ref)->first()->status ?? null;
        if ($ck_transaction === null) {
            if ($status === 'success') {


                Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2, 'payment_ref' => $var->data->reference]);
                $meterNo = TamperToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = TamperToken::where('trx_id', $var->data->metadata->ref)->first();
                $traff_id = TamperToken::where('trx_id', $var->data->metadata->ref)->first();
                // $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                $tariff_index = $trx->tariff_id;   //Tariff index directly from TamperToken table

                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC,
                    'ti' => $tariff_index,
                    'sbc' => 5,
                    'amount' => 10,
                ];

                Logger::info('Tamper token data body', ['request body' => $databody]);


                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/msetokenGen', $databody);
                $error = $no_kct_response->json() ?? null;


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;


                    if ($status === "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        TamperToken::where('trx_id', $var->data->metadata->ref)->update([
                            'token' => $no_kct_token,
                            'status' => 2
                        ]);

                        $trx_id = $var->data->metadata->ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "tamper";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");

                    } else {

                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'service' => "TAMPER TOKEN PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)
                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);


                        return redirect('admin/tamper-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                    }


                }


                return redirect('admin/tamper-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


            } else {
                $ref = Transaction::where('trx_id', $var->data->metadata->ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }

        if ($ck_transaction === 0) {

            if ($status === 'success') {

                Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2]);
                $meterNo = TamperToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = TamperToken::where('trx_id', $var->data->metadata->ref)->first();
                $traff_id = TamperToken::where('trx_id', $var->data->metadata->ref)->first();
                $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);

                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC,
                    'ti' => $tariff_index,
                    'sbc' => 5,
                    'amount' => 10,
                ];

                Logger::info('Tamper token data body', ['request body' => $databody]);

                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/msetokenGen', $databody);


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;

                    if ($status === "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        TamperToken::where('trx_id', $var->data->metadata->ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $var->data->metadata->ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "tamper";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");

                    } else {

                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'service' => "CLEAR TAMPER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);
                        return redirect('admin/credit-token')->with('error', json_encode($no_kct_data) . " | " . json_encode($databody));

                    }


                }


            } else {
                $ref = Transaction::where('trx_id', $var->data->metadata->ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }


    }

    public function paystack_clear_credit(request $request)
    {
        Logger::info('paystack_clear_credit called', [
            'request' => $request->all(),
        ]);

        $fl = Setting::where('id', 1)->first();
        $pksecret = $fl->paystack_secret;
        $transactionId = $request->reference;

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://api.paystack.co/transaction/verify/$transactionId",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer $pksecret",
                "Cache-Control: no-cache",
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);
        $status = $var->data->status ?? null;
        $ref = $var->data->reference ?? null;
        $trx_id = $var->data->metadata->ref ?? null;


        $ck_transaction = Transaction::where('trx_id', $var->data->metadata->ref)->first()->status ?? null;
        if ($ck_transaction === null || $ck_transaction === 0) {
            if ($status === 'success') {

                Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2]);
                $meterNo = ClearcreditToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = ClearcreditToken::where('trx_id', $var->data->metadata->ref)->first();
                $traff_id = ClearcreditToken::where('trx_id', $var->data->metadata->ref)->first();

                // UPDATED: Get tariff_index from Tariff model using helper method
                try {
                    $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                } catch (\Exception $e) {
                    ClearcreditToken::where('trx_id', $var->data->metadata->ref)->update(['status' => 3]);
                    Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 3]);
                    return redirect('admin/clear-credit-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
                }

                Logger::info("Paystack clear credit - Tariff index: $tariff_index");
                Logger::info("Paystack clear credit - SGC: " . $meter->NewSGC);

                $databody = [
                    'meterType' => $meter->KRN2, // UPDATED: Use KRN2 for clear credit
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC, // UPDATED: Use NewSGC
                    'ti' => $tariff_index, // UPDATED: Use tariff_index instead of tariff_id
                    'sbc' => 1,
                    'amount' => 10, // UPDATED: Amount not needed for clear credit tokens
                ];

                Logger::info('Clear credit token data body', ['request body' => $databody]);

                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/msetokenGen', $databody);
                $error = $no_kct_response->json() ?? null;


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;


                    if ($status == "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        ClearcreditToken::where('trx_id', $var->data->metadata->ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $var->data->metadata->ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "clear_credit";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");


                    } else {

                        Transaction::where('trx_id', $trx_id)->update([
                            'service' => "CLEAR CREDIT TOKEN PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);


                        return redirect('admin/clear-credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                    }


                }


                return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


            } else {
                $ref = Transaction::where('trx_id', $var->data->metadata->ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }

    }


    // ==================== REMITA HOSTED PAYMENT ====================

    /**
     * Interstitial page that hands the user off to Remita's hosted payment
     * page (onepage/api/v1/so.spa) with the RRR generated at init time.
     */
    public function remita_pay(Request $request)
    {
        try {
            $trx_id = $request->trx_id;
            $trx = Transaction::where('trx_id', $trx_id)
                ->where('pay_type', 'remita')
                ->first();

            if (! $trx || ! $trx->payment_ref) {
                return redirect('/admin/credit-token')->with('error', 'Remita transaction not found');
            }

            if ($trx->status === 2) {
                return redirect("admin/recepit?trx_id=$trx_id&type=credit_token");
            }

            $remitaService = new RemitaPaymentService();

            $data['action'] = $remitaService->hostedPaymentPageUrl();
            $data['payload'] = $remitaService->hostedPaymentPayload($trx->payment_ref);
            $data['response_url'] = route('remita.result');
            $data['trx_id'] = $trx_id;
            $data['rrr'] = $trx->payment_ref;
            $data['amount'] = $trx->amount;

            return view('admin.token.remita-pay', $data);
        } catch (Exception $e) {
            Logger::error('remita_pay error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return redirect('/admin/credit-token')->with('error', 'Unable to initialize Remita payment: ' . $e->getMessage());
        }
    }

    /**
     * Remita hosted-payment return (response_url). Display-only: resolves the
     * transaction by RRR and routes the user to the appropriate local page.
     * Never treated as proof of payment — confirmation happens server-side
     * through verifyTransaction(RRR).
     */
    public function remita_payment_result(Request $request)
    {
        try {
            Logger::info('remita_payment_result called', ['request' => $request->all()]);

            $rrr = $request->input('rrr') ?? $request->input('RRR');

            if (! $rrr) {
                return redirect('/admin/credit-token')->with('error', 'No RRR supplied in Remita response');
            }

            $trx = Transaction::where('payment_ref', $rrr)->first();

            if (! $trx) {
                return redirect('/admin/credit-token')->with('error', 'Transaction not found for RRR ' . $rrr);
            }

            if ($trx->status === 2) {
                return redirect("admin/recepit?trx_id={$trx->trx_id}&type=credit_token");
            }

            return redirect('/admin/credit-token')->with(
                'message',
                'Your Remita payment is being confirmed. This page will reflect the result once verification completes.'
            );
        } catch (Exception $e) {
            Logger::error('remita_payment_result error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return redirect('/admin/credit-token')->with('error', 'An Error Occurred: ' . $e->getMessage());
        }
    }


    // ==================== REMITA VERIFY HANDLERS ====================

    public function remita_verify_web(request $request)
    {
        try {
            Logger::info('remita_verify_web called', ['request' => $request->all()]);

            $trx_id = $request->trx_id;
            $trx = Transaction::where('trx_id', $trx_id)->first();

            if (!$trx) {
                return redirect('/admin/credit-token')->with('error', 'Transaction not found');
            }

            if ($trx->status === 2) {
                return redirect("admin/recepit?trx_id=$trx_id&type=credit_token");
            }

            $rrr = $trx->payment_ref;
            $remitaService = new RemitaPaymentService();
            $verify = $remitaService->verifyTransaction($rrr);

            if (!$verify['status'] || !$verify['is_successful']) {
                return redirect('/admin/credit-token')->with('error', $verify['message'] ?? 'Payment verification failed');
            }

            $cdt = CreditToken::where('trx_id', $trx_id)->first();
            if (!$cdt) {
                return redirect('/admin/credit-token')->with('error', 'Credit token record not found');
            }

            $meter = Meter::where('meterNo', $cdt->meterNo)->first();
            if (!$meter) {
                return redirect('/admin/credit-token')->with('error', 'Meter not found');
            }

            $tariff_index = $cdt->tariff_id;

            $databody = [
                'meterType' => $meter->KRN1,
                'meterNo' => $meter->meterNo,
                'sgc' => (int)$meter->NewSGC,
                'ti' => $tariff_index,
                'amount' => (float)$cdt->unitkwh,
            ];

            Logger::info('Remita credit token data body', ['request body' => $databody]);

            $response = Http::withOptions([
                'verify' => false,
                'timeout' => 10,
            ])->post('http://169.239.189.91:19071/tokenGen', $databody);

            if ($response->successful()) {
                $respData = json_decode($response->json(), true);

                if (($respData['code'] ?? null) === "SUCCESS") {
                    $token = $respData['tokens'][0];
                    CreditToken::where('trx_id', $trx_id)->update(['token' => $token, 'status' => 2]);
                    Transaction::where('trx_id', $trx_id)->update(['status' => 2]);

                    $user = User::where('id', $cdt->user_id)->first();
                    if ($user) {
                        send_email_token($user->email, $token, $cdt->amount);
                    }

                    return redirect("admin/recepit?trx_id=$trx_id&type=credit_token");
                }
            }

            Transaction::where('trx_id', $trx_id)->update(['status' => 3, 'note' => json_encode($response->json() ?? $response->body()) . "|" . json_encode($databody)]);
            User::where('id', $cdt->user_id)->increment('main_wallet', $trx->amount);
            return redirect('/admin/credit-token')->with('error', 'Token generation failed');

        } catch (Exception $e) {
            Logger::error('Remita verify web error', ['exception' => $e]);
            return redirect('/admin/credit-token')->with('error', $e->getMessage());
        }
    }


    public function remita_verify_web_tamper(request $request)
    {
        try {
            Logger::info('remita_verify_web_tamper called', ['request' => $request->all()]);

            $trx_id = $request->trx_id;
            $trx = Transaction::where('trx_id', $trx_id)->first();

            if (!$trx) {
                return redirect('/admin/tamper-token')->with('error', 'Transaction not found');
            }

            if ($trx->status === 2) {
                return redirect("admin/recepit?trx_id=$trx_id&type=tamper");
            }

            $rrr = $trx->payment_ref;
            $remitaService = new RemitaPaymentService();
            $verify = $remitaService->verifyTransaction($rrr);

            if (!$verify['status'] || !$verify['is_successful']) {
                return redirect('/admin/tamper-token')->with('error', $verify['message'] ?? 'Payment verification failed');
            }

            $tamperTrx = TamperToken::where('trx_id', $trx_id)->first();
            if (!$tamperTrx) {
                return redirect('/admin/tamper-token')->with('error', 'Tamper token record not found');
            }

            $meter = Meter::where('meterNo', $tamperTrx->meterNo)->first();
            if (!$meter) {
                return redirect('/admin/tamper-token')->with('error', 'Meter not found');
            }

            $tariff_index = $tamperTrx->tariff_id;

            $databody = [
                'meterType' => $meter->KRN2,
                'meterNo' => $meter->meterNo,
                'sgc' => (int)$meter->NewSGC,
                'ti' => $tariff_index,
                'sbc' => 5,
                'amount' => 10,
            ];

            Logger::info('Remita tamper token data body', ['request body' => $databody]);

            $response = Http::withOptions([
                'verify' => false,
                'timeout' => 10,
            ])->post('http://169.239.189.91:19071/msetokenGen', $databody);

            if ($response->successful()) {
                $respData = json_decode($response->json(), true);

                if (($respData['code'] ?? null) === "SUCCESS") {
                    $token = $respData['tokens'][0];
                    TamperToken::where('trx_id', $trx_id)->update(['token' => $token, 'status' => 2]);
                    Transaction::where('trx_id', $trx_id)->update(['status' => 2]);

                    $user = User::where('id', $tamperTrx->user_id)->first();
                    if ($user) {
                        send_email_token($user->email, $token, $tamperTrx->amount);
                    }

                    return redirect("admin/recepit?trx_id=$trx_id&type=tamper");
                }
            }

            Transaction::where('trx_id', $trx_id)->update(['status' => 3, 'note' => json_encode($response->json() ?? $response->body()) . "|" . json_encode($databody)]);
            User::where('id', $tamperTrx->user_id)->increment('main_wallet', $trx->amount);
            return redirect('/admin/tamper-token')->with('error', 'Token generation failed');

        } catch (Exception $e) {
            Logger::error('Remita verify tamper error', ['exception' => $e]);
            return redirect('/admin/tamper-token')->with('error', $e->getMessage());
        }
    }


    public function remita_verify_kct(request $request)
    {
        try {
            Logger::info('remita_verify_kct called', ['request' => $request->all()]);

            $trx_id = $request->trx_id;
            $trx = Transaction::where('trx_id', $trx_id)->first();

            if (!$trx) {
                return redirect('admin/kct-token')->with('error', 'Transaction not found');
            }

            if ($trx->status === 2) {
                return redirect("admin/recepit?trx_id=$trx_id&type=kct_token");
            }

            $rrr = $trx->payment_ref;
            $remitaService = new RemitaPaymentService();
            $verify = $remitaService->verifyTransaction($rrr);

            if (!$verify['status'] || !$verify['is_successful']) {
                return redirect('admin/kct-token')->with('error', $verify['message'] ?? 'Payment verification failed');
            }

            $kctTrx = KctToken::where('trx_id', $trx_id)->first();
            if (!$kctTrx) {
                return redirect('admin/kct-token')->with('error', 'KCT token record not found');
            }

            $meter = Meter::where('meterNo', $kctTrx->meterNo)->first();
            if (!$meter) {
                return redirect('admin/kct-token')->with('error', 'Meter not found');
            }

            $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);
            $isGenTariff = $isDualTariff && ($kctTrx->tariff_id === $meter->NewTariffDualID || $kctTrx->tariff_id == $meter->OldTariffDualID);

            try {
                if ($isGenTariff) {
                    $ti = $this->getTariffIndexWithValidation($meter->OldTariffDualID);
                    $toti = $this->getTariffIndexWithValidation($meter->NewTariffDualID);
                    $sgc = (int)$meter->OldSGCDual;
                    $tosgc = (int)$meter->NewSGCDual;
                } else {
                    $ti = $this->getTariffIndexWithValidation($meter->OldTariffID);
                    $toti = $this->getTariffIndexWithValidation($meter->NewTariffID);
                    $sgc = (int)$meter->OldSGC;
                    $tosgc = (int)$meter->NewSGC;
                }
            } catch (\Exception $e) {
                KctToken::where('trx_id', $trx_id)->update(['status' => 3]);
                Transaction::where('trx_id', $trx_id)->update(['status' => 3]);
                return redirect('admin/kct-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
            }

            $kctdatabody = [
                'meterType' => $meter->KRN1,
                'tometerType' => $meter->KRN2,
                'meterNo' => $kctTrx->meterNo,
                'sgc' => $sgc,
                'tosgc' => $tosgc,
                'ti' => $ti,
                'toti' => $toti,
                'allow' => false,
                'allowkrn' => true,
            ];

            Logger::info('Remita KCT token data body', ['request body' => $kctdatabody]);

            $response = Http::withOptions([
                'verify' => false,
                'timeout' => 10,
            ])->post('http://169.239.189.91:19071/kcttokenGen', $kctdatabody);

            if ($response->successful()) {
                $respData = json_decode($response->json(), true);

                if (($respData['code'] ?? null) === "SUCCESS") {
                    KctToken::where('trx_id', $trx_id)->update([
                        'kct_token1' => $respData['tokens'][0],
                        'kct_token2' => $respData['tokens'][1],
                        'status' => 2,
                    ]);
                    Transaction::where('trx_id', $trx_id)->update(['status' => 2]);

                    return redirect("admin/recepit?trx_id=$trx_id&type=kct_token");
                }
            }

            Transaction::where('trx_id', $trx_id)->update(['status' => 3, 'note' => json_encode($response->json() ?? $response->body()) . "|" . json_encode($kctdatabody)]);
            return redirect('admin/kct-token')->with('error', 'KCT token generation failed');

        } catch (Exception $e) {
            Logger::error('Remita verify KCT error', ['exception' => $e]);
            return redirect('admin/kct-token')->with('error', $e->getMessage());
        }
    }


    public function remita_clear_credit(request $request)
    {
        try {
            Logger::info('remita_clear_credit called', ['request' => $request->all()]);

            $trx_id = $request->trx_id;
            $trx = Transaction::where('trx_id', $trx_id)->first();

            if (!$trx) {
                return redirect('admin/clear-credit-token')->with('error', 'Transaction not found');
            }

            if ($trx->status === 2) {
                return redirect("admin/recepit?trx_id=$trx_id&type=clear_credit");
            }

            $rrr = $trx->payment_ref;
            $remitaService = new RemitaPaymentService();
            $verify = $remitaService->verifyTransaction($rrr);

            if (!$verify['status'] || !$verify['is_successful']) {
                return redirect('admin/clear-credit-token')->with('error', $verify['message'] ?? 'Payment verification failed');
            }

            $ccTrx = ClearcreditToken::where('trx_id', $trx_id)->first();
            if (!$ccTrx) {
                return redirect('admin/clear-credit-token')->with('error', 'Clear credit token record not found');
            }

            $meter = Meter::where('meterNo', $ccTrx->meterNo)->first();
            if (!$meter) {
                return redirect('admin/clear-credit-token')->with('error', 'Meter not found');
            }

            try {
                $tariff_index = $this->getTariffIndexWithValidation($ccTrx->tariff_id);
            } catch (\Exception $e) {
                ClearcreditToken::where('trx_id', $trx_id)->update(['status' => 3]);
                Transaction::where('trx_id', $trx_id)->update(['status' => 3]);
                return redirect('admin/clear-credit-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
            }

            $databody = [
                'meterType' => $meter->KRN2,
                'meterNo' => $meter->meterNo,
                'sgc' => (int)$meter->NewSGC,
                'ti' => $tariff_index,
                'sbc' => 1,
                'amount' => 10,
            ];

            Logger::info('Remita clear credit token data body', ['request body' => $databody]);

            $response = Http::withOptions([
                'verify' => false,
                'timeout' => 10,
            ])->post('http://169.239.189.91:19071/msetokenGen', $databody);

            if ($response->successful()) {
                $respData = json_decode($response->json(), true);

                if (($respData['code'] ?? null) === "SUCCESS") {
                    $token = $respData['tokens'][0];
                    ClearcreditToken::where('trx_id', $trx_id)->update(['token' => $token, 'status' => 2]);
                    Transaction::where('trx_id', $trx_id)->update(['status' => 2]);

                    $user = User::where('id', $ccTrx->user_id)->first();
                    if ($user) {
                        send_email_token($user->email, $token, $ccTrx->amount);
                    }

                    return redirect("admin/recepit?trx_id=$trx_id&type=clear_credit");
                }
            }

            Transaction::where('trx_id', $trx_id)->update(['status' => 3, 'note' => json_encode($response->json() ?? $response->body()) . "|" . json_encode($databody)]);
            User::where('id', $ccTrx->user_id)->increment('main_wallet', $trx->amount);
            return redirect('admin/clear-credit-token')->with('error', 'Token generation failed');

        } catch (Exception $e) {
            Logger::error('Remita clear credit error', ['exception' => $e]);
            return redirect('admin/clear-credit-token')->with('error', $e->getMessage());
        }
    }


    public function flutter_verify_web(request $request)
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


        if ($status == null) {
            return redirect("admin/credit-token")->with('error', "something went wrong");
        }

        $ck_transaction = Transaction::where('trx_id', $var->data->tx_ref)->first()->status ?? null;

        if ($ck_transaction == null) {

            if ($status == 'success') {

                $cdtUser = CreditToken::where('trx_id', $ref)->first();
                if ($cdtUser) {
                    handle_pay_arrears($ref, $cdtUser->user_id, 'utilities');
                }

                Transaction::where('trx_id', $ref)->update(['status' => 2]);
                $meterNo = CreditToken::where('trx_id', $ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = CreditToken::where('trx_id', $ref)->first();
                $traff_id = CreditToken::where('trx_id', $ref)->first();


                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->OldSGC,
                    'ti' => $trx->tariff_id,
                    'amount' => (int)$trx->costOfUnit,
                ];


                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/tokenGen', $databody);
                $error = $no_kct_response->json() ?? null;


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;


                    if ($status == "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        CreditToken::where('trx_id', $ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "credit_token";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");


                    } else {

                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);


                        return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                    }


                }


                return redirect('admin/credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


            } else {
                $ref = Transaction::where('trx_id', $ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }

        if ($ck_transaction == 0) {

            if ($status == 'success') {

                $cdtUser = CreditToken::where('trx_id', $var->data->metadata->ref)->first();
                if ($cdtUser) {
                    handle_pay_arrears($var->data->metadata->ref, $cdtUser->user_id, 'utilities');
                }

                Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2]);
                $meterNo = CreditToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = CreditToken::where('trx_id', $var->data->metadata->ref)->first();
                $traff_id = CreditToken::where('trx_id', $var->data->metadata->ref)->first();


                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->OldSGC,
                    'ti' => $trx->tariff_id,
                    'amount' => $trx->costOfUnit,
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
                        CreditToken::where('trx_id', $var->data->metadata->ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $var->data->metadata->ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "credit_token";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");

                    } else {

                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);
                        return redirect('admin/credit-token')->with('error', json_encode($no_kct_data) . " | " . json_encode($databody));

                    }


                }


            } else {
                $ref = Transaction::where('trx_id', $ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }


    }

    public function flutter_verify_web_tamper(request $request)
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

        if ($status == null) {
            return redirect("admin/credit-token")->with('error', "something went wrong");
        }


        $ck_transaction = Transaction::where('trx_id', $var->data->tx_ref)->first()->status ?? null;


        if ($ck_transaction == null) {

            if ($status == 'success') {

                Transaction::where('trx_id', $ref)->update(['status' => 2]);
                $meterNo = TamperToken::where('trx_id', $ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = TamperToken::where('trx_id', $ref)->first();
                $traff_id = TamperToken::where('trx_id', $ref)->first();
                $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                $trx_id = $trx->trx_id;


                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC,
                    'ti' => $tariff_index,
                    'amount' => 10,
                    "sbc" => 5,
                ];


                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/msetokenGen', $databody);
                $error = $no_kct_response->json() ?? null;


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;


                    if ($status == "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        TamperToken::where('trx_id', $ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "tamper";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");


                    } else {

                        Transaction::where('trx_id', $trx->trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);


                        return redirect('admin/tamper-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                    }


                }


                return redirect('admin/tamper-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


            } else {
                $ref = Transaction::where('trx_id', $ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }

        if ($ck_transaction == 0) {

            if ($status == 'success') {


                Transaction::where('trx_id', $var->data->metadata->ref)->update(['status' => 2]);
                $meterNo = TamperToken::where('trx_id', $var->data->metadata->ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = TamperToken::where('trx_id', $var->data->metadata->ref)->first();
                $traff_id = TamperToken::where('trx_id', $var->data->metadata->ref)->first();
                $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                $trx_id = $trx->trx_id;


                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC,
                    'ti' => $tariff_index,
                    'sbc' => 5,
                    'amount' => 10,
                ];
                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/msetokenGen', $databody);


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;

                    if ($status == "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        TamperToken::where('trx_id', $var->data->metadata->ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $var->data->metadata->ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "tamper";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");

                    } else {

                        Transaction::where('trx_id', $trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);
                        return redirect('admin/credit-token')->with('error', json_encode($no_kct_data) . " | " . json_encode($databody));

                    }


                }


            } else {
                $ref = Transaction::where('trx_id', $ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }


    }

    public function flutter_verify_clear_credit(request $request)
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

        if ($status == null) {
            return redirect("admin/credit-token")->with('error', "something went wrong");
        }


        $ck_transaction = Transaction::where('trx_id', $var->data->tx_ref)->first()->status ?? null;


        if ($ck_transaction == null || $ck_transaction == 0) {

            if ($status == 'success') {

                Transaction::where('trx_id', $ref)->update(['status' => 2]);
                $meterNo = ClearcreditToken::where('trx_id', $ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = ClearcreditToken::where('trx_id', $ref)->first();
                $traff_id = ClearcreditToken::where('trx_id', $ref)->first();
                $trx_id = $trx->trx_id;

                // UPDATED: Get tariff_index from Tariff model using helper method
                try {
                    $tariff_index = $this->getTariffIndexWithValidation($trx->tariff_id);
                } catch (\Exception $e) {
                    ClearcreditToken::where('trx_id', $ref)->update(['status' => 3]);
                    Transaction::where('trx_id', $ref)->update(['status' => 3]);
                    return redirect('admin/clear-credit-token')->with('error', 'Tariff Index Error: ' . $e->getMessage());
                }
                Logger::info("Flutterwave clear credit - Tariff index: $tariff_index");
                Logger::info("Flutterwave clear credit - SGC: " . $meter->NewSGC);

                $databody = [
                    'meterType' => $meter->KRN2,
                    'meterNo' => $meter->meterNo,
                    'sgc' => (int)$meter->NewSGC, // UPDATED: Use NewSGC
                    'ti' => $tariff_index, // UPDATED: Use tariff_index instead of tariff_id
                    'sbc' => 1,
                    'amount' => 10, // UPDATED: Amount not needed for clear credit tokens
                ];


                $no_kct_response = Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                ])->post('http://169.239.189.91:19071/msetokenGen', $databody);
                $error = $no_kct_response->json() ?? null;


                if ($no_kct_response->successful()) {
                    $no_kct = $no_kct_response->json();
                    $no_kct_data = json_decode($no_kct, true);
                    $status = $no_kct_data['code'] ?? null;


                    if ($status == "SUCCESS") {

                        $no_kct_token = $no_kct_data['tokens'][0];
                        ClearcreditToken::where('trx_id', $ref)->update([

                            'token' => $no_kct_token,
                            'status' => 2

                        ]);

                        $trx_id = $ref;
                        $user = User::where('id', $trx->user_id)->first();
                        $email = $user->email;
                        $token = $no_kct_token;
                        $amount = $trx->amount;


                        send_email_token($email, $token, $amount);


                        Transaction::where('trx_id', $trx_id)->update([
                            'status' => 2,
                        ]);

                        $type = "clear_credit";
                        return redirect("admin/recepit?trx_id=$trx_id&type=$type");


                    } else {

                        Transaction::where('trx_id', $trx_id)->update([
                            'service' => "METER PURCHASE",
                            'service_type' => "meter",
                            'status' => 3,
                            'tariff_id' => $request->tariff_id,
                            'note' => json_encode($no_kct_data) . "|" . json_encode($databody)


                        ]);

                        User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);


                        return redirect('admin/clear-credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));

                    }


                }


                return redirect('admin/clear-credit-token')->with('error', $error['errors'][0]['title'] ?? $no_kct_response->json() . " | " . json_encode($databody));


            } else {
                $ref = Transaction::where('trx_id', $ref)->first()->trx_id;
                $url = url('') . "/payment?ref=$ref&status=failure";
                return redirect($url);
            }

        }


    }

    public function flutter_verify_kct(request $request)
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

        if ($status == null) {
            return redirect("admin/credit-token")->with('error', "something went wrong");
        }

        $ck_transaction = Transaction::where('trx_id', $var->data->tx_ref)->first()->status ?? null;


        if ($ck_transaction == null || $ck_transaction == 0) {

            if ($status == 'success') {

                Transaction::where('trx_id', $ref)->update(['status' => 2]);
                $meterNo = KctToken::where('trx_id', $ref)->first()->meterNo;
                $meter = Meter::where('meterNo', $meterNo)->first();
                $trx = KctToken::where('trx_id', $ref)->first();
                $traff_id = KctToken::where('trx_id', $ref)->first();

                if ($meter != null && $meter->NeedKCT == "on") {
                    // Determine tariff indices based on meter's dual tariff capability
                    $isDualTariff = ($meter->isDualTariff === 'on' || $meter->isDualTariff === true || $meter->isDualTariff === 1);

                    // Check if tariff_id matches dual tariff IDs
                    $isGenTariff = $isDualTariff && ($trx->tariff_id == $meter->NewTariffDualID || $trx->tariff_id == $meter->OldTariffDualID);

                    try {
                        if ($isGenTariff) {
                            // Use Generator (Dual) tariff indices
                            $ti = $this->getTariffIndexWithValidation($meter->OldTariffDualID);
                            $toti = $this->getTariffIndexWithValidation($meter->NewTariffDualID);
                            $sgc = (int)$meter->OldSGCDual;
                            $tosgc = (int)$meter->NewSGCDual;
                        } else {
                            // Use NEPA tariff indices (default)
                            $ti = $this->getTariffIndexWithValidation($meter->OldTariffID);
                            $toti = $this->getTariffIndexWithValidation($meter->NewTariffID);
                            $sgc = (int)$meter->OldSGC;
                            $tosgc = (int)$meter->NewSGC;
                        }
                    } catch (\Exception $e) {
                        KctToken::where('trx_id', $ref)->update(['status' => 3]);
                        Transaction::where('trx_id', $ref)->update(['status' => 3]);
                        return redirect()->back()->with('error', 'Tariff Index Error: ' . $e->getMessage());
                    }

                    $kctdatabody = [
                        'meterType' => $meter->KRN1,
                        'tometerType' => $meter->KRN2,
                        'meterNo' => $meterNo,
                        'sgc' => $sgc,
                        'tosgc' => $tosgc,
                        'ti' => $ti,
                        'toti' => $toti,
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

                            KctToken::where('trx_id', $ref)->update([
                                'kct_token1' => $kct_data['tokens'][0],
                                'kct_token2' => $kct_data['tokens'][1],
                                'status' => 2
                            ]);


                            Transaction::where('trx_id', $ref)->update([
                                'status' => 2,
                            ]);

                            $token = "kct_token";
                            return redirect("admin/recepit?trx_id=$ref&type=$token");


                        } else {

                            Transaction::where('trx_id', $ref)->update([
                                'service' => "KCT TOKEN PURCHASE",
                                'service_type' => "kct_token",
                                'status' => 3,
                                'tariff_id' => $request->tariff_id,
                                'note' => json_encode($kct_data) . "|" . json_encode($kctdatabody)
                            ]);

                            User::where('id', $trx->user_id)->increment('main_wallet', $trx->amount);

                            return redirect('admin/kct-token')->with('error', 'KCT Token generation failed: ' . ($kct_data['message'] ?? 'Unknown error'));

                        }

                    } else {
                        return redirect('admin/kct-token')->with('error', 'Failed to connect to KCT token generation service');
                    }

                }
            }
        }
    }

    public function payment(Request $request)
    {
        Logger::info('payment', [
            'request' => $request->all(),
        ]);

    // Handle payment callback from payment gateways
        $ref = $request->ref;
        $status = $request->status;

        if (!$ref) {
            return redirect('admin/credit-token')->with('error', 'Payment reference is missing');
        }

        // Find the transaction
        $trx = Transaction::where('trx_id', $ref)->first();

        if (!$trx) {
            return redirect('admin/credit-token')->with('error', 'Transaction not found');
        }

        // Handle declined/failed payments
        if ($status == 'failure' || $status == 'declined') {
            // Update transaction status to declined/failed
            $trx->update(['status' => 3]); // 3 = failed

            return redirect('admin/credit-token')->with('error', 'Payment was declined or failed. Reference: ' . $ref);
        }

        // Handle successful payments
        if ($status == 'success' && $trx->status == 4) {
            // Transaction is already marked as successful (status=4) by payment verification
            // Get the credit token if it exists
            $creditToken = CreditToken::where('trx_id', $ref)->first();

            if ($creditToken && $creditToken->token) {
                // Token already generated, redirect to receipt
                return redirect()->to(url('') . "/admin/recepit?trx_id=$ref&type=credit_token");
            }

            // If token doesn't exist yet, redirect to dashboard with success message
            return redirect('admin/credit-token')->with('message', 'Payment successful! Token is being processed. Reference: ' . $ref);
        }

        // Handle other statuses - redirect to dashboard
        return redirect('admin/credit-token')->with('message', 'Payment processing. Reference: ' . $ref);
    }


    public function recepit(request $request)
    {


    // dd($request->all());
        try {
            Logger::info('recepit', [
                'request' => $request->all(),
            ]);

            if ($request->trx_id == null) {
                return back()->with('error', "Ref can not be empty");
            }


            if ($request->type == "credit_token") {

                $trx_comp = CreditToken::where('trx_id', $request->trx_id)->first() ?? null;
                $trx = Transaction::where('trx_id', $request->trx_id)->first();
                $user_comp = User::where('id', $trx_comp?->user_id)->first() ?? null;
                $met = MeterToken::where('trx_id', $request->trx_id)->first() ?? null;
                $kct_tokens = $met ? explode(',', $met->kct_tokens) : null;


                if ($trx_comp != null) {
                    $data['full_name'] = $user_comp->first_name . " " . $user_comp->last_name;
                    $data['address'] = $user_comp->address . "," . $user_comp->city . "," . $user_comp->state;
                    $data['phone'] = $user_comp->phone;
                    $data['trx_id'] = $trx_comp->trx_id;
                    $data['token'] = $trx_comp->token;
                    $data['ref'] = $trx_comp->trx_id;
                    $data['amount'] = round($trx->amount ?? $trx_comp->amount_charged, 2);
                    $data['cost_of_unit'] = round($trx_comp->amount, 2);
                    $data['vat_amount'] = round($trx_comp->vatAmount, 2);
                    $data['vend_amount_kw_per_naira'] = round($trx_comp->costOfUnit, 2);
                    $data['tariff_amount'] = round($trx_comp->tariff_amount, 2);
                    $data['unit'] = round($trx_comp->unitkwh, 2);
                    $data['title'] = "Credit Token";
                    $data['date'] = $trx_comp->created_at;
                    $data['meter_no'] = $trx_comp->meterNo;
                    $data['kct_token1'] = $kct_tokens[0] ?? null;
                    $data['kct_token2'] = $kct_tokens[1] ?? null;

                    $debt_breakdown = json_decode($trx->action_payload, true)['debt_breakdown'] ?? null;
                    if ($debt_breakdown) {
                        $data['debt_owed'] = round($debt_breakdown['debt_owed'], 2);
                        $data['service_charge_owed'] = round($debt_breakdown['service_charge_owed'], 2);
                    }

                    $breakdown = $trx->breakdown ?? null;
                    if ($breakdown) {
                        $data['debt_charged'] = round($breakdown['arrearsOwed'] ?? 0, 2);
                        $data['utility_charged'] = round($breakdown['utilityOwed'] ?? 0, 2);
                        $data['transaction_fee'] = round($breakdown['serviceFee'] ?? 0, 2);
                    }

                    return view('admin/recepit.recepit', $data);
                }
            }

            if ($request->type == "tamper") {

                $trx_comp = TamperToken::where('trx_id', $request->trx_id)->first() ?? null;
                $user_comp = User::where('id', $trx_comp->user_id)->first() ?? null;


                if ($trx_comp != null) {

                    $data['full_name'] = $user_comp->first_name . " " . $user_comp->last_name;
                    $data['address'] = $user_comp->address . "," . $user_comp->city . "," . $user_comp->state;
                    $data['phone'] = $user_comp->phone;
                    $data['ref'] = $trx_comp->trx_id;
                    $data['token'] = $trx_comp->token;
                    $data['amount'] = round($trx_comp->amount, 2);
                    $data['vat_amount'] = round($trx_comp->vatAmount, 2);
                    $data['vend_amount_kw_per_naira'] = round($trx_comp->costOfUnit, 2);
                    $data['tariff_amount'] = round($trx_comp->tariff_amount, 2);
                    $data['unit'] = round($trx_comp->unitkwh, 2);
                    $data['title'] = "Clear Tamper Token";
                    $data['date'] = date('d-m-y h:i:s');
                    $data['meter_no'] = $trx_comp->meterNo;

                    return view('admin/recepit.recepit', $data);


                }


            }


            if ($request->type == "clear_credit") {

                $trx_comp = ClearcreditToken::where('trx_id', $request->trx_id)->first() ?? null;
                $user_comp = User::where('id', $trx_comp->user_id)->first() ?? null;


                if ($trx_comp != null) {

                    $data['full_name'] = $user_comp->first_name . " " . $user_comp->last_name;
                    $data['address'] = $user_comp->address . "," . $user_comp->city . "," . $user_comp->state;
                    $data['phone'] = $user_comp->phone;
                    $data['ref'] = $trx_comp->trx_id;
                    $data['token'] = $trx_comp->token;
                    // UPDATED: Don't pass VAT, tariff amount, or unit for clear credit receipts
                    // $data['amount'] = $trx_comp->amount;
                    // $data['vat_amount'] = $trx_comp->vatAmount;
                    // $data['tariff_amount'] = $trx_comp->tariff_amount;
                    // $data['vend_amount_kw_per_naira'] = $trx_comp->costOfUnit;
                    $data['title'] = "Clear Credit Token";
                    $data['date'] = date('d-m-y h:i:s');
                    $data['meter_no'] = $trx_comp->meterNo;


                    return view('admin/recepit.recepit', $data);


                }


            }


            if ($request->type == "compensation") {

                $trx_comp = CompensationToken::where('trx_id', $request->trx_id)->first() ?? null;
                $user_comp = User::where('id', $trx_comp->user_id)->first() ?? null;


                if ($trx_comp != null) {

                    $data['full_name'] = $user_comp->first_name . " " . $user_comp->last_name;
                    $data['address'] = $user_comp->address . "," . $user_comp->city . "," . $user_comp->state;
                    $data['phone'] = $user_comp->phone;
                    $data['ref'] = $trx_comp->trx_id;
                    $data['token'] = $trx_comp->token;
                    $data['amount'] = 0;
                    $data['vat_amount'] = round($trx_comp->vatAmount, 2);
                    $data['tariff_amount'] = round($trx_comp->tariff_amount, 2);
                    $data['vend_amount_kw_per_naira'] = round($trx_comp->costOfUnit, 2);
                    $data['title'] = "Compensation Token";
                    $data['date'] = date('d-m-y h:i:s');
                    $data['meter_no'] = $trx_comp->meterNo;


                    return view('admin/recepit.recepit', $data);


                }


            }

            if ($request->type == "kct_token") {
                $trx = KctToken::where('trx_id', $request->trx_id)->first() ?? null;
                $user = User::where('id', $trx->user_id)->first() ?? null;

                $data['full_name'] = $user->first_name . " " . $user->last_name;
                $data['address'] = $user->address . "," . $user->city . "," . $user->state;
                $data['phone'] = $user->phone;
                $data['ref'] = $trx->trx_id;
                $data['token1'] = $trx->kct_token1;
                $data['token2'] = $trx->kct_token2;
                $data['amount'] = $trx->amount;
                $data['meter_no'] = $trx->meterNo;
                $data['title'] = "kct_token";
                $data['date'] = date('d-m-y h:i:s');
                return view('admin/recepit.kct-recepit', $data);
            }
        } catch (Exception $e) {
            back()->with('error', $e->getMessage());
        }

    }


    /**
     * Helper method to get and validate tariff_index from Tariff model
     *
     * @param int $tariff_id The tariff ID to look up
     * @return int|null The tariff_index if found and valid, null otherwise
     * @throws \Exception if tariff_index is null or tariff not found
     */
    private function getTariffIndexWithValidation($tariff_id)
    {
        if (!$tariff_id) {
            throw new \Exception('Tariff ID is required');
        }

        $tariff = Tariff::find($tariff_id);

        if (!$tariff) {
            throw new \Exception("Tariff not found for ID: {$tariff_id}. Please contact support.");
        }

        if ($tariff->tariff_index === null || $tariff->tariff_index === '') {
            throw new \Exception("Tariff Index is not set for tariff: {$tariff->title}. Please contact admin to set the tariff index (1-99) in the tariff configuration.");
        }

        return (int) $tariff->tariff_index;
    }

    //Generate 10-letter lowercase reference
    private function generateBypassReference(): string
    {
        return Str::lower(Str::random(10));
    }

    private function postpaidTokenTypes(): array
    {
        return [
            TokenLedger::TYPE_CREDIT_TOKEN => 'Credit Token',
            TokenLedger::TYPE_TAMPER_TOKEN => 'Clear Tamper',
            TokenLedger::TYPE_CLEAR_CREDIT_TOKEN => 'Clear Credit Token',
            TokenLedger::TYPE_KCT_TOKEN => 'KCT Token',
        ];
    }

    public function postpaid_token_index()
    {
        $setting = Setting::where('id', 1)->first();
        $data['clear_tamper_fee'] = $setting->clear_tamper_fee ?? 0;
        $data['kct_fee'] = $setting->kct_fee ?? 0;
        $data['token_types'] = $this->postpaidTokenTypes();

        if (Auth::user()->role == 0) {
            $data['estate'] = Estate::all();
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['preview'] = null;
            $data['token_ledgers'] = TokenLedger::with('user', 'estate')->latest()->paginate(20);

            return view('admin.token.postpaid-token-view', $data);

        } elseif (Auth::user()->role == 3) {
            $estate = Estate::where('id', Auth::user()->estate_id)->first();

            if (!LedgerService::estateSupportsPostpaid($estate)) {
                return back()->with('error', 'This estate only supports prepaid metering. Postpaid vending is not enabled for this estate.');
            }

            if (!LedgerService::estateCanVendPostpaid($estate)) {
                return redirect()->route('postpaid.accumulation-due', $estate->id);
            }

            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = $estate->title;
            $data['preview'] = null;
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['token_ledgers'] = TokenLedger::with('user', 'estate')
                ->where('estate_id', Auth::user()->estate_id)
                ->latest()
                ->paginate(20);

            return view('admin.token.postpaid-token-view', $data);
        }
    }

    public function search_postpaid_token(Request $request)
    {
        $search = $request->search;
        $setting = Setting::where('id', 1)->first();
        $data['clear_tamper_fee'] = $setting->clear_tamper_fee ?? 0;
        $data['kct_fee'] = $setting->kct_fee ?? 0;
        $data['token_types'] = $this->postpaidTokenTypes();

        if (Auth::user()->role == 0) {
            $data['estate'] = Estate::all();
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['preview'] = null;

            $query = TokenLedger::with('user', 'estate');
        } elseif (Auth::user()->role == 3) {
            $data['estate_id'] = Auth::user()->estate_id;
            $data['title'] = Estate::where('id', Auth::user()->estate_id)->first()->title;
            $data['tariff'] = TarrifState::where('estate_id', Auth::user()->estate_id)->get();
            $data['preview'] = null;

            $query = TokenLedger::with('user', 'estate')->where('estate_id', Auth::user()->estate_id);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('trx_id', 'like', '%' . $search . '%')
                    ->orWhere('meterNo', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $data['token_ledgers'] = $query->latest()->paginate(20)->withQueryString();

        return view('admin.token.postpaid-token-view', $data);
    }

    private function resolvePostpaidTokenType(Request $request): string
    {
        $tokenType = $request->input('token_type', TokenLedger::TYPE_CREDIT_TOKEN);

        if (!array_key_exists($tokenType, $this->postpaidTokenTypes())) {
            throw new \Exception('Invalid token type selected');
        }

        return $tokenType;
    }

    private function resolvePostpaidTokenAmount(Request $request, string $tokenType): float
    {
        if ($tokenType === TokenLedger::TYPE_TAMPER_TOKEN) {
            return (float) (Setting::where('id', 1)->value('clear_tamper_fee') ?? 0);
        }

        if ($tokenType === TokenLedger::TYPE_KCT_TOKEN) {
            return (float) (Setting::where('id', 1)->value('kct_fee') ?? 0);
        }

        return (float) $request->amount;
    }

    public function postpaid_validate_meter(Request $request)
    {
        Logger::info('postpaid_validate_meter called', [
            'user_id' => Auth::id(),
            'request' => $request->all(),
        ]);

        try {
            $tokenType = $this->resolvePostpaidTokenType($request);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        $postpaidAmount = $this->resolvePostpaidTokenAmount($request, $tokenType);

        if (in_array($tokenType, [TokenLedger::TYPE_TAMPER_TOKEN, TokenLedger::TYPE_KCT_TOKEN], true) && $postpaidAmount <= 0) {
            return back()->with('error', 'The selected token fee has not been configured');
        }

        $momas_min_vend = config('constants.momas_minimum_vend');

        if (Auth::user()->role == 0) {
            $estate_id = Estate::where('id', $request->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;
            $ck_meter = Meter::where('MeterNo', $request->meterNo)->first() ?? null;
            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->first()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }

            backfill_utility_payments($user->id, $estate_id);

            if (in_array($tokenType, [TokenLedger::TYPE_CREDIT_TOKEN, TokenLedger::TYPE_CLEAR_CREDIT_TOKEN], true) && $postpaidAmount < $momas_min_vend) {
                return back()->with('error', 'Amount can not be less than NGN ' . $momas_min_vend);
            }

            $estate = Estate::where('id', $estate_id)->first();
            if (!LedgerService::estateSupportsPostpaid($estate)) {
                return back()->with('error', 'This estate only supports prepaid metering. Postpaid vending is not enabled for this estate.');
            }
            if (!LedgerService::estateCanVendPostpaid($estate)) {
                return redirect("/admin/postpaid-accumulation-due/{$estate->id}");
            }

            if ($tokenType === TokenLedger::TYPE_KCT_TOKEN && !$meter->NeedKCT) {
                return back()->with('error', 'NeedKCT is not activated for meter');
            }

            $calculatedValues = $meter->calculateTokenValuesByAmount($request->tariff_id, (int) $postpaidAmount, null, false);

            $data['vatAmount'] = $calculatedValues['vatAmount'];
            $data['costOfUnit'] = $calculatedValues['vendingAmount'];
            $data['tariffPerKWatt'] = $calculatedValues['unit'];
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = $estate;
            $data['preview'] = "on";
            $data['amount'] = $postpaidAmount;
            $data['vat'] = $calculatedValues['vat'];
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $request->estate_id;
            $data['tarrif_amount'] = $calculatedValues['tariffAmount'];
            $data['utility_owed'] = $calculatedValues['utilityOwed'];
            $data['arrears_owed'] = $calculatedValues['arrearsOwed'];
            $data['serviceFee'] = $calculatedValues['serviceFee'];
            $data['estateFee'] = $calculatedValues['estateFee'];
            $data['fixedCharge'] = $calculatedValues['fixedCharge'];
            $data['token_type'] = $tokenType;
            $data['token_type_label'] = $this->postpaidTokenTypes()[$tokenType];

            $tariff = Tariff::find($request->tariff_id);
            $data['tarrif_index'] = $tariff ? $tariff->tariff_index : null;
            $data['tariff_id'] = $request->tariff_id;

            if ($data['tarrif_index'] === null) {
                return back()->with('error', 'Tariff Index is not set for the selected tariff. Please contact admin to set it.');
            }

            $data['token_ledgers'] = TokenLedger::with('user', 'estate')->latest()->paginate(20);

            return view('admin.token.postpaid-token-preview', $data);

        } elseif (Auth::user()->role == 3) {
            $estate_id = Estate::where('id', Auth::user()->estate_id)->first()->id;
            $meter = Meter::where('meterNo', $request->meterNo)->first() ?? null;
            $user = User::where('meterNo', $request->meterNo)->first() ?? null;
            $ck_meter = Meter::where('MeterNo', $request->meterNo)->first() ?? null;
            $ck_user_id = Meter::where('MeterNo', $request->meterNo)->first()->user_id ?? null;

            if ($user == null && $ck_meter == null) {
                return back()->with('error', 'Meter has not properly configured to user');
            }

            if ($ck_meter != null && $ck_user_id == null) {
                Meter::where('MeterNo', $request->meterNo)->update(['user_id' => $user->id]);
            }

            if ($meter == null) {
                return back()->with('error', 'Meter not found on our system');
            }
            if ($meter->estate_id != $estate_id) {
                return back()->with('error', 'Meter does not belong to estate selected');
            }

            if (in_array($tokenType, [TokenLedger::TYPE_CREDIT_TOKEN, TokenLedger::TYPE_CLEAR_CREDIT_TOKEN], true) && $postpaidAmount < $momas_min_vend) {
                return back()->with('error', 'Amount can not be less than NGN ' . $momas_min_vend);
            }

            if ($user == null) {
                return back()->with('error', 'Meter has not been attached to any customer');
            }

            backfill_utility_payments($user->id, $estate_id);

            $estate = Estate::where('id', $estate_id)->first();
            if (!LedgerService::estateSupportsPostpaid($estate)) {
                return back()->with('error', 'This estate only supports prepaid metering. Postpaid vending is not enabled for this estate.');
            }
            if (!LedgerService::estateCanVendPostpaid($estate)) {
                return redirect()->route('postpaid.accumulation-due', $estate->id);
            }

            if ($tokenType === TokenLedger::TYPE_KCT_TOKEN && !$meter->NeedKCT) {
                return back()->with('error', 'NeedKCT is not activated for meter');
            }

            $calculatedValues = $meter->calculateTokenValuesByAmount($request->tariff_id, (int) $postpaidAmount, null, false);

            $data['vatAmount'] = $calculatedValues['vatAmount'];
            $data['costOfUnit'] = $calculatedValues['vendingAmount'];
            $data['tariffPerKWatt'] = $calculatedValues['unit'];
            $data['user'] = $user;
            $data['meter'] = $meter;
            $data['estate'] = $estate;
            $data['preview'] = "on";
            $data['amount'] = $postpaidAmount;
            $data['vat'] = $calculatedValues['vat'];
            $data['estate_id'] = $estate_id;
            $data['estate_name'] = $estate_id;
            $data['tarrif_amount'] = $calculatedValues['tariffAmount'];
            $data['utility_owed'] = $calculatedValues['utilityOwed'];
            $data['arrears_owed'] = $calculatedValues['arrearsOwed'];
            $data['serviceFee'] = $calculatedValues['serviceFee'];
            $data['estateFee'] = $calculatedValues['estateFee'];
            $data['fixedCharge'] = $calculatedValues['fixedCharge'];
            $data['token_type'] = $tokenType;
            $data['token_type_label'] = $this->postpaidTokenTypes()[$tokenType];

            $tariff = Tariff::find($request->tariff_id);
            $data['tarrif_index'] = $tariff ? $tariff->tariff_index : null;
            $data['tariff_id'] = $request->tariff_id;

            if ($data['tarrif_index'] === null) {
                return back()->with('error', 'Tariff Index is not set for the selected tariff. Please contact admin to set it.');
            }

            $data['token_ledgers'] = TokenLedger::with('user', 'estate')
                ->where('estate_id', Auth::user()->estate_id)
                ->latest()
                ->paginate(20);

            return view('admin.token.postpaid-token-preview', $data);
        }
    }

    public function postpaid_generate_token(Request $request)
    {
        Logger::info('postpaid_generate_token called', [
            'user_id' => Auth::id(),
            'request' => $request->all(),
        ]);

        try {
            $tokenType = $this->resolvePostpaidTokenType($request);
            $meter = Meter::where('meterNo', $request->meterNo)->firstOrFail();
            $email = $request->email ?? null;
            $amount = $this->resolvePostpaidTokenAmount($request, $tokenType);

            switch ($tokenType) {
                case TokenLedger::TYPE_TAMPER_TOKEN:
                    $result = $meter->getNewPostpaidTamperToken(
                        (int) $request->tariff_id,
                        $amount,
                        $email
                    );
                    $type = 'tamper';
                    break;

                case TokenLedger::TYPE_CLEAR_CREDIT_TOKEN:
                    $result = $meter->getNewPostpaidClearCreditToken(
                        (int) $request->tariff_id,
                        $amount,
                        $email
                    );
                    $type = 'clear_credit';
                    break;

                case TokenLedger::TYPE_KCT_TOKEN:
                    $result = $meter->getNewPostpaidKctToken(
                        $request->meterNo,
                        (int) $request->tariff_id,
                        $amount,
                        $email
                    );
                    $type = 'kct_token';
                    break;

                default:
                    $result = $meter->getNewPostpaidToken(
                        (int) $request->tariff_id,
                        $amount,
                        null,
                        $email
                    );
                    $type = 'credit_token';
                    break;
            }

            $trx_id = $result['trx_id'] ?? null;

            // return redirect('/admin/postpaid-token')->with('message', 'Token generated successfully. Token: ' . $result['token']);
            return redirect("admin/recepit?trx_id=$trx_id&type=$type");

        } catch (\Exception $e) {
            Logger::error('postpaid_generate_token failed', [
                'error' => $e->getMessage(),
            ]);

            if (str_contains($e->getMessage(), 'accumulation period')) {
                $estateId = $meter->estate_id ?? Auth::user()->estate_id;
                return redirect()->route('postpaid.accumulation-due', $estateId);
            }

            return redirect('/admin/postpaid-token')->with('error', $e->getMessage());
        }
    }

    public function accumulation_due($estateId)
    {
        $estate = Estate::findOrFail($estateId);

        $totalDue = LedgerService::computeEstateFee($estate);
        $unpaidCount = TokenLedger::where('estate_id', $estate->id)
            ->whereNull('paid_at')
            ->count();
        $oldestUnpaid = TokenLedger::where('estate_id', $estate->id)
            ->whereNull('paid_at')
            ->oldest('created_at')
            ->first();
        $accumulationPeriod = $estate->fee_accumulation_period ?? 1;
        $paymentHistory = LedgerService::getAccumulationPaymentHistory($estate);

        $data = [
            'estate' => $estate,
            'totalDue' => $totalDue,
            'unpaidCount' => $unpaidCount,
            'oldestUnpaid' => $oldestUnpaid,
            'accumulationPeriod' => $accumulationPeriod,
            'paymentHistory' => $paymentHistory,
            'clearBalance' => (float) $estate->postpaid_clear_balance,
        ];

        return view('admin.token.postpaid-accumulation-due', $data);
    }

    public function clear_accumulation(Request $request)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only a superadmin can manually clear postpaid accumulation fees.');
        }

        $request->validate([
            'estate_id' => 'required|exists:estates,id',
        ]);

        try {
            $estate = Estate::findOrFail($request->estate_id);
            $totalDue = LedgerService::computeEstateFee($estate);
            $unpaidCount = TokenLedger::where('estate_id', $estate->id)
                ->whereNull('paid_at')
                ->count();

            if ($totalDue <= 0 || $unpaidCount === 0) {
                return redirect()->route('postpaid.accumulation-due', $estate->id)
                    ->with('error', 'No outstanding accumulation fees for this estate.');
            }

            $oldValues = [
                'estate_id' => $estate->id,
                'estate_title' => $estate->title,
                'total_due' => $totalDue,
                'unpaid_count' => $unpaidCount,
                'accumulation_period' => $estate->fee_accumulation_period ?? 1,
            ];

            $trxRef = generate_unique_string('MANUAL');
            $paidAt = Carbon::now();
            $clearedCount = 0;

            DB::transaction(function () use ($estate, $totalDue, $trxRef, $paidAt, $oldValues, &$clearedCount) {
                $clearedCount = LedgerService::markEstatePostpaidLedgersAsPaid($estate->id, $trxRef);

                PostpaidAccumulationPayment::create([
                    'estate_id' => $estate->id,
                    'user_id' => Auth::id(),
                    'amount' => $totalDue,
                    'trx_ref' => $trxRef,
                    'status' => 1,
                    'paid_at' => $paidAt,
                ]);

                $aud = new Auditlog();
                $aud->estate_id = $estate->id;
                $aud->user_id = Auth::id();
                $aud->user_type = Auth::user() ? get_class(Auth::user()) : null;
                $aud->user_name = trim(Auth::user()->first_name . ' ' . Auth::user()->last_name);
                $aud->old_values = $oldValues;
                $aud->new_values = [
                    'estate_id' => $estate->id,
                    'estate_title' => $estate->title,
                    'reference' => $trxRef,
                    'amount_cleared' => $totalDue,
                    'ledgers_marked_paid' => $clearedCount,
                    'paid_at' => $paidAt->toIso8601String(),
                    'superadmin_id' => Auth::id(),
                    'superadmin_email' => Auth::user()->email,
                ];
                $aud->action = 'Postpaid Accumulation Manual Clear';
                $aud->action_identifier = 'utility.accumulation_cleared';
                $aud->description = 'Postpaid Accumulation Manual Clear';
                $aud->save();
            });

            Logger::info('Postpaid accumulation manually cleared by superadmin', [
                'estate_id' => $estate->id,
                'superadmin_id' => Auth::id(),
                'amount_cleared' => $totalDue,
                'ledgers_marked_paid' => $clearedCount,
                'reference' => $trxRef,
            ]);

            return redirect()->route('postpaid.accumulation-due', $estate->id)
                ->with('message', 'All unpaid postpaid ledger fees (₦' . number_format($totalDue, 2) . ') have been marked as paid. Reference: ' . $trxRef);
        } catch (\Exception $e) {
            Logger::error('clear_accumulation failed', [
                'estate_id' => $request->estate_id,
                'superadmin_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('postpaid.accumulation-due', $request->estate_id)
                ->with('error', 'Failed to clear accumulation fees: ' . $e->getMessage());
        }
    }

    public function clear_accumulation_partial(Request $request)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only a superadmin can partially clear postpaid accumulation fees.');
        }

        $request->validate([
            'estate_id' => 'required|exists:estates,id',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $estate = Estate::findOrFail($request->estate_id);
        $totalDue = LedgerService::computeEstateFee($estate);

        if ($totalDue <= 0) {
            return redirect()->route('postpaid.accumulation-due', $estate->id)
                ->with('error', 'No outstanding accumulation fees for this estate.');
        }

        $amount = round((float) $request->amount, 2);
        $result = null;

        try {
            DB::transaction(function () use ($estate, $amount, &$result) {
                $lockedEstate = Estate::whereKey($estate->id)->lockForUpdate()->firstOrFail();
                $carryBefore = (float) $lockedEstate->postpaid_clear_balance;
                $totalDueBefore = LedgerService::computeEstateFee($lockedEstate);

                if ($totalDueBefore <= 0) {
                    throw new \RuntimeException('No outstanding accumulation fees for this estate.');
                }

                $trxRef = generate_unique_string('MANUAL');
                $paidAt = Carbon::now();

                $result = LedgerService::clearEstatePostpaidLedgersWithBalance($lockedEstate, $amount);

                PostpaidAccumulationPayment::create([
                    'estate_id' => $lockedEstate->id,
                    'user_id' => Auth::id(),
                    'amount' => $amount,
                    'trx_ref' => $trxRef,
                    'status' => 1,
                    'paid_at' => $paidAt,
                ]);

                $aud = new Auditlog();
                $aud->estate_id = $lockedEstate->id;
                $aud->user_id = Auth::id();
                $aud->user_type = Auth::user() ? get_class(Auth::user()) : null;
                $aud->user_name = trim(Auth::user()->first_name . ' ' . Auth::user()->last_name);
                $aud->old_values = [
                    'estate_id' => $lockedEstate->id,
                    'estate_title' => $lockedEstate->title,
                    'carry_balance' => $carryBefore,
                    'total_due' => $totalDueBefore,
                ];
                $aud->new_values = [
                    'estate_id' => $lockedEstate->id,
                    'estate_title' => $lockedEstate->title,
                    'reference' => $trxRef,
                    'amount_paid' => $amount,
                    'amount_applied' => $result['amount_applied'],
                    'ledgers_marked_paid' => $result['cleared_count'],
                    'carry_balance_before' => $carryBefore,
                    'carry_balance_after' => $result['remaining_balance'],
                    'remaining_due' => $result['remaining_due'],
                    'paid_at' => $paidAt->toIso8601String(),
                    'superadmin_id' => Auth::id(),
                    'superadmin_email' => Auth::user()->email,
                ];
                $aud->action = 'Postpaid Accumulation Partial Clear';
                $aud->action_identifier = 'utility.accumulation_partially_cleared';
                $aud->description = 'Postpaid Accumulation Partial Clear';
                $aud->save();

                $result['trx_ref'] = $trxRef;
                $result['carry_before'] = $carryBefore;
            });

            Logger::info('Postpaid accumulation partially cleared by superadmin', [
                'estate_id' => $estate->id,
                'superadmin_id' => Auth::id(),
                'amount_paid' => $amount,
                'amount_applied' => $result['amount_applied'],
                'ledgers_marked_paid' => $result['cleared_count'],
                'carry_balance' => $result['remaining_balance'],
                'reference' => $result['trx_ref'],
            ]);

            $message = '₦' . number_format($result['amount_applied'], 2) . ' applied to '
                . $result['cleared_count'] . ' ledger(s). Remaining debt: ₦'
                . number_format($result['remaining_due'], 2) . '.';

            if ($result['remaining_balance'] > 0) {
                $message .= ' Carried balance: ₦' . number_format($result['remaining_balance'], 2) . '.';
            }

            $message .= ' Reference: ' . $result['trx_ref'];

            return redirect()->route('postpaid.accumulation-due', $estate->id)
                ->with('message', $message);
        } catch (\Exception $e) {
            Logger::error('clear_accumulation_partial failed', [
                'estate_id' => $request->estate_id,
                'superadmin_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('postpaid.accumulation-due', $request->estate_id)
                ->with('error', 'Failed to partially clear accumulation fees: ' . $e->getMessage());
        }
    }

    public function init_accumulation_payment(Request $request)
    {
        try {
            $estate = Estate::findOrFail($request->estate_id);
            $totalDue = LedgerService::computeEstateFee($estate);

            if ($totalDue <= 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'No outstanding accumulation fees for this estate.',
                ]);
            }

            $trxRef = generate_unique_string('MOMAS');

            $paystackService = new PaystackPaymentService();
            $email = Auth::user()->email;

            $result = $paystackService->makePayment([
                'amount' => (int) ($totalDue * 100),
                'email' => $email,
                'callback_url' => url('') . '/admin/postpaid-accumulation-callback',
                'metadata' => [
                    'ref' => $trxRef,
                    'estate_id' => $estate->id,
                    'purpose' => 'postpaid_accumulation_payment',
                    'custom_fields' => [
                        [
                            'display_name' => 'Payment Reference',
                            'variable_name' => 'payment_ref',
                            'value' => $trxRef,
                        ],
                        [
                            'display_name' => 'Estate ID',
                            'variable_name' => 'estate_id',
                            'value' => (string) $estate->id,
                        ],
                    ],
                ],
            ], true);

            $trxRef = $result['reference'] ?? null;

            $accumulationPayment = PostpaidAccumulationPayment::create([
                'estate_id' => $estate->id,
                'user_id' => Auth::id(),
                'amount' => $totalDue,
                'trx_ref' => $trxRef,
                'status' => 0,
            ]);

            if (!$result['status']) {
                $accumulationPayment->update(['status' => 2]);
                return response()->json([
                    'status' => false,
                    'message' => $result['message'] ?? 'Payment initialization failed',
                ]);
            }

            $accumulationPayment->update([
                'paystack_reference' => $result['reference'],
            ]);

            return response()->json([
                'status' => true,
                'authorization_url' => $result['data']['authorization_url'] ?? null,
                'reference' => $result['reference'],
            ]);
        } catch (\Exception $e) {
            Logger::error('init_accumulation_payment failed', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'status' => false,
                'message' => 'An error occurred: ' . $e->getMessage(),
            ]);
        }
    }

    public function accumulation_callback(Request $request)
    {
        try {
            $trxRef = $request->trx_ref ?? $request->reference;

            if (!$trxRef) {
                return redirect()->route('postpaid.accumulation-due', Auth::user()->estate_id)
                    ->with('error', 'Invalid payment callback.');
            }

            $accumulationPayment = PostpaidAccumulationPayment::where('trx_ref', $trxRef)->first();

            if (!$accumulationPayment) {
                return redirect()->route('postpaid.accumulation-due', Auth::user()->estate_id)
                    ->with('error', 'Payment record not found.');
            }

            if ($accumulationPayment->status == 1) {
                return redirect()->route('postpaid.accumulation-due', $accumulationPayment->estate_id)
                    ->with('message', 'Payment was already processed successfully.');
            }

            $paystackService = new PaystackPaymentService();
            $verification = $paystackService->verifyTransaction($trxRef);

            if (!$verification['status'] || !$verification['is_successful']) {
                $accumulationPayment->update(['status' => 2]);
                return redirect()->route('postpaid.accumulation-due', $accumulationPayment->estate_id)
                    ->with('error', 'Payment verification failed: ' . ($verification['message'] ?? 'Unknown error'));
            }

            $accumulationPayment->update([
                'status' => 1,
                'paid_at' => now(),
            ]);

            LedgerService::markEstatePostpaidLedgersAsPaid($accumulationPayment->estate_id, $trxRef);

            Logger::info('Postpaid accumulation payment completed', [
                'trx_ref' => $trxRef,
                'estate_id' => $accumulationPayment->estate_id,
                'amount' => $accumulationPayment->amount,
            ]);

            return redirect()->route('postpaid.accumulation-due', $accumulationPayment->estate_id)
                ->with('message', 'Payment of ₦' . number_format($accumulationPayment->amount, 2) . ' processed successfully. All unpaid postpaid ledger fees have been cleared.');
        } catch (\Exception $e) {
            Logger::error('accumulation_callback failed', [
                'error' => $e->getMessage(),
            ]);
            return redirect()->route('postpaid.accumulation-due', Auth::user()->estate_id ?? 0)
                ->with('error', 'Payment callback processing failed: ' . $e->getMessage());
        }
    }

}
