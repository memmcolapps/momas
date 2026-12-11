<?php


use App\Models\Estate;
use App\Models\Logger;
use App\Models\Meter;
use App\Models\OauthAccessToken;
use App\Models\Token;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UtilitiesPayment;
use App\Models\Utility;
use App\Services\ConfigManagementService;
use App\Support\RequestContext;
use App\Services\StandardResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;


if (!function_exists('token')) {

    function token()
    {

        $email = env('ENKPAYEMAIL');
        $passsword = env('ENKPAYPASSWORD');


        $databody = array(
            "email" => $email,
            "password" => $passsword,

        );

        $body = json_encode($databody);
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://web.sprintpay.online/api/auth',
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
                'Content-Type: application/json'
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);
        $status = $var->status ?? null;


        if ($status == true) {
            return $var->Authorization;
        } else {

            $message = $var;
            send_notification($message);
            return false;
        }
    }


}


if (!function_exists('get_balance')) {

    function get_balance()
    {

        $email = env('ENKPAYEMAIL');
        $passsword = env('ENKPAYPASSWORD');


        $databody = array(
            "email" => $email,
            "password" => $passsword,

        );

        $body = json_encode($databody);
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://enkpayapp.enkwave.com/api/email-login',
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
                'Content-Type: application/json'
            ),
        ));

        $var = curl_exec($curl);
        curl_close($curl);
        $var = json_decode($var);

        if (isset($var->data->main_wallet)) {
            return (float) $var->data->main_wallet;
        }

        if (isset($var->main_wallet)) {
            return (float) $var->main_wallet;
        }

        return 0;
    }


}


if (!function_exists('error')) {

    function error($message, $code)
    {
        return response()->json([
            'status' => false,
            'message' => $message,
        ], $code);
    }
}


if (!function_exists('success')) {

    function success($message)
    {
        return response()->json([
            'status' => true,
            'message' => $message,
        ], 200);
    }
}


if (!function_exists('user')) {

    function user()
    {
        $user = User::where('id', Auth::id())->first()->makeHidden(['created_at', 'updated_at']);
        return $user;
    }
}


if (!function_exists('validate_code')) {

    function validate_code($code, $email)
    {
        $get_code = User::where('email', $email)->first()->code;
        if ($get_code == $code) {
            $vv = User::where('email', $email)->where('code', $code)->update(['status' => 1]);
            return 0;
        } else {
            return 3;
        }
    }
}


if (!function_exists('meter')) {

    function meter()
    {

        $ck_meter = Meter::where('user_id', Auth::id())->first() ?? null;

        // dd($ck_meter);

        if ($ck_meter == null) {
            return [];
        }


        $meter = Meter::where('user_id', Auth::id())->first()->makeHidden(['created_at', 'updated_at']) ?? [];
        return $meter;
    }
}

if (!function_exists('estate')) {

    function estate()
    {

        $estate = Estate::where('id', Auth::user()->estate_id)->first();

        if (! $estate || ! $estate->isAcive()) {
            return collect([]);
        }
        return $estate;
    }
}


if (!function_exists('flush_token')) {

    function flush_token()
    {
        $get_token = OauthAccessToken::where('user_id', Auth::id())->first()->user_id ?? null;
        if ($get_token != null) {
            OauthAccessToken::where('user_id', Auth::id())->delete();
        }

        return 0;

    }
}


if (!function_exists('total_utility')) {

    function total_utility($estate_id)
    {

        $total_utility = Utility::where('estate_id', $estate_id)->serviceCharge()->sum('amount');
        return $total_utility;

    }
}


