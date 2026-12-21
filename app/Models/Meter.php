<?php

namespace App\Models;

use App\Constants\ServiceTypeConstants;
use App\Contracts\PaymentServiceInterface;
use App\Events\MeterTokenGenerated;
use App\Models\UtilitiesPayment;
use App\Services\Audit;
use App\Services\LedgerService;
use App\Services\PaystackPaymentService;
use App\Services\TokenGenerationService;
use App\Services\VatCalculator;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Meter extends Model
{
    use HasFactory; //, SoftDeletes;

    protected $fillable = [

        'user_id',
        'meterNo',
        'meterType',
        'payType',
        'meterModel',
        'AccountNo',
        'estate_id',
        'TransformerID',
        'isDualTariff',
        'NewSGC',
        'OldSGC',
        'NewTariffID',
        'NewTariffDualID',
        'OldTariffDualID',
        'OldTariffID',
        'NewSGCDual',
        'OldSGCDual',
        'NewTariffDual',
        'OldTariffDual',
        'KRN1',
        'KRN2',
        'NeedKCT',
        'CreditTypeID',
        'AddedBy'







    ];

    protected $casts = [
        'user_id'=> 'integer',
        'debit' => 'integer',
        'credit' => 'integer',
        'balance' => 'integer',
        'amount' => 'integer',
        'fee' => 'integer',
        'from_user_id' => 'integer',
        'main_wallet' => 'integer',
        'status' => 'integer',
        'e_charges' => 'integer',
        'charge' => 'integer',
        'resolve' => 'integer',
    ];

//    public function user()
//    {
//        return $this->belongsTo(User::class);
//    }
//
//
//    public function estate()
//    {
//        return $this->belongsTo(Estate::class);
//    }

    public function transformer()
    {
        return $this->belongsTo(Transformer::class, 'TransformerID');
    }

    public function credit_token()
    {
        return $this->belongsTo(CreditToken::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function estate()
    {
        return $this->belongsTo(Estate::class, 'estate_id', 'id');
    }

    public function isActive()
    {
        return $this->status !== 0;
    }

    /**
     * Limit the query to meters with no successful credit token (vend)
     * within the given date range.
     *
     * When no dates are supplied, meters that have never vended are returned.
     * When dates are supplied, meters with no completed vend in that period
     * are returned.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string|null  $from
     * @param  string|null  $to
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeNotVended($query, $from = null, $to = null)
    {
        return $query->whereNotExists(function ($sub) use ($from, $to) {
            $sub->select(DB::raw(1))
                ->from('credit_tokens')
                ->whereColumn('credit_tokens.meterNo', 'meters.meterNo')
                ->where('credit_tokens.status', 2);

            if ($from && $to) {
                $sub->whereBetween('credit_tokens.created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
            } elseif ($from) {
                $sub->where('credit_tokens.created_at', '>=', $from . ' 00:00:00');
            } elseif ($to) {
                $sub->where('credit_tokens.created_at', '<=', $to . ' 23:59:59');
            }
        });
    }

    /**
     * The maximum amount, in Naira, allowed for an emergency token on
     * this meter, taken from the meter's estate.
     *
     * Falls back to the global configured maximum when the estate row is
     * unavailable.
     *
     * @return int
     */
    public function getEmergencyTokenMax(): int
    {
        $estate = Estate::find($this->estate_id);

        if (! $estate) {
            return (int) (app(\App\Services\ConfigManagementService::class)
                ->getConfig('momas-max-emergency-token') ?? config('constants.momas_max_emergency_token'));
        }

        return $estate->getEmergencyTokenMax();
    }

    /**
     * Apply the transformer CT ratio to a calculated unit when the
     * transformer multiplier is enabled.
     *
     * @param float|int|string $unit
     * @return float
     */
    private function applyTransformerMultiplier($unit)
    {
        $transformer = $this->transformer;

        if (! $transformer || ! filter_var($transformer->Multiplier, FILTER_VALIDATE_BOOLEAN)) {
            return $unit;
        }

        $ctRatio = (float) $transformer->CTRatio;

        if ($ctRatio <= 0) {
            return $unit;
        }

        return $unit / $ctRatio;
    }

    /**
     * Calculate token values based on tariff and transaction amount.
     *
     * This method extracts the calculation logic for determining
     * service fees, estate charges, debt-type utility owed, VAT, and final unit values.
     *
     * @param int $tariff_id The ID of the tariff to use for calculations
     * @param \App\Models\Transaction $trx The transaction object containing the amount
     * @param int|null $debtUserId Optional user ID for debt calculation (for "pay for others" flow)
     * @param int|null $debtEstateId Optional estate ID for debt calculation (for "pay for others" flow)
     * @param self|null $tokenMeter Optional meter receiving the token (for transformer ratio in "pay for others" flow)
     * @return array Array of calculated values including service fees, charges, utility owed, and unit details
     * @throws \Exception When the amount is too small after deductions or unit is less than 0.1KWh
     */
    public function calculateTokenValues(int $tariff_id, Transaction $trx, ?int $debtUserId = null, ?int $debtEstateId = null, ?self $tokenMeter = null): array
    {
        $tariffState = TarrifState::where('tariff_id', $tariff_id)->where('status', 2)->first();
        $tariffAmount = $tariffState->amount ?? 0;
        $vat = $tariffState->vat ?? 0;
        $fixedCharge = $tariffState->fixed_charge ?? 0;

        // [1] 2.5% Service Fee
        $amount = (int)($trx->vending_amount ?? $trx->amount);
        // [1] 2.5% Service Fee

        $transactionCharge = calculate_transaction_charge($amount);

        $afterServiceFee = $amount - $transactionCharge;

        // [2] Estate Service Charge
        $est = Estate::where('id', $this->estate_id)->first();
        if ($est->charge_fee_flat != null) {
            $estateFee = $est->charge_fee_flat;
        } else if ($est->charge_fee_precent != null) {
            $estateFee = ($est->charge_fee_precent / 100) * (int)$amount;
        } else {
            $estateFee = 0;
        }
        $afterEstateFee = $afterServiceFee - $estateFee;

        // [2.3] Unpaid UtilitiesPayment Arrears (old system)
        $effectiveUserId = $debtUserId ?? $this->user_id;
        $effectiveEstateId = $debtEstateId ?? $this->estate_id;

        $arrearsAmount = UtilitiesPayment::where('user_id', $effectiveUserId)
            ->where('estate_id', $effectiveEstateId)
            ->where('type', 'utilities')
            ->where('status', '!=', 2)
            ->sum('amount');
        $afterArrears = $afterEstateFee - $arrearsAmount;

        // [2.5] Debt-type Utility Owed
        $utilityService = new \App\Services\UtilityManagementService();
        $utilityResult = $utilityService->calculateUserOwedUtility($effectiveUserId, $effectiveEstateId);
        $utilityOwed = $utilityResult['total_owed'];
        $afterUtility = $afterArrears - $utilityOwed;

        // [3] Tariff Fixed Charge
        $afterFixedCharge = $afterUtility - $fixedCharge;

        // Validate that amount after deductions is not negative or too small
        if ($afterFixedCharge <= 0) {
            $minimumRequired = $transactionCharge + $estateFee + $arrearsAmount + $utilityOwed + $fixedCharge + 10;
            throw new Exception('Amount too small! After deducting service fee (NGN ' . number_format($transactionCharge, 2) .
                '), estate fee (NGN ' . number_format($estateFee, 2) .
                '), arrears (NGN ' . number_format($arrearsAmount, 2) .
                '), utility owed (NGN ' . number_format($utilityOwed, 2) .
                '), and fixed charge (NGN ' . number_format($fixedCharge, 2) .
                '), the remaining amount would be NGN ' . number_format($afterFixedCharge, 2) .
                '. Please enter at least NGN ' . number_format($minimumRequired, 2) . ' to proceed.');
        }

        // [4] VAT Calculation on remaining amount
        $calculator = new VatCalculator();
        $params = [
            'amountText' => $afterFixedCharge,
            'tariffAmount' => $tariffAmount,
            'utilitiesAmount' => $utilityOwed,
            'vat' => $vat,
        ];

        $vatAmount = $calculator->calculateVatAmount($params);
        $vending_amount = $calculator->calculateCostOfUnit($params);
        $unit = $calculator->calculateTariffAmountPerKWatt($params);
        $unit = ($tokenMeter ?? $this)->applyTransformerMultiplier($unit);

        if ($unit < 0.1) {
            throw new Exception('Kwh purchase cannot be less than 0.1KWh. Please increase the amount entered.');
        }

        return [
            'tariffAmount' => $tariffAmount,
            'vat' => $vat,
            'fixedCharge' => $fixedCharge,
            'serviceFee' => $transactionCharge,
            'afterServiceFee' => $afterServiceFee,
            'estateFee' => $estateFee,
            'afterEstateFee' => $afterEstateFee,
            'arrearsOwed' => $arrearsAmount,
            'afterArrears' => $afterArrears,
            'utilityOwed' => $utilityOwed,
            'afterUtility' => $afterUtility,
            'afterFixedCharge' => $afterFixedCharge,
            'vatAmount' => $vatAmount,
            'vending_amount' => $vending_amount,
            'unit' => $unit,
        ];
    }

    /**
     * Calculate token values based on tariff and amount (without a Transaction).
     *
     * Variant of calculateTokenValues that takes a raw amount instead of a Transaction object.
     * Includes debt-type utility deduction using UtilityManagementService.
     *
     * @param int $tariff_id The ID of the tariff to use for calculations
     * @param int $amount The amount in Naira to calculate token values for
     * @param string|null $receiverMeterNo Optional receiver meter number for "pay for others" flow
     * @return array Array of calculated values including service fees, charges, utility owed, and unit details
     * @throws \Exception When the amount is too small after deductions or unit is less than 0.1KWh
     */
    public function calculateTokenValuesByAmount(int $tariff_id, int $amount, ?string $receiverMeterNo = null, bool $applyTransactionFee = true): array
    {
        $tariffState = TarrifState::where('tariff_id', $tariff_id)->where('status', 2)->first();
        $tariffAmount = $tariffState->amount ?? 0;
        $vat = $tariffState->vat ?? 0;
        $fixedCharge = $tariffState->fixed_charge ?? 0;

        // [1] 2.5% Service Fee

        $transactionCharge = $applyTransactionFee ? calculate_transaction_charge($amount) : 0;

        $afterServiceFee = $amount - $transactionCharge;

        // [2] Estate Service Charge
        $est = Estate::where('id', $this->estate_id)->first();
        if ($est->charge_fee_flat != null) {
            $estateFee = $est->charge_fee_flat;
        } else if ($est->charge_fee_precent != null) {
            $estateFee = ($est->charge_fee_precent / 100) * $amount;
        } else {
            $estateFee = 0;
        }
        $afterEstateFee = $afterServiceFee - $estateFee;

        // [2.3] Unpaid UtilitiesPayment Arrears (old system)
        if ($receiverMeterNo) {
            $receiverMeter = self::where('meterNo', $receiverMeterNo)->first();
            $debtUserId = $receiverMeter->user_id ?? $this->user_id;
            $debtEstateId = $receiverMeter->estate_id ?? $this->estate_id;
        } else {
            $debtUserId = $this->user_id;
            $debtEstateId = $this->estate_id;
        }

        $arrearsAmount = UtilitiesPayment::where('user_id', $debtUserId)
            ->where('estate_id', $debtEstateId)
            ->where('type', 'utilities')
            ->where('status', '!=', 2)
            ->sum('amount');
        $afterArrears = $afterEstateFee - $arrearsAmount;

        // [2.5] Debt-type Utility Owed
        $utilityService = new \App\Services\UtilityManagementService();
        $utilityResult = $utilityService->calculateUserOwedUtility($debtUserId, $debtEstateId);
        $utilityOwed = $utilityResult['total_owed'];
        $afterUtility = $afterArrears - $utilityOwed;

        // [3] Tariff Fixed Charge
        $afterFixedCharge = $afterUtility - $fixedCharge;

        // Validate that amount after deductions is not negative or too small
        if ($afterFixedCharge <= 0) {
            $minimumRequired = $transactionCharge + $estateFee + $arrearsAmount + $utilityOwed + $fixedCharge + 10;
            throw new Exception('Amount too small! After deducting service fee (NGN ' . number_format($transactionCharge, 2) .
                '), estate fee (NGN ' . number_format($estateFee, 2) .
                '), arrears (NGN ' . number_format($arrearsAmount, 2) .
                '), utility owed (NGN ' . number_format($utilityOwed, 2) .
                '), and fixed charge (NGN ' . number_format($fixedCharge, 2) .
                '), the remaining amount would be NGN ' . number_format($afterFixedCharge, 2) .
                '. Please enter at least NGN ' . number_format($minimumRequired, 2) . ' to proceed.');
        }

        // [4] VAT Calculation on remaining amount
        $calculator = new VatCalculator();

        $params = [
            'amountText' => $afterFixedCharge,
            'tariffAmount' => $tariffAmount,
            'utilitiesAmount' => $utilityOwed,
            'vat' => $vat,
        ];

        $vatAmount = $calculator->calculateVatAmount($params);
        $vending_amount = $calculator->calculateCostOfUnit($params);
        $unit = $calculator->calculateTariffAmountPerKWatt($params);
        $unit = $this->applyTransformerMultiplier($unit);

        if ($unit < 0.1) {
            throw new Exception('Kwh purchase cannot be less than 0.1KWh. Please increase the amount entered.');
        }

        return [
            'tariffAmount' => (string) $tariffAmount,
            'vat' => (string) round($vat, 2),
            'fixedCharge' => (string) round($fixedCharge, 2),
            'serviceFee' => (string) round($transactionCharge, 2),
            'afterServiceFee' => (string) round($afterServiceFee, 2),
            'estateFee' => (string) round($estateFee, 2),
            'afterEstateFee' => (string) round($afterEstateFee, 2),
            'arrearsOwed' => (string) round($arrearsAmount, 2),
            'afterArrears' => (string) round($afterArrears, 2),
            'utilityOwed' => (string) round($utilityOwed, 2),
            'afterUtility' => (string) round($afterUtility, 2),
            'afterFixedCharge' => (string) round($afterFixedCharge, 2),
            'vatAmount' => (string) round($vatAmount, 2),
            'vendingAmount' => (string) round($vending_amount, 2),
            'unit' => (string) round($unit, 2),
        ];
    }

    /**
     * Calculate emergency token values deducting the transaction fee only.
     *
     * Unlike calculateTokenValuesByAmount, no estate fee, arrears, debt-type
     * utility owed or tariff fixed charge is subtracted: only the transaction
     * charge reduces the amount before VAT is applied.
     *
     * @param int $tariff_id The ID of the tariff to use for calculations
     * @param int $amount The amount in Naira to calculate token values for
     * @return array Array of calculated values including fees, charges, and unit details
     * @throws \Exception When the amount is too small after the fee or unit is less than 0.1KWh
     */
    public function calculateEmergencyTokenValuesByAmount(int $tariff_id, int $amount): array
    {
        $tariffState = TarrifState::where('tariff_id', $tariff_id)->where('status', 2)->first();
        $tariffAmount = $tariffState->amount ?? 0;
        $vat = $tariffState->vat ?? 0;
        $fixedCharge = $tariffState->fixed_charge ?? 0;

        // [1] Transaction charge (the only deduction)
        $transactionCharge = calculate_transaction_charge($amount);

        $afterServiceFee = $amount - $transactionCharge;

        $estateFee = 0;
        $afterEstateFee = $afterServiceFee;
        $arrearsAmount = 0;
        $afterArrears = $afterServiceFee;
        $utilityOwed = 0;
        $afterUtility = $afterServiceFee;
        $afterFixedCharge = $afterServiceFee;

        // Validate that amount after the fee is not negative or too small
        if ($afterFixedCharge <= 0) {
            $minimumRequired = $transactionCharge + 10;
            throw new Exception('Amount too small! After deducting service fee (NGN ' . number_format($transactionCharge, 2) .
                '), the remaining amount would be NGN ' . number_format($afterFixedCharge, 2) .
                '. Please enter at least NGN ' . number_format($minimumRequired, 2) . ' to proceed.');
        }

        // [2] VAT Calculation on remaining amount
        $calculator = new VatCalculator();

        $params = [
            'amountText' => $afterFixedCharge,
            'tariffAmount' => $tariffAmount,
            'utilitiesAmount' => $utilityOwed,
            'vat' => $vat,
        ];

        $vatAmount = $calculator->calculateVatAmount($params);
        $vending_amount = $calculator->calculateCostOfUnit($params);
        $unit = $calculator->calculateTariffAmountPerKWatt($params);
        $unit = $this->applyTransformerMultiplier($unit);

        if ($unit < 0.1) {
            throw new Exception('Kwh purchase cannot be less than 0.1KWh. Please increase the amount entered.');
        }

        return [
            'tariffAmount' => (string) $tariffAmount,
            'vat' => (string) round($vat, 2),
            'fixedCharge' => (string) round($fixedCharge, 2),
            'serviceFee' => (string) round($transactionCharge, 2),
            'afterServiceFee' => (string) round($afterServiceFee, 2),
            'estateFee' => (string) round($estateFee, 2),
            'afterEstateFee' => (string) round($afterEstateFee, 2),
            'arrearsOwed' => (string) round($arrearsAmount, 2),
            'afterArrears' => (string) round($afterArrears, 2),
            'utilityOwed' => (string) round($utilityOwed, 2),
            'afterUtility' => (string) round($afterUtility, 2),
            'afterFixedCharge' => (string) round($afterFixedCharge, 2),
            'vatAmount' => (string) round($vatAmount, 2),
            'vendingAmount' => (string) round($vending_amount, 2),
            'unit' => (string) round($unit, 2),
        ];
    }

    /**
     * Generate a new token for the meter after payment verification.
     *
     * This method handles the token generation process after a successful payment.
     * It validates the meter status, verifies the transaction via Paystack,
     * generates the meter token, and creates the necessary records.
     *
     * @param int $tariff_id The ID of the tariff to use for token generation
     * @param int $unit The number of units to purchase
     * @param string $trx_id The transaction reference ID
     * @param float $vat The VAT amount applied to the transaction
     * @param float $vending_amount The total vending amount paid
     * @param string $email The customer's email address for notifications
     * @param string $verify Verification method: "verify" (Paystack verify), "poll" (Paystack poll), or "null" (skip verification)
     * @return \Illuminate\Http\JsonResponse|void Returns JSON response on failure, void on success
     * @throws \Exception Thrown when: meter is inactive, transaction already completed, payment verification fails, or token generation fails
     */
    public function getNewToken(
        $tariff_id,
        $trx_id,
        $verify="verify",
        $receiver_meterNo='',
        $action='momas_meter',
        ?string $auditAction = null
    ) {

        $other_meter = null;

        if ($receiver_meterNo) {
            $other_meter = self::where('meterNo', $receiver_meterNo)
                // ->where('estate_id', $this->estate_id)
                ->first();

            if (!$other_meter) {

                // dd($receiver_meterNo);
                throw new Exception('You Cannot Vend for this Meter');
            }
        }

        $user = User::where('id', $this->user_id)->firstOrFail();

        $shouldRefund = false;

        try {
            DB::transaction(function () use (
                $tariff_id,
                $trx_id,
                $verify,
                $user,
                $receiver_meterNo,
                $other_meter,
                $action,
                $auditAction,
                &$shouldRefund
            ) {
                $trx = Transaction::where('trx_id', $trx_id)
                    ->firstOrFail();


                // Calculate token values using the dedicated method
                // For "pay for others", use the receiver's user/estate for debt calculation
                $debtUserId = $other_meter ? $other_meter->user_id : null;
                $debtEstateId = $other_meter ? $other_meter->estate_id : null;
                $meter = $other_meter ?? $this;

                try {
                    $calculatedValues = $this->calculateTokenValues($tariff_id, $trx, $debtUserId, $debtEstateId, $meter);
                } catch (Exception $e) {
                    $shouldRefund = true;
                    throw $e;
                }

                // Extract calculated values
                $tariffAmount = $calculatedValues['tariffAmount'];
                $vat = $calculatedValues['vat'];
                $fixedCharge = $calculatedValues['fixedCharge'];
                $percn = $calculatedValues['serviceFee'];
                $afterServiceFee = $calculatedValues['afterServiceFee'];
                $estateFee = $calculatedValues['estateFee'];
                $afterEstateFee = $calculatedValues['afterEstateFee'];
                $afterFixedCharge = $calculatedValues['afterFixedCharge'];
                $vatAmount = $calculatedValues['vatAmount'];
                $vending_amount = $calculatedValues['vending_amount'];
                $unit = $calculatedValues['unit'];


                $email = $user->email;

                $service = $other_meter ? "CREDIT TOKEN PURCHASE(OTHERS)" : "CREDIT TOKEN PURCHASE";
                $service_type = $other_meter ? ServiceTypeConstants::CREDIT_TOKEN_OTHERS : ServiceTypeConstants::CREDIT_TOKEN;


                if (! $meter->isActive() || ($receiver_meterNo && ! $this->isActive())) {
                    $shouldRefund = true;
                    throw new Exception("Meter is unable to carrying out operations");
                }


                if ($trx->status === 2) {
                    throw new Exception ("Transaction already completed please restart a new transaction to generate token");
                }

                $provider = $trx->pay_type;
                $paymentService = app()->makeWith(PaymentServiceInterface::class, [ 'provider' => $provider]);

                $verifier_engine = match ($verify) {
                    "verify" => fn($arg) => $paymentService->verifyTransaction($arg),
                    "poll" => fn($arg) => $paymentService->pollTransactionStatus($arg),
                    "null" => fn($arg) => [
                        'is_successful' => true,
                        'status' => true,
                        'data' => [],
                    ],
                };


                if ($trx->status === 0) {
                    $verify = $verifier_engine($trx->payment_ref);

                    if (! $verify['is_successful']) {
                        Logger::error('verify_transaction failed', [
                            'message' => 'Buggy verify transaction failure - verify should never fail at this point',
                            'trx' => $trx,
                            'trx_id' => $trx->id,
                        ]);

                        throw new Exception("Transaction Failed");
                    }
                }

                if ($trx->status === 1) {

                    $verify = $verifier_engine($trx_id);

                    if (! $verify['is_successful']) {
                        Logger::error('verify_transaction failed', [
                            'message' => 'Payment failed',
                            'trx' => $trx,
                            'trx_id' => $trx->id,
                        ]);

                        throw new Exception("Transaction Failed");
                    }
                }


                $need_kct = $meter->NeedKCT;

                $tariff_index = Tariff::where('id', $tariff_id)->first()->tariff_index ?? null;

                $token_gen = TokenGenerationService::generateMeterToken($meter, $tariff_index, $unit, $meter->NeedKCT);

                Transaction::where('trx_id', $trx_id)->update([
                    'service' => $service,
                    'service_type' => $service_type,
                    'tariff_id' => $tariff_id,
                    'unit_amount' => $vending_amount,
                    'breakdown' => $calculatedValues,
                    // 'vat' => $vatAmount,
                ]);


                if ( ! $token_gen['success']) {
                    // dump('Failed Meter: 317');
                Transaction::where('trx_id', $trx_id)->update([
                         'note' => 'token generation failed',
                         'status' => 3,
                     ]);


                    $shouldRefund = true;
                    throw new Exception("Vending server not connected, Retry again on transaction history");
                }


                $token = $token_gen['data']['token'];

                // Settle debt-type utility for the appropriate user
                try {
                    $debtUser = $other_meter ?? $this;
                    $utilityService = new \App\Services\UtilityManagementService();
                    $utilityService->processPayment(
                        $debtUser->user_id,
                        $debtUser->estate_id,
                        (float) $trx->amount,
                        $trx_id
                    );
                } catch (\Throwable $e) {
                    Logger::error('Debt utility settlement failed', [
                        'trx_id' => $trx_id,
                        'error' => $e->getMessage(),
                    ]);
                }

                $tariffState = TarrifState::where('tariff_id', $tariff_id)->where('status', 2)->first();
                $tariffAmount = $tariffState->amount ?? 0;

                $cdt = CreditToken::updateOrCreate([
                    'trx_id' => $trx_id,
                    'user_id' => $this->user_id,
                    'meterNo' => $this->meterNo,
                ],
                [
                    'amount' => $vending_amount,
                    'amount_charged' => $trx->amount,
                    'customer_email' => $email,
                    'receiver_meterNo' => $receiver_meterNo,
                    'unitkwh' => $unit,
                    'vat' => $vat,
                    'estate_id' => $this->estate_id,
                    'estate_name' => $user->estate_name,
                    'token' => $token,
                    'status' => 2,
                    'vatAmount' => $vatAmount,
                    'tariff_amount' => $tariffAmount,
                    'tariff_id' => $tariff_id
                ]);

                $kct_token1 = $kct_token2 = null;
                if ($need_kct) {
                    $kct_tokens = $token_gen['data']['kct_token'];
                    $kct_token1 = $kct_tokens[0];
                    $kct_token2 = $kct_tokens[1];

                    MeterToken::create([
                        'user_id' => $this->user_id,
                        'trx_id' => $trx_id,
                        'meterNo' => $this->meterNo,
                        'token' => $token,
                        'amount' => $total_paid ?? 0,
                        'unit' => $unit,
                        'kct_tokens' => $kct_tokens[0] . "," . $kct_tokens[1],
                        'vat' => $vat,
                        'estate_id' => $this->estate_id,
                        'status' => 2,
                        'receiver_meterNo' => $receiver_meterNo,
                    ]);
                }

                Transaction::where('trx_id', $trx_id)->update(['status' => '2']);

                MeterTokenGenerated::dispatch(
                    $cdt,
                    $trx->amount,
                    $kct_token1,
                    $kct_token2,
                    $receiver_meterNo,
                    $receiver_meterNo ? 'CREDIT TOKEN PURCHASE(OTHERS)' : null
                );

                Audit::action(
                    $auditAction ?? ($other_meter ? 'token.generated_for_other' : 'token.generated'),
                    $meter,
                    [
                        'amount' => $trx->amount,
                        'unit' => $unit,
                        'vending_amount' => $vending_amount,
                        'trx_id' => $trx_id,
                        'tariff_id' => $tariff_id,
                        'receiver_meterNo' => $receiver_meterNo,
                        'estate_id' => $meter->estate_id,
                    ]
                );

            });
        }  catch (Exception $e) {

            $trx = Transaction::where('trx_id', $trx_id)->first();

            if ($trx && $action == 'momas_meter' && $shouldRefund && $trx->wallet_creditted <= 0) {
                $trx->status = 3;
                $user = User::where('id', $trx->user_id)->first();
                if ($user) {
                    $user->creditWallet($trx->vending_amount ?? $trx->amount);
                    $trx->wallet_creditted = $trx->vending_amount ?? $trx->amount;
                }
                $trx->save();
            }

            throw $e;
        }
    }

    /**
     * Generate a postpaid token without payment verification.
     *
     * Creates a token for the given amount after deducting service fees,
     * estate fees, arrears, utility debts, and VAT. Creates the transaction,
     * credit token, and meter token records internally. Checks estate
     * postpaid eligibility via LedgerService.
     *
     * @param int $tariff_id The tariff to use
     * @param float $amount The amount paid
     * @param string|null $receiver_meterNo Optional pay-for-others target meter
     * @param string|null $email Optional email override
     * @param int|null $userId Optional payer user ID (defaults to meter owner)
     * @return array ['token' => string, 'credit_token' => CreditToken]
     */
    public function getNewPostpaidToken(
        int $tariff_id,
        float $amount,
        ?string $receiver_meterNo = null,
        ?string $email = null,
        ?int $userId = null
    ): array {
        $other_meter = null;

        if ($receiver_meterNo) {
            $other_meter = self::where('meterNo', $receiver_meterNo)->first();

            if (!$other_meter) {
                throw new Exception('You Cannot Vend for this Meter');
            }
        }

        $payerUserId = $userId ?? $this->user_id;
        $user = User::where('id', $payerUserId)->firstOrFail();
        $estate = Estate::where('id', $this->estate_id)->firstOrFail();

        if (!LedgerService::estateSupportsPostpaid($estate) && !Auth::user()->isSuperAdmin()) {
            throw new Exception('This estate only supports prepaid metering. Postpaid vending is not enabled for this estate.');
        }

        if (!LedgerService::estateCanVendPostpaid($estate)) {
            throw new Exception('Estate cannot vend postpaid — unpaid fees have exceeded the accumulation period');
        }

        if (!$this->isActive()) {
            throw new Exception('Meter is unable to carry out operations');
        }

        $postpaid_token = DB::transaction(function () use (
            $tariff_id,
            $amount,
            $receiver_meterNo,
            $email,
            $payerUserId,
            $user,
            $other_meter
        ) {
            $email = $email ?? $user->email;

            $calculatedValues = $this->calculateTokenValuesByAmount(
                $tariff_id,
                (int) $amount,
                $receiver_meterNo,
                false
            );

            $tariffAmount = $calculatedValues['tariffAmount'];
            $vat = $calculatedValues['vat'];
            $fixedCharge = $calculatedValues['fixedCharge'];
            $estateFee = $calculatedValues['estateFee'];
            $afterFixedCharge = $calculatedValues['afterFixedCharge'];
            $vatAmount = $calculatedValues['vatAmount'];
            $vending_amount = $calculatedValues['vendingAmount'];
            $unit = $calculatedValues['unit'];

            $service = $other_meter ? 'CREDIT TOKEN PURCHASE(OTHERS)' : 'CREDIT TOKEN PURCHASE';
            $service_type = $other_meter
                ? ServiceTypeConstants::CREDIT_TOKEN_OTHERS
                : ServiceTypeConstants::CREDIT_TOKEN;

            $trx_id = generate_unique_string('MOMAS');

            $trx = Transaction::create([
                'trx_id'           => $trx_id,
                'user_id'          => $payerUserId,
                'estate_id'        => $this->estate_id,
                'amount'           => $amount,
                'vending_amount'   => $amount,
                'service'          => $service,
                'service_type'     => $service_type,
                'tariff_id'        => $tariff_id,
                'status'           => 2,
                'breakdown'        => $calculatedValues,
            ]);

            $tariff = Tariff::where('id', $tariff_id)->first();
            $tariff_index = $tariff->tariff_index ?? null;
            $need_kct = $this->NeedKCT;

            $token_gen = TokenGenerationService::generateMeterToken(
                $this,
                $tariff_index,
                $unit,
                $need_kct
            );

            if (!$token_gen['success']) {
                $trx->update([
                    'note'   => 'token generation failed',
                    'status' => 3,
                ]);
                throw new Exception('Vending server not connected, Retry again on transaction history');
            }

            $token = $token_gen['data']['token'];

            // Settle debt-type utility
            try {
                $utilityService = new \App\Services\UtilityManagementService();
                $utilityService->processPayment(
                    $payerUserId,
                    $this->estate_id,
                    $amount,
                    $trx_id
                );
            } catch (\Throwable $e) {
                \App\Models\Logger::error('Debt utility settlement failed', [
                    'trx_id' => $trx_id,
                    'error'  => $e->getMessage(),
                ]);
            }

            $tariffState = TarrifState::where('tariff_id', $tariff_id)->where('status', 2)->first();
            $tariffAmount = $tariffState->amount ?? 0;

            $cdt = CreditToken::updateOrCreate(
                [
                    'trx_id'   => $trx_id,
                    'user_id'  => $payerUserId,
                    'meterNo'  => $this->meterNo,
                ],
                [
                    'amount'           => $vending_amount,
                    'amount_charged'   => $amount,
                    'customer_email'   => $email,
                    'receiver_meterNo' => $receiver_meterNo,
                    'unitkwh'          => $unit,
                    'vat'              => $vat,
                    'estate_id'        => $this->estate_id,
                    'estate_name'      => $user->estate_name,
                    'token'            => $token,
                    'status'           => 2,
                    'vatAmount'        => $vatAmount,
                    'tariff_amount'    => $tariffAmount,
                    'tariff_id'        => $tariff_id,
                ]
            );

            if ($need_kct) {
                $kct_tokens = $token_gen['data']['kct_token'];

                MeterToken::create([
                    'user_id'          => $payerUserId,
                    'trx_id'           => $trx_id,
                    'meterNo'          => $this->meterNo,
                    'token'            => $token,
                    'amount'           => $amount,
                    'unit'             => $unit,
                    'kct_tokens'       => $kct_tokens[0] . ',' . $kct_tokens[1],
                    'vat'              => $vat,
                    'estate_id'        => $this->estate_id,
                    'status'           => 2,
                    'receiver_meterNo' => $receiver_meterNo,
                ]);
            }

            LedgerService::recordTransactionLedger(
                $trx,
                $this->meterNo,
                $cdt->id,
                $other_meter ? $other_meter->user_id : null,
                $other_meter
                    ? TokenLedger::TYPE_CREDIT_TOKEN_OTHERS
                    : TokenLedger::TYPE_CREDIT_TOKEN
            );

            MeterTokenGenerated::dispatch(
                $cdt,
                $amount,
                $need_kct ? ($token_gen['data']['kct_token'][0] ?? null) : null,
                $need_kct ? ($token_gen['data']['kct_token'][1] ?? null) : null,
                $receiver_meterNo,
                $other_meter ? 'CREDIT TOKEN PURCHASE(OTHERS)' : null
            );

            return ['token' => $token, 'credit_token' => $cdt, 'trx_id' => $trx_id];
        });

        return $postpaid_token;
    }

    private function ensurePostpaidVendingAllowed(): Estate
    {
        $estate = Estate::where('id', $this->estate_id)->firstOrFail();

        if (!LedgerService::estateSupportsPostpaid($estate) && !(Auth::user() && Auth::user()->isSuperAdmin())) {
            throw new Exception('This estate only supports prepaid metering. Postpaid vending is not enabled for this estate.');
        }

        if (!LedgerService::estateCanVendPostpaid($estate)) {
            throw new Exception('Estate cannot vend postpaid — unpaid fees have exceeded the accumulation period');
        }

        if (!$this->isActive()) {
            throw new Exception('Meter is unable to carry out operations');
        }

        return $estate;
    }

    private function resolveTariffIndex($tariffId): int
    {
        $tariff = $tariffId ? Tariff::find($tariffId) : null;

        if (!$tariff) {
            throw new Exception('Tariff not found');
        }

        if ($tariff->tariff_index === null || $tariff->tariff_index === '') {
            throw new Exception('Tariff index is not set for the selected tariff');
        }

        return (int) $tariff->tariff_index;
    }

    public function getNewPostpaidTamperToken(
        int $tariff_id,
        float $amount,
        ?string $email = null,
        ?int $userId = null
    ): array {
        $this->ensurePostpaidVendingAllowed();

        $payerUserId = $userId ?? $this->user_id;
        $tariff_index = $this->resolveTariffIndex($tariff_id);

        return DB::transaction(function () use ($tariff_id, $amount, $payerUserId, $tariff_index) {
            $trx_id = generate_unique_string('MOMAS');

            $trx = Transaction::create([
                'trx_id'       => $trx_id,
                'user_id'      => $payerUserId,
                'estate_id'    => $this->estate_id,
                'amount'       => $amount,
                'service'      => 'TAMPER TOKEN PURCHASE',
                'service_type' => TokenLedger::TYPE_TAMPER_TOKEN,
                'tariff_id'    => $tariff_id,
                'status'       => 2,
            ]);

            $result = TokenGenerationService::generateTamperToken($this, $tariff_index);

            if (!$result['success']) {
                $trx->update([
                    'note' => 'Tamper token generation failed: ' . ($result['error'] ?? 'Unknown error'),
                    'status' => 3,
                ]);

                throw new Exception($result['error'] ?? 'Tamper token generation failed');
            }

            $token = $result['data']['token'];

            $tamperToken = TamperToken::updateOrCreate(
                [
                    'trx_id'  => $trx_id,
                    'user_id' => $payerUserId,
                    'meterNo' => $this->meterNo,
                ],
                [
                    'amount'    => $amount,
                    'estate_id' => $this->estate_id,
                    'token'     => $token,
                    'status'    => 2,
                ]
            );

            LedgerService::recordPostpaidTokenLedger(
                $trx,
                $this->meterNo,
                $tamperToken->id,
                TokenLedger::TYPE_TAMPER_TOKEN,
                $payerUserId
            );

            return [
                'token' => $token,
                'trx_id' => $trx_id,
                'token_record' => $tamperToken,
            ];
        });
    }

    public function getNewPostpaidClearCreditToken(
        int $tariff_id,
        float $amount,
        ?string $email = null,
        ?int $userId = null
    ): array {
        $this->ensurePostpaidVendingAllowed();

        $payerUserId = $userId ?? $this->user_id;
        $user = User::where('id', $payerUserId)->firstOrFail();
        $tariff_index = $this->resolveTariffIndex($tariff_id);

        return DB::transaction(function () use ($tariff_id, $amount, $payerUserId, $tariff_index, $user) {
            $trx_id = generate_unique_string('MOMAS');

            $trx = Transaction::create([
                'trx_id'       => $trx_id,
                'user_id'      => $payerUserId,
                'estate_id'    => $this->estate_id,
                'amount'       => $amount,
                'service'      => 'CLEAR CREDIT TOKEN PURCHASE',
                'service_type' => TokenLedger::TYPE_CLEAR_CREDIT_TOKEN,
                'tariff_id'    => $tariff_id,
                'status'       => 2,
            ]);

            $result = TokenGenerationService::generateClearCreditToken($this, $tariff_index);

            if (!$result['success']) {
                $trx->update([
                    'note' => 'Clear credit token generation failed: ' . ($result['error'] ?? 'Unknown error'),
                    'status' => 3,
                ]);

                throw new Exception($result['error'] ?? 'Clear credit token generation failed');
            }

            $token = $result['data']['token'];

            $clearToken = ClearcreditToken::updateOrCreate(
                [
                    'trx_id'  => $trx_id,
                    'user_id' => $payerUserId,
                    'meterNo' => $this->meterNo,
                ],
                [
                    'amount'         => $amount,
                    'amount_charged' => $amount,
                    'vat'            => 0,
                    'estate_id'      => $this->estate_id,
                    'estate_name'    => $user->estate_name,
                    'tariff_id'      => $tariff_id,
                    'token'          => $token,
                    'status'         => 2,
                ]
            );

            LedgerService::recordPostpaidTokenLedger(
                $trx,
                $this->meterNo,
                $clearToken->id,
                TokenLedger::TYPE_CLEAR_CREDIT_TOKEN,
                $payerUserId
            );

            return [
                'token' => $token,
                'trx_id' => $trx_id,
                'token_record' => $clearToken,
            ];
        });
    }

    public function getNewPostpaidKctToken(
        string $meterNo,
        int $tariff_id,
        float $amount,
        ?string $email = null,
        ?int $userId = null
    ): array {
        $this->ensurePostpaidVendingAllowed();

        if (!$this->NeedKCT) {
            throw new Exception('NeedKCT is not activated for meter');
        }

        $payerUserId = $userId ?? $this->user_id;
        $user = User::where('id', $payerUserId)->firstOrFail();

        $isDualTariff = in_array($this->isDualTariff, ['on', '1', 1, true], true);
        $isGenTariff = $isDualTariff && (
            (int) $tariff_id === (int) $this->NewTariffDualID ||
            (int) $tariff_id === (int) $this->OldTariffDualID
        );

        if ($isGenTariff) {
            $ti = $this->resolveTariffIndex($this->OldTariffDualID);
            $toti = $this->resolveTariffIndex($this->NewTariffDualID);
            $sgc = (int) $this->OldSGCDual;
            $tosgc = (int) $this->NewSGCDual;
        } else {
            $ti = $this->resolveTariffIndex($this->OldTariffID);
            $toti = $this->resolveTariffIndex($this->NewTariffID);
            $sgc = (int) $this->OldSGC;
            $tosgc = (int) $this->NewSGC;
        }

        return DB::transaction(function () use ($meterNo, $tariff_id, $amount, $payerUserId, $sgc, $tosgc, $ti, $toti, $user) {
            $trx_id = generate_unique_string('MOMAS');

            $trx = Transaction::create([
                'trx_id'       => $trx_id,
                'user_id'      => $payerUserId,
                'estate_id'    => $this->estate_id,
                'amount'       => $amount,
                'service'      => 'KCT TOKEN PURCHASE',
                'service_type' => TokenLedger::TYPE_KCT_TOKEN,
                'tariff_id'    => $tariff_id,
                'status'       => 2,
            ]);

            $result = TokenGenerationService::generateKctToken(
                $this,
                $meterNo,
                $sgc,
                $tosgc,
                $ti,
                $toti
            );

            if (!$result['success']) {
                $trx->update([
                    'note' => 'KCT token generation failed: ' . ($result['error'] ?? 'Unknown error'),
                    'status' => 3,
                ]);

                throw new Exception($result['error'] ?? 'KCT token generation failed');
            }

            $kctToken1 = $result['data']['kct_token1'];
            $kctToken2 = $result['data']['kct_token2'];
            $kctTokens = $kctToken1 . ',' . $kctToken2;

            $kctToken = KctToken::updateOrCreate(
                [
                    'trx_id'  => $trx_id,
                    'user_id' => $payerUserId,
                    'meterNo' => $meterNo,
                ],
                [
                    'amount'         => $amount,
                    'amount_charged' => $amount,
                    'fee'            => 0,
                    'vat'            => 0,
                    'estate_name'    => $user->estate_name,
                    'estate_id'      => $this->estate_id,
                    'tariff_id'      => $tariff_id,
                    'tariff_amount'  => 0,
                    'vatAmount'      => 0,
                    'costOfUnit'     => 0,
                    'unitkwh'        => 0,
                    'tariffPerKWatt' => 0,
                    'kct_token1'     => $kctToken1,
                    'kct_token2'     => $kctToken2,
                    'kct_tokens'     => $kctTokens,
                    'status'         => 2,
                ]
            );

            LedgerService::recordPostpaidTokenLedger(
                $trx,
                $meterNo,
                $kctToken->id,
                TokenLedger::TYPE_KCT_TOKEN,
                $payerUserId
            );

            return [
                'token' => $kctTokens,
                'trx_id' => $trx_id,
                'token_record' => $kctToken,
            ];
        });
    }

    /**
     * Generate an emergency token for the meter without a transaction or ledger.
     *
     * Calculates the token values, generates the meter token via the vending
     * server, stores it in the credit_tokens and meter_tokens tables, and
     * audits the action with the creator and owner details.
     *
     * @param int $tariff_id The ID of the tariff to use
     * @param int $amount The amount in Naira to convert to units
     * @return array The generated token details
     * @throws \Exception When the amount exceeds the estate max, the meter
     *                    has no owner, the tariff is missing,
     *                    the amount is too small, or token generation fails
     */
    public function getEmergencyToken(int $tariff_id, int $amount): array
    {
        $maxAmount = $this->getEmergencyTokenMax();

        if ($amount > $maxAmount) {
            throw new Exception('Amount cannot exceed NGN ' . number_format($maxAmount, 2));
        }

        $owner = User::find($this->user_id);

        if (! $owner) {
            throw new Exception('Meter is not attached to any customer');
        }

        $tariff = Tariff::find($tariff_id);

        if (! $tariff) {
            throw new Exception('Tariff not found');
        }

        $calculated = $this->calculateTokenValuesByAmount($tariff_id, $amount);

        $unit = $calculated['unit'];
        $vat = $calculated['vat'];
        $vatAmount = $calculated['vatAmount'];
        $vendingAmount = $calculated['vendingAmount'];

        $token_gen = TokenGenerationService::generateMeterToken(
            $this,
            $tariff->tariff_index,
            $unit,
            $this->NeedKCT
        );

        if (! $token_gen['success']) {
            Logger::error('Emergency token generation failed', [
                'meterNo' => $this->meterNo,
                'tariff_id' => $tariff_id,
                'amount' => $amount,
                'unit' => $unit,
                'owner_id' => $this->user_id,
            ]);

            throw new Exception('Emergency token generation failed, please try again');
        }

        $token = $token_gen['data']['token'];
        $kct_tokens = $token_gen['data']['kct_token'] ?? null;
        $kct_string = $kct_tokens ? implode(',', $kct_tokens) : null;

        $emergency_ref = 'emg_ref' . Str::upper(Str::random(7));

        CreditToken::create([
            'trx_id' => $emergency_ref,
            'user_id' => $this->user_id,
            'meterNo' => $this->meterNo,
            'amount' => $vendingAmount,
            'amount_charged' => $amount,
            'customer_email' => $owner->email,
            'unitkwh' => $unit,
            'vat' => $vat,
            'estate_id' => $this->estate_id,
            'estate_name' => $owner->estate_name,
            'token' => $token,
            'status' => 2,
            'vatAmount' => $vatAmount,
            'tariff_amount' => $calculated['tariffAmount'],
            'tariff_id' => $tariff_id,
            'kct_tokens' => $kct_string,
        ]);

        $meterToken = new MeterToken();
        $meterToken->user_id = $this->user_id;
        $meterToken->trx_id = $emergency_ref;
        $meterToken->meterNo = $this->meterNo;
        $meterToken->token = $token;
        $meterToken->amount = $amount;
        $meterToken->unit = $unit;
        $meterToken->vat = $vat;
        $meterToken->kct_tokens = $kct_string;
        $meterToken->estate_id = $this->estate_id;
        $meterToken->status = 2;
        $meterToken->save();

        $creator = auth()->user();

        Logger::critical('Emergency token generated', [
            'emergency_ref' => $emergency_ref,
            'token' => $token,
            'meter' => [
                'id' => $this->id,
                'meterNo' => $this->meterNo,
                'estate_id' => $this->estate_id,
            ],
            'tariff_id' => $tariff_id,
            'amount' => $amount,
            'unit' => $unit,
            'kct_tokens' => $kct_tokens,
            'creator' => [
                'id' => $creator->id ?? null,
                'name' => ($creator->first_name ?? '') . ' ' . ($creator->last_name ?? ''),
                'email' => $creator->email ?? null,
                'role' => $creator->role ?? null,
            ],
            'owner' => [
                'id' => $owner->id,
                'name' => ($owner->first_name ?? '') . ' ' . ($owner->last_name ?? ''),
                'email' => $owner->email,
            ],
        ]);

        return [
            'emergency_ref' => $emergency_ref,
            'token' => $token,
            'kct_tokens' => $kct_tokens,
            'meterNo' => $this->meterNo,
            'amount' => $amount,
            'unit' => $unit,
            'tariff_id' => $tariff_id,
        ];
    }

    /**
     * Generate a new KCT (Key Change Token) for the meter.
     *
     * This method handles the KCT token generation process.
     * It validates the meter status, verifies the transaction via Paystack,
     * generates the KCT tokens, and updates the KctToken record.
     *
     * @param string $trx_id The transaction reference ID
     * @param string $meterNo The meter number
     * @param string $sgc The SGC (Standard Group Classification)
     * @param string $tosgc The target SGC
     * @param string $ti The TI (Token Identifier)
     * @param int $toti The total TI (defaults to 1)
     * @param string $verify Verification method: "verify" (Paystack verify), "poll" (Paystack poll), or "null" (skip verification)
     * @return bool Returns true on success
     * @throws \Exception Thrown when: meter is inactive, transaction already completed, payment verification fails, or token generation fails
     */
    public function getNewKctToken($trx_id, $meterNo, $sgc, $tosgc, $ti, $toti = 1, $verify = "null")
    {
        try {
        DB::transaction(function () use ($trx_id, $meterNo, $sgc, $tosgc, $ti, $toti, $verify) {
            if ($this->status === 0) {
                throw new Exception("Meter is unable from carrying out operations");
            }

            $trx = Transaction::where('trx_id', $trx_id)->firstOrFail();

            if ($trx->status === 2) {
                throw new Exception("Transaction already completed please restart a new transaction to generate token");
            }

            $paystack_engine = new PaystackPaymentService();

            $verifier_engine = match ($verify) {
                "verify" => fn($arg) => $paystack_engine->verifyTransaction($arg),
                "poll" => fn($arg) => $paystack_engine->pollTransactionStatus($arg),
                "null" => fn($arg) => [
                    'is_successful' => true,
                    'status' => true,
                    'data' => [],
                ],
            };

            if ($trx->status === 0) {
                $verify_result = $verifier_engine($trx_id);

                if (!$verify_result['is_successful']) {
                    throw new Exception("Transaction Failed");
                }
            }

            if ($trx->status === 1) {
                throw new Exception("Transaction Failed");
            }

            // Generate KCT token using the TokenGenerationService
            $kct_result = TokenGenerationService::generateKctToken(
                $this,
                $meterNo,
                $sgc,
                $tosgc,
                $ti,
                $toti
            );

            Transaction::where('trx_id', $trx_id)->update([
                'service' => "KCT TOKEN PURCHASE",
                'service_type' => "kct_token",
            ]);


            if (!$kct_result['success']) {
                Transaction::where('trx_id', $trx_id)->update([
                    'note' => 'KCT token generation failed: ' . ($kct_result['error'] ?? 'Unknown error'),
                    'status' => 3,
                ]);
                throw new Exception($kct_result['error'] ?? 'KCT token generation failed');
            }


            // Update KctToken record with the generated tokens
            KctToken::where('trx_id', $trx_id)->update([
                'kct_token1' => $kct_result['data']['kct_token1'],
                'kct_token2' => $kct_result['data']['kct_token2'],
                'kct_tokens' => implode(',', $kct_result['data']),
                'status' => 2
            ]);

            // Update transaction status
            Transaction::where('trx_id', $trx_id)->update(['status' => 2]);
        });
        } catch (Exception $e) {
            $trx = Transaction::where('trx_id', $trx_id)->first();
            if ($trx) {
                $user = User::find($trx->user_id);
                if ($user) {
                    $user->creditWallet($trx->amount);
                    $trx->wallet_creditted = $trx->amount;
                }
                $trx->status = 3;
                $trx->save();
            }
            throw $e;
        }

        return true;
    }

    /**
     * Generate a new clear credit token for the meter.
     *
     * This method handles the clear credit token generation process.
     * It validates the meter status, verifies the transaction via Paystack,
     * generates the clear credit token and KCT tokens, and creates the necessary records.
     *
     * @param int $tariff_id The ID of the tariff to use for token generation
     * @param string $trx_id The transaction reference ID
     * @param string $email The customer's email address for notifications
     * @param string $verify Verification method: "verify" (Paystack verify), "poll" (Paystack poll), or "null" (skip verification)
     * @return bool Returns true on success
     * @throws \Exception Thrown when: meter is inactive, transaction already completed, payment verification fails, or token generation fails
     */
    public function getNewClearCreditToken($tariff_id, $trx_id, $email = null, $verify = "null")
    {
        dump("Meter: 387");
        try {
        DB::transaction(function () use ($tariff_id, $trx_id, $email, $verify) {
            // Validate meter status
            if ($this->status === 0) {
                throw new Exception("Meter is unable from carrying out operations");
            }

            // Get user and set email
            $user = User::where('id', $this->user_id)->firstOrFail();
            $email = (! $email || $email === 'null')
                ? $user->email
                : $email;

            // Get transaction
            $trx = Transaction::where('trx_id', $trx_id)->firstOrFail();

            if ($trx->status === 2) {
                throw new Exception("Transaction already completed please restart a new transaction to generate token");
            }

            // Setup Paystack verification engine
            $paystack_engine = new PaystackPaymentService();

            $verifier_engine = match ($verify) {
                "verify" => fn($arg) => $paystack_engine->verifyTransaction($arg),
                "poll" => fn($arg) => $paystack_engine->pollTransactionStatus($arg),
                "null" => fn($arg) => [
                    'is_successful' => true,
                    'status' => true,
                    'data' => [],
                ],
            };

            // Verify transaction if needed
            if ($trx->status === 0) {
                $verify_result = $verifier_engine($trx_id);

                if (!$verify_result['is_successful']) {
                    throw new Exception("Transaction Failed");
                }
            }

            if ($trx->status === 1) {
                throw new Exception("Transaction Failed");
            }

            // Get tariff index
            $tariff = Tariff::where('id', $tariff_id)->first();
            $tariff_index = $tariff->tariff_index ?? null;

            // Generate clear credit token
            dump("Meter: 438", "tariff_id -> " . $tariff_id);
            $clear_credit_result = TokenGenerationService::generateClearCreditToken($this, $tariff_index);

            // Update transaction
            Transaction::where('trx_id', $trx_id)->update([
                'service' => "CLEAR CREDIT TOKEN PURCHASE",
                'service_type' => "clear_credit_token",
                'tariff_id' => $tariff_id,
            ]);

            if (!$clear_credit_result['success']) {
                Transaction::where('trx_id', $trx_id)->update([
                    'note' => 'Clear credit token generation failed: ' . ($clear_credit_result['error'] ?? 'Unknown error'),
                    'status' => 3,
                ]);

                throw new Exception($clear_credit_result['error'] ?? 'Clear credit token generation failed');
            }

            $clear_credit_token = $clear_credit_result['data']['token'];

            // Save ClearcreditToken record
            ClearcreditToken::updateOrCreate([
                'trx_id' => $trx_id,
                'user_id' => $this->user_id,
                'meterNo' => $this->meterNo,
            ],
                [
                'amount' => $trx->amount ?? 0,
                'vat' => $trx->vat ?? 0,
                'estate_id' => $this->estate_id,
                'estate_name' => $user->estate_name,
                'tariff_id' => $tariff_id,
                'token' => $clear_credit_token,
                'status' => 2
            ]);

            // Update transaction status
            Transaction::where('trx_id', $trx_id)->update(['status' => 2]);
        });
        } catch (Exception $e) {
            $trx = Transaction::where('trx_id', $trx_id)->first();
            if ($trx) {
                $user = User::find($trx->user_id);
                if ($user) {
                    $user->creditWallet($trx->amount);
                    $trx->wallet_creditted = $trx->amount;
                }
                $trx->status = 3;
                $trx->save();
            }
            throw $e;
        }

        return true;
    }

    /**
     * Generate a new tamper token for the meter.
     *
     * This method handles the tamper token generation process.
     * It validates the meter status, verifies the transaction via Paystack,
     * generates the tamper token, and creates the necessary records.
     *
     * @param int $tariff_id The ID of the tariff to use for token generation
     * @param string $trx_id The transaction reference ID
     * @param float $vending_amount The total vending amount paid
     * @param string $email The customer's email address for notifications
     * @param string $verify Verification method: "verify" (Paystack verify), "poll" (Paystack poll), or "null" (skip verification)
     * @return bool Returns true on success
     * @throws \Exception Thrown when: meter is inactive, transaction already completed, payment verification fails, or token generation fails
     */
    public function getNewTamperToken($tariff_id, $trx_id, $vending_amount = 0, $email = null, $verify = "null")
    {
        try {
        DB::transaction(function () use ($tariff_id, $trx_id, $vending_amount, $email, $verify) {
            // Validate meter status
            if ($this->status === 0) {
                throw new Exception("Meter is unable from carrying out operations");
            }

            // Get user and set email
            $user = User::where('id', $this->user_id)->firstOrFail();
            $email = (! $email || $email === 'null')
                ? $user->email
                : $email;

            // Get transaction
            $trx = Transaction::where('trx_id', $trx_id)->firstOrFail();

            if ($trx->status === 2) {
                throw new Exception("Transaction already completed please restart a new transaction to generate token");
            }

            // Setup Paystack verification engine
            $paystack_engine = new PaystackPaymentService();

            $verifier_engine = match ($verify) {
                "verify" => fn($arg) => $paystack_engine->verifyTransaction($arg),
                "poll" => fn($arg) => $paystack_engine->pollTransactionStatus($arg),
                "null" => fn($arg) => [
                    'is_successful' => true,
                    'status' => true,
                    'data' => [],
                ],
            };

            // Verify transaction if needed
            if ($trx->status === 0) {
                $verify_result = $verifier_engine($trx_id);

                if (!$verify_result['is_successful']) {
                    throw new Exception("Transaction Failed");
                }
            }

            if ($trx->status === 1) {
                throw new Exception("Transaction Failed");
            }

            // Get tariff index
            $tariff = Tariff::where('id', $tariff_id)->first();
            $tariff_index = $tariff->tariff_index ?? null;

            // Generate tamper token
            $tamper_result = TokenGenerationService::generateTamperToken($this, $tariff_index);

            // Update transaction
            Transaction::where('trx_id', $trx_id)->update([
                'service' => "TAMPER TOKEN PURCHASE",
                'service_type' => "meter",
                'tariff_id' => $tariff_id,
            ]);

            if (!$tamper_result['success']) {
                Transaction::where('trx_id', $trx_id)->update([
                    'note' => 'Tamper token generation failed: ' . ($tamper_result['error'] ?? 'Unknown error'),
                    'status' => 3,
                ]);
                throw new Exception($tamper_result['error'] ?? 'Tamper token generation failed');
            }

            $tamper_token = $tamper_result['data']['token'];

            // Save TamperToken record
            TamperToken::updateOrCreate([
                'trx_id' => $trx_id,
                'user_id' => $this->user_id,
                'meterNo' => $this->meterNo,
            ],
                [
                'amount' => $vending_amount,
                'estate_id' => $this->estate_id,
                'token' => $tamper_token,
                'status' => 2
            ]);

            // Update transaction status
            Transaction::where('trx_id', $trx_id)->update(['status' => 2]);
        });
        } catch (Exception $e) {
            $trx = Transaction::where('trx_id', $trx_id)->first();
            if ($trx) {
                $user = User::find($trx->user_id);
                if ($user) {
                    $user->creditWallet($trx->amount);
                    $trx->wallet_creditted = $trx->amount;
                }
                $trx->status = 3;
                $trx->save();
            }
            throw $e;
        }

        return true;
    }

    /**
     * Initiate clear credit token purchase payment.
     *
     * This method handles the payment initiation for clear credit token purchase.
     * It uses PaystackPaymentService to make payment, creates the transaction
     * with action_payload, and returns the payment authorization URL.
     *
     * @param int $tariff_id The ID of the tariff to use
     * @param float $amount The amount to pay
     * @param string $email The customer's email address
     * @param string $sub_account The Paystack subaccount for the agent
     * @return array Returns payment initialization data with authorization URL
     * @throws \Exception Thrown when payment initialization fails
     */
    public function buyClearCreditToken($tariff_id, $amount, $email, $sub_account = null)
    {
        // Get tariff
        $tariff = Tariff::where('id', $tariff_id)->first();

        if (!$tariff) {
            throw new Exception("Tariff not found");
        }

        // Get user
        $user = User::where('id', $this->user_id)->first();

        if (!$user) {
            throw new Exception("User not found");
        }

        // Create action payload
        $action_payload = [
            'action' => 'momas_clear_credit_token',
            'user_id' => $this->user_id,
            'meterNo' => $this->meterNo,
            'tariff_id' => $tariff_id,
            'tariff_index' => $tariff->tariff_index,
            'amount' => $amount,
            'email' => $email,
            'estate_id' => $this->estate_id,
        ];

        // Create transaction record
        $trx_id = generate_unique_string('MOMAS');

        Transaction::create([
            'trx_id' => $trx_id,
            'user_id' => $this->user_id,
            'amount' => $amount,
            'action_payload' => json_encode($action_payload),
            'service' => 'CLEAR CREDIT TOKEN PURCHASE',
            'service_type' => 'meter',
            'status' => 0, // Pending payment
        ]);

        // Prepare payment data
        $paymentData = [
            'amount' => $amount * 100, // Convert to kobo
            'email' => $email,
            'sub_account' => $sub_account,
            'metadata' => [
                'trx_id' => $trx_id,
                'meterNo' => $this->meterNo,
                'action' => 'momas_clear_credit_token',
            ],
        ];

        // Initialize Paystack payment
        $paystack = new PaystackPaymentService();
        $paymentResult = $paystack->makePayment($paymentData);

        if (!$paymentResult['status']) {
            // Update transaction status to failed
            Transaction::where('trx_id', $trx_id)->update([
                'status' => 1, // Failed
                'note' => 'Payment initialization failed: ' . ($paymentResult['message'] ?? 'Unknown error'),
            ]);

            throw new Exception($paymentResult['message'] ?? 'Payment initialization failed');
        }

        // Return payment initialization data
        return [
            'status' => true,
            'trx_id' => $trx_id,
            'authorization_url' => $paymentResult['data']['authorization_url'] ?? null,
            'reference' => $paymentResult['reference'] ?? null,
        ];
    }

}
