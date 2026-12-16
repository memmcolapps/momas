<?php

namespace App\Exports;

use App\Models\TokenLedger;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PostpaidTokenLedgerExport implements FromCollection, WithHeadings
{
    protected $query;

    public function __construct($query)
    {
        $this->query = $query;
    }

    public function collection()
    {
        $tokenTypes = [
            TokenLedger::TYPE_CREDIT_TOKEN => 'Credit Token',
            TokenLedger::TYPE_CREDIT_TOKEN_OTHERS => 'Credit Token (Others)',
            TokenLedger::TYPE_TAMPER_TOKEN => 'Clear Tamper',
            TokenLedger::TYPE_CLEAR_CREDIT_TOKEN => 'Clear Credit Token',
            TokenLedger::TYPE_KCT_TOKEN => 'KCT Token',
        ];

        $totalAmount = 0;
        $totalFee = 0;

        $rows = $this->query->latest()->get()->map(function ($ledger) use ($tokenTypes, &$totalAmount, &$totalFee) {
            $amount = (float) $ledger->trx_amount;
            $fee = (float) $ledger->expected_fee;

            $totalAmount += $amount;
            $totalFee += $fee;

            return [
                'trx_id' => $ledger->trx_id,
                'meter_no' => $ledger->meterNo,
                'customer' => trim(($ledger->user->first_name ?? '') . ' ' . ($ledger->user->last_name ?? '')),
                'estate' => $ledger->estate->title ?? 'N/A',
                'token_type' => $tokenTypes[$ledger->token_type] ?? $ledger->token_type,
                'amount' => $amount,
                'expected_fee' => $fee,
                'payment_status' => $ledger->paid_at ? 'Paid' : 'Unpaid',
                'date' => optional($ledger->created_at)->format('d/m/Y H:i'),
            ];
        });

        $rows->push([
            'trx_id' => 'TOTAL',
            'meter_no' => '',
            'customer' => '',
            'estate' => '',
            'token_type' => '',
            'amount' => round($totalAmount, 2),
            'expected_fee' => round($totalFee, 2),
            'payment_status' => '',
            'date' => '',
        ]);

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Transaction ID',
            'Meter No',
            'Customer',
            'Estate',
            'Token Type',
            'Amount (NGN)',
            'Expected Fee (NGN)',
            'Payment Status',
            'Transaction Date',
        ];
    }
}