if (!function_exists('vend')) {

    function vend($duration, int $estate_id, int $user_id)
    {


        $totalDue = total_utility($estate_id);
        $paymentsQuery = UtilitiesPayment::where([
            'user_id'   => $user_id,
            'estate_id' => $estate_id,
            'type'      => 'utilities',
            'status'    => 0,
        ]);




        switch ($duration) {
            case 'daily':
                $paymentsQuery->whereDate('created_at', Carbon::today());
                break;

            case 'weekly':
                $paymentsQuery->whereBetween('created_at', [
                    Carbon::now()->startOfWeek(),
                    Carbon::now()->endOfWeek(),
                ]);
                break;

            case 'monthly':
                $paymentsQuery->whereBetween('created_at', [
                    Carbon::now()->startOfMonth(),
                    Carbon::now()->endOfMonth(),
                ]);
                break;

            case 'yearly':
                $paymentsQuery->whereBetween('created_at', [
                    Carbon::now()->startOfYear(),
                    Carbon::now()->endOfYear(),
                ]);
                break;

            case 'per_transaction':
                break;

            default:
                return $totalDue;
        }

        $paidSoFar = $paymentsQuery->sum('amount');

        if ($duration === 'per_transaction') {
            return $totalDue;
        }




        return $paidSoFar;


    }
}


