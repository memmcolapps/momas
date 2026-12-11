<?php

namespace App\Exports;

use App\Models\Meter;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class NonVendedCustomerExport implements FromCollection, WithHeadings
{
    protected $meterNo;
    protected $estate_id;
    protected $from_date;
    protected $to_date;

    public function __construct($meterNo = null, $estate_id = null, $from_date = null, $to_date = null)
    {
        $this->meterNo = $meterNo;
        $this->estate_id = $estate_id;
        $this->from_date = $from_date;
        $this->to_date = $to_date;
    }

    public function collection()
    {
        $query = Meter::with([
                'user:id,first_name,last_name,email,phone,estate_id,estate_name,status,created_at',
                'estate:id,title',
            ])
            ->whereNotNull('user_id')
            ->whereNotNull('meterNo')
            ->whereHas('user', fn ($q) => $q->where('role', 2))
            ->notVended($this->from_date, $this->to_date);

        if ($this->estate_id) {
            $query->where('meters.estate_id', $this->estate_id);
        }

        if ($this->meterNo) {
            $query->where('meterNo', 'LIKE', '%' . $this->meterNo . '%');
        }

        $meters = $query->orderBy('meterNo')->get();

        $rows = $meters->map(function ($meter) {
                return [
                    'meter_no' => (string) $meter->meterNo,
                    'customer' => trim(($meter->user->first_name ?? 'N/A') . ' ' . ($meter->user->last_name ?? '')),
                    'email' => $meter->user->email ?? 'N/A',
                    'phone' => $meter->user->phone ?? 'N/A',
                    'estate' => $meter->estate->title ?? $meter->user->estate_name ?? 'N/A',
                    'customer_status' => $this->customerStatus($meter->user->status ?? null),
                    'date_registered' => $meter->user && $meter->user->created_at
                        ? $meter->user->created_at->format('d/m/Y H:i')
                        : 'N/A',
                    'vending_status' => ($this->from_date && $this->to_date)
                        ? 'No successful vend between ' . $this->from_date . ' and ' . $this->to_date
                        : 'Never vended',
                ];
            });

        $rows->push([
            'meter_no' => 'TOTAL',
            'customer' => $rows->count() . ' meters',
            'email' => '',
            'phone' => '',
            'estate' => '',
            'customer_status' => '',
            'date_registered' => '',
            'vending_status' => '',
        ]);

        return $rows;
    }

    private function customerStatus($status)
    {
        return match ((int) $status) {
            2 => 'Active',
            3 => 'Banned',
            0 => 'Pending',
            default => 'Inactive',
        };
    }

    public function headings(): array
    {
        return [
            'Meter No',
            'Customer',
            'Email',
            'Phone',
            'Estate',
            'Customer Status',
            'Date Registered',
            'Vending Status',
        ];
    }
}