if (!function_exists('send_login_code')) {

    function send_login_code($email, $code)
    {
        $email = strtolower(trim($email));
        $first_name = User::where('email', $email)->first()->first_name;
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'),
            'from_name'  => 'MOMASPAY',
            'subject' => "One Time Password",
            'toreceiver' => $email,
            'code' => $code,
            'user' => $first_name,
        );

        Mail::send('emails.loginotp', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender'], $data['from_name']); // ✅ key fix
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}

if (!function_exists('payment_email')) {

function payment_email($email, $type, $amount, $duration)
{
    $first_name = User::where('email', $email)->first()->first_name;
    $data = array(
        'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
        'subject' => "Payment Notification",
        'toreceiver' => $email,
        'type' => $type,
        'amount' => $amount,
        'duration' => $duration,
        'user' => $first_name,
    );


    Mail::send('emails.payment', ["data1" => $data], function ($message) use ($data) {
        $message->from($data['fromsender']);
        $message->to($data['toreceiver']);
        $message->subject($data['subject']);
    });


    return 0;


}
}

if (!function_exists('send_reset_email_notification')) {

    function send_reset_email_notification($email)
    {
        app(\App\Support\RequestContext::class)->put('forgot_password_email', true);
        $first_name = User::where('email', $email)->first()->first_name;
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
            'subject' => "Password Reset Notification",
            'toreceiver' => $email,
            'user' => $first_name,
        );

        Mail::send('emails.reset-notification', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender']);
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}


if (!function_exists('send_email')) {

    function send_email($email, $sms_code)
    {
        $first_name = User::where('email', $email)->first()->first_name;
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
            'subject' => "One Time Password",
            'toreceiver' => $email,
            'sms_code' => $sms_code,
            'user' => $first_name ?? "USER",
        );

        Mail::send('emails.email', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender']);
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}

if (!function_exists('send_email_reset')) {

    function send_email_reset($email, $sms_code)
    {
        app(\App\Support\RequestContext::class)->put('forgot_password_email', true);
        $first_name = User::where('email', $email)->first()->first_name;
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
            'subject' => "One Time Password",
            'toreceiver' => $email,
            'sms_code' => $sms_code,
            'user' => $first_name,
        );

        Mail::send('emails.reset', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender']);
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}


if (!function_exists('send_email_token')) {

    function send_email_token($email, $token, $amount)
    {
        $first_name = User::where('email', $email)->first()->first_name;
        $email = strtolower(trim($email));
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'),
            'from_name' => 'MOMASPAY',
            'subject' => "token Purchase",
            'toreceiver' => $email,
            'token' => $token,
            'user' => $first_name,
            'amount' => $amount
        );

        Mail::send('emails.vendtoken', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender'], $data['from_name']); // ✅ key fix
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}


if (!function_exists('send_email_token_others')) {

    function send_email_token_others($email, $token, $meterNo, $title)
    {
        $first_name = User::where('email', $email)->first()->first_name;
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
            'subject' => "token Purchase",
            'toreceiver' => $email,
            'token' => $token,
            'user' => $first_name,
            'meterNo' => $meterNo,
            'title' => $title
        );

        Mail::send('emails.vendtokenothers', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender']);
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}
if (!function_exists('send_email_kct_token')) {

    function send_email_kct_token($email, $token, $meterNo)
    {
        $first_name = User::where('email', $email)->first()->first_name;
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
            'subject' => "token Purchase",
            'toreceiver' => $email,
            'token' => $token,
            'user' => $first_name,
            'meterNo' => $meterNo
        );

        Mail::send('emails.vendkcttokenothers', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender']);
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}


if (!function_exists('send_kct_email_token')) {

    function send_kct_email_token($email, $token, $amount, $kct_token1, $kct_token2)
    {
        $first_name = User::where('email', $email)->first()->first_name;
        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
            'subject' => "token Purchase",
            'toreceiver' => $email,
            'token' => $token,
            'kct_token1' => $kct_token1,
            'kct_token2' => $kct_token2,
            'user' => $first_name,
            'amount' => $amount
        );

        Mail::send('emails.vendkcttoken', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender']);
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });


        return 0;

    }
}


if (!function_exists('send_token_email')) {

    function send_token_email($email, $token_code, $estate, $valid_date)
    {


        $data = array(
            'fromsender' => env('MAIL_FROM_ADDRESS'), 'MOMASPAY',
            'subject' => "Pass token",
            'toreceiver' => $email,
            'token_code' => $token_code,
            'estate' => $estate,
            'valid_date' => $valid_date,


        );

        Mail::send('emails.token', ["data1" => $data], function ($message) use ($data) {
            $message->from($data['fromsender']);
            $message->to($data['toreceiver']);
            $message->subject($data['subject']);
        });

        return $token_code;

    }
}


if (!function_exists('generate_token')) {

    function generate_token($user_id, $visitor, $email, $valid_date, $estate_id, $expires_at = null)
    {

        $usr = User::where('id', Auth::id())->first();
        $get_token = random_int(000000, 999999);
        $tok = new Token();
        $tok->user_id = $user_id;
        $tok->token = $get_token;
        $tok->visitor = $visitor;
        $tok->estate_id = $estate_id;
        $tok->email = $email ?? Auth::user()->email;
        $tok->address = $usr->address . " " . $usr->city . " " . $usr->state;
        $tok->valid_date = $valid_date;
        $tok->expires_at = $expires_at;

        $tok->save();

        return $get_token;

    }
}


if (!function_exists('send_notification')) {

    function send_notification($message)
    {

        $response = Http::post('https://api.telegram.org/bot8199899919:AAECnCVRt27WEqryCWGck8pP7GPxWa_zJ_8/sendMessage?chat_id=1316552414', [
            'chat_id' => "1316552414",
            'text' => $message,

        ]);
        $responseData = $response->json();


    }
}

if (! function_exists('generate_unique_string')) {

    function generate_unique_string($prefix = null) {
        $number = str_pad(random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
        return $prefix . '-' . $number . '-' .explode('-', Str::uuid())[0];
    }
}

if (! function_exists('available_payment_gateways')) {

    function available_payment_gateways(array $allowed, ?int $estate_id = null): array
    {
        $configured = app(\App\Services\ConfigManagementService::class)
            ->getConfig('payment_gateways', $estate_id) ?? [];

        if (! is_array($configured)) {
            $configured = (array) $configured;
        }

        $configured = array_map('strtolower', $configured);
        $gateways = array_values(array_intersect($allowed, $configured));

        $labels = [
            'paystack'    => 'Paystack',
            'flutterwave' => 'Flutterwave',
            'remita'      => 'Remita',
            'enkpay'      => 'Enkpay',
        ];

        return array_map(fn ($g) => [
            'value' => $g,
            'label' => $labels[$g] ?? ucfirst(str_replace('_', ' ', $g)),
        ], $gateways);
    }
}

if (! function_exists('handle_pay_arrears')) {

    function handle_pay_arrears($trx_id, $user_id, $type, $return_amount=false) {

        $user = User::where('id', $user_id)->first();

        if (! $user) {

            Logger::error("Invalid User ID {$user_id} passed for handler_pay_arrears");
            throw new Exception("Invalid User ID {$user_id} passed for handler_pay_arrears");
        }

        $trx = Transaction::where('trx_id', $trx_id)
            ->where('user_id', $user_id)
            ->first();

        // dd($trx, $trx_id, $user_id);

        if (! $trx) {

            Logger::error("Invalid Transaction ID {$trx_id} passed for arrears {$user_id}");
            throw new Exception("Invalid Transaction ID {$trx_id} passed for arrears");
        }

        if ($trx->status == 1) {
            throw new Exception("Transaction Failed");
        }

        if ($trx->status == 2) {
            throw new Exception("Transaction Completed");
        }

        $amount = $trx->amount;
        $utilities = collect();

        DB::transaction(function () use (&$amount, $user_id, $type, $trx, &$utilities) {
            $pendingUtilities = UtilitiesPayment::where('user_id', $user_id)
                ->where('status', '!=', 2)
                ->where('type', '=', $type)
                ->orderBy('created_at', 'asc')
                ->lockForUpdate()
                ->get();

            foreach($pendingUtilities as $node) {
                if ($amount < $node->amount) {
                    break;
                }

                $amount -= $node->amount;
                UtilitiesPayment::where('id', $node->id)->update(['status' => 2]);
            }

            $trx->vending_amount = $amount;
            $trx->save();

            $utilities = $pendingUtilities;

            Logger::info("User pays utilities_payment", [
                'utilities_payment' => $pendingUtilities,
                'user_id' => Auth::user()->id,
            ]);
        });


        return $return_amount ? $amount : $utilities;
    }
}

if (! function_exists('backfill_utility_payments')) {

    function backfill_utility_payments(int $userId, int $estateId): void
    {
        $estate = Estate::where('id', $estateId)->first();
        if (! $estate) return;

        $adminFeeAmount = $estate->getAdminFee();
        $duration       = $estate->duration ?? null;

        if ($duration === null) return;

        $createPayment = function (string $type, float $amount, string $duration, Carbon $startDate) use ($userId, $estateId) {
            $nextDueDate = $startDate->copy();

            match ($duration) {
                'weekly'  => $nextDueDate->addWeek(),
                'monthly' => $nextDueDate->addMonth(),
                'yearly'  => $nextDueDate->addYear(),
                default   => send_notification("Unknown duration '{$duration}'"),
            };

            return UtilitiesPayment::create([
                'estate_id'     => $estateId,
                'user_id'       => $userId,
                'amount'        => $amount,
                'total_amount'  => $amount,
                'next_due_date' => $nextDueDate,
                'duration'      => $duration,
                'type'          => $type,
                'status'        => 0,
                'created_at'    => $startDate,
            ]);
        };

        DB::transaction(function () use ($userId, $estateId, $adminFeeAmount, $duration, $createPayment) {
            $userCreationDate   = User::where('id', $userId)->value('created_at');
            $estateCreationDate = Estate::where('id', $estateId)->value('created_at');

            // ── Utility backfill ──────────────────────────────────────────────
            $lastUtilityDate = UtilitiesPayment::where('user_id', $userId)
                ->where('type', 'utilities')
                ->orderByDesc('created_at')
                ->value('created_at');

            $backfillFrom = $lastUtilityDate
                ? Carbon::parse($lastUtilityDate)->addMonth()->startOfMonth()
                : Carbon::parse($userCreationDate)->startOfMonth();

            $originalBackfillFrom = (clone $backfillFrom);

            $now = Carbon::now()->startOfMonth();

            $utilityAmountStart = Carbon::parse($userCreationDate)->startOfMonth();

            while ($backfillFrom->lte($now)) {
                $exists = UtilitiesPayment::where('user_id', $userId)
                    ->where('type', 'utilities')
                    ->whereYear('created_at', $backfillFrom->year)
                    ->whereMonth('created_at', $backfillFrom->month)
                    ->exists();

                if (!$exists) {
                    $prevMonthStart = (clone $backfillFrom)->subMonth()->startOfMonth();
                    $prevMonthEnd   = (clone $backfillFrom)->subMonth()->endOfMonth();
                    $monthEnd = $backfillFrom->copy()->endOfMonth();

                    $monthUtilityAmount = Utility::where('estate_id', $estateId)
                        ->where('type', 'service_charge')
                        ->where(function ($q) use ($userId) {
                            $q->whereNull('user_id')
                            ->orWhere('user_id', $userId);
                        })
                        ->where('created_at', '<=', $monthEnd)
                        ->sum('amount');

                    if ($monthUtilityAmount > 0) {
                        $createPayment('utilities', $monthUtilityAmount, $duration, $backfillFrom->copy());
                    }
                }

                $backfillFrom->addMonth();
            }

            // ── Admin fee backfill ────────────────────────────────────────────
            if ($adminFeeAmount > 0) {
                $lastAdminFeeDate = UtilitiesPayment::where('user_id', $userId)
                    ->where('type', 'admin_fee')
                    ->orderByDesc('created_at')
                    ->value('created_at');

                $backfillFrom = $lastAdminFeeDate
                    ? Carbon::parse($lastAdminFeeDate)->addMonth()->startOfMonth()
                    : Carbon::parse($userCreationDate)->startOfMonth();

                $now = Carbon::now()->startOfMonth();

                while ($backfillFrom->lte($now)) {
                    $exists = UtilitiesPayment::where('user_id', $userId)
                        ->where('type', 'admin_fee')
                        ->whereYear('created_at', $backfillFrom->year)
                        ->whereMonth('created_at', $backfillFrom->month)
                        ->exists();

                    if (!$exists) {
                        $createPayment('admin_fee', $adminFeeAmount, 'monthly', $backfillFrom->copy());
                    }

                    $backfillFrom->addMonth();
                }
            }
        });
    }
}

if (! function_exists('get_user_arrears')) {

    function get_user_arrears(int $user_id, string $return_type = 'all') {

        UtilitiesPayment::where('user_id', $user_id)
            ->where('amount', 0)
            ->where('status', '!=', 2)
            ->update(['status' => 2]);

        $baseQuery = UtilitiesPayment::where('user_id', $user_id)
            ->where('status', '!=', 2);

        switch ($return_type) {
            case 'utilities':
                return (clone $baseQuery)
                    ->where('type', '!=', 'admin_fee')
                    ->latest()
                    ->get();

            case 'admin_fees':
                return (clone $baseQuery)
                    ->where('type', '=', 'admin_fee')
                    ->latest()
                    ->get();

            case 'utilities_sum':
                return (clone $baseQuery)
                    ->where('type', '!=', 'admin_fee')
                    ->sum('amount');

            case 'admin_fees_sum':
                return (clone $baseQuery)
                    ->where('type', '=', 'admin_fee')
                    ->sum('amount');

            case 'utilities_latest':
                return (clone $baseQuery)
                    ->where('type', '!=', 'admin_fee')
                    ->latest()
                    ->first()
                    ?->toArray() ?? [];

            case 'admin_fees_latest':
                return (clone $baseQuery)
                    ->where('type', '=', 'admin_fee')
                    ->latest()
                    ->first()
                    ?->toArray() ?? [];

            case 'all_history':
                return (clone $baseQuery)
                    ->latest('type')
                    ->select('type', 'amount', 'status', 'created_at', 'next_due_date')
                    ->groupBy('type', 'amount', 'status', 'created_at', 'next_due_date')
                    ->get()
                    ->toArray();

            case 'all':
            default:
                $admin_fee_sum = get_user_arrears($user_id, 'admin_fees_sum');
                $admin_fee_latest = get_user_arrears($user_id, 'admin_fees_latest');
                $admin_fee_latest['amount'] = (string) $admin_fee_sum;

                $utility_sum = get_user_arrears($user_id, 'utilities_sum');
                $utility_latest = get_user_arrears($user_id, 'utilities_latest');
                $utility_latest['amount'] = (string) $utility_sum;

                $all_history = get_user_arrears($user_id, 'all_history');

                $utility_latest['history'] = [];
                $admin_fee_latest['history'] = [];

                foreach ($all_history as $history_item) {
                    $history_item['amount'] = (string) $history_item['amount'];

                    if ($history_item['type'] === 'admin_fee') {
                        $admin_fee_latest['history'][] = $history_item;
                    } else {
                        $utility_latest['history'][] = $history_item;
                    }
                }

                return [
                    'utility' => $utility_latest,
                    'admin_fee' => $admin_fee_latest,
                    'all_history' => $all_history
                ];
        }
    }
}


if (! function_exists('get_user')) {
    function get_user($email, $meterNo) {

        $is_email_reset = $email ? true : false;

        return User::when(
            $is_email_reset,
            fn($q) => $q->where('email', $email),
            fn($q) => $q->where('meterNo', $meterNo)
        )->first();
    }
}


if (! function_exists('generate_otp')) {
    function generate_otp(int $length = 6): string {
        return str_pad(
            (string) random_int(0, pow(10, $length) - 1),
            $length,
            '0',
            STR_PAD_LEFT
        );
    }
}

if (! function_exists('calculate_transaction_charge')) {

    function calculate_transaction_charge(float|int $amount, bool $return_momas_fee=false): float | array
    {
        $transactionCharge = 0;
        $momasFee = 0;

        if (((1 / 100) * $amount) >= 2000) {

            $transactionCharge = (1/100) * $amount;
            $momasFee = $transactionCharge - 2000;

        } else if (((1 / 100) * $amount) < 2000) {
            $momasFee = ((1/100) * $amount);

            if (((1.5 / 100) * $amount) > 2000) {
                $transactionCharge = 2000 + $momasFee;

            } else {
                $transactionCharge = (2.5/100) * $amount;

            }
        }

        $payment_purpose = app(RequestContext::class)->get('payment_purpose');

        $momas_max = match ($payment_purpose) {
            'utilities' => config('constants.momas_max_utilities_transaction_fee'),
            default => config('constants.momas_max_transaction_fee'),
        };
        $momasFee = min($momasFee, $momas_max - 2000);

        if ($return_momas_fee) {

            return [
                'momasFee' => $momasFee,
                'transactionCharge' => min($transactionCharge, $momas_max), // momas_fee included
            ];
        }

        return min($transactionCharge, $momas_max);
    }

}

if (! function_exists('calculate_transaction_charge_breakdown')) {

    function calculate_transaction_charge_breakdown(float|int $amount, Estate|int|string|null $estate = null): array
    {
        if (! $estate instanceof Estate) {
            $estate_id = $estate ?? (Auth::check() ? Auth::user()->estate_id : null);
            $estate = $estate_id ? Estate::find($estate_id) : null;
        }

        $payment_purpose = app(RequestContext::class)->get('payment_purpose');

        $momas_max = match ($payment_purpose) {
            'utilities' => config('constants.momas_max_utilities_transaction_fee'),
            default => config('constants.momas_max_transaction_fee'),
        };
        $momas_cap = $momas_max - 2000;

        $momasFee = 0;

        if ($estate) {
            $fee_type = $estate->transaction_fee_type;
            $fee = (float) $estate->transaction_fee;

            $momasFee = $fee_type === 'flat' ? $fee : ($fee / 100) * $amount;
            $momasFee = min($momasFee, $momas_cap);
        }

        $paymentCharge = min((1.5 / 100) * $amount, 2000);
        $transactionCharge = $momasFee + $paymentCharge;

        return [
            'momasFee' => $momasFee,
            'paymentCharge' => $paymentCharge,
            'transactionCharge' => $transactionCharge,
        ];
    }

}

if (!function_exists('underscore_to_hyphen')) {
    function underscore_to_hyphen(string $string, bool $reverse=false) {
        if ($reverse) {
            return str_replace('-', '_', $string);
        }

        return str_replace('_', '-', $string);
    }
}

if (! function_exists('calculate_estate_vend_share')) {
    function calculate_estate_vend_share(float $amount): float {
        return round((0.99 * $amount), 2);
    }
}

if (! function_exists('calculate_momas_vend_share')) {
    function calculate_momas_vend_share(float $amount): float {
        return round((0.01 * $amount), 2);
    }
}

if (! function_exists('payment_option_detail')) {
    function payment_option_detail($estateId, $amount, $payment_purpose, $trx_fee_inclusive=false) {

        $configured = app(ConfigManagementService::class)->getConfig('payment_gateways', $estateId) ?? [];
        $gateways = array_map('strtolower', is_array($configured) ? $configured : (array) $configured);

        $supportsRemita = in_array('remita', $gateways, true);
        $supportsPaystack = in_array('paystack', $gateways, true);

        app(RequestContext::class)->put('payment_purpose', $payment_purpose);
        $transactionCharges = calculate_transaction_charge($amount, true);

        $transactionFee = $transactionCharges['transactionCharge'] ?? 0;
        $momasFee = $transactionCharges['momasFee'] ?? 0;

        $gatewayFee = round($transactionFee - $momasFee, 2);
        $totalCharge = $trx_fee_inclusive ? round($amount, 2) : round($amount + $transactionFee, 2);
        $walletTotalCharge = round ($amount, 2);

        $paymentOptions = [
            [
                'code' => 'WALLET',
                'name' => 'Wallet',
                'enabled' => true,
                'transaction_fee' =>(string) round(0, 2),
                'total_amount' => (string) $walletTotalCharge, // wallet payment does not incur trans fees
                'momas_fee' => (string) $momasFee,
            ]
        ];

        if ($supportsPaystack) {
            $paymentOptions[] = [
                'code' => 'PAYSTACK',
                'name' => 'Paystack',
                'enabled' => true,
                'transaction_fee' =>(string) round($gatewayFee, 2),
                'total_amount' => (string) round($totalCharge, 2),
                'momas_fee' => (string) $momasFee,
            ];
        }

        if ($supportsRemita) {
            $paymentOptions[] = [
                'code' => 'REMITA',
                'name' => 'Remita',
                'enabled' => true,
                'transaction_fee' => (string) round($gatewayFee, 2),
                'total_amount' => (string) round($totalCharge, 2),
                'momas_fee' => (string) $momasFee,
            ];
        }

        return $paymentOptions;
    }
}

if (! function_exists('handle_block_meter')) {
    function handle_block_meter(string $meterNo, bool $web_platform, $log_data=[]) {
        $meter = Meter::where('meterNo', $meterNo)->first();

        if (!$meter->isActive()) {
            Logger::info('validate_meter called on inactive meter', [
                'meter' => $meter,
                'context' => $log_data
            ]);

            $response = $web_platform === true ?
                back()->with('error', 'Meter has been blocked please unblock to proceed') :
                StandardResponse::error(403, 'Meter has been blocked reach out to estate facility managers for resolution');

            return $response;
        }

        return null;
    }
}

if (! function_exists('standardize_label')) {
    function standardize_label(string $label) {
        return strtoupper(str_replace('_', ' ', $label));
    }
}
