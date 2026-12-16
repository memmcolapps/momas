<?php

namespace App\Http\Controllers;

use App\Exports\PostpaidTokenLedgerExport;
use App\Models\Estate;
use App\Models\TokenLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class TokenLedgerController extends Controller
{
    private function tokenTypeLabels(): array
    {
        return [
            TokenLedger::TYPE_CREDIT_TOKEN => 'Credit Token',
            TokenLedger::TYPE_CREDIT_TOKEN_OTHERS => 'Credit Token (Others)',
            TokenLedger::TYPE_TAMPER_TOKEN => 'Clear Tamper',
            TokenLedger::TYPE_CLEAR_CREDIT_TOKEN => 'Clear Credit Token',
            TokenLedger::TYPE_KCT_TOKEN => 'KCT Token',
        ];
    }

    private function canViewReport(): bool
    {
        return in_array((int) Auth::user()->role, [0, 3], true);
    }

    public function index(Request $request)
    {
        return $this->renderReport($request);
    }

    public function search(Request $request)
    {
        return $this->renderReport($request);
    }

    private function renderReport(Request $request)
    {
        if (!$this->canViewReport()) {
            abort(403);
        }

        $query = $this->filteredQuery($request);

        $data['ledgers'] = (clone $query)->latest()->paginate(20)->withQueryString();
        $data['total_count'] = (clone $query)->count();
        $data['total_amount'] = (float) (clone $query)->sum('trx_amount');
        $data['paid_amount'] = (float) (clone $query)->whereNotNull('paid_at')->sum('expected_fee');
        $data['unpaid_amount'] = (float) (clone $query)->whereNull('paid_at')->sum('expected_fee');
        $data['token_types'] = $this->tokenTypeLabels();
        $data['estate'] = (int) Auth::user()->role === 0 ? Estate::all() : collect();

        return view('admin/report/postpaidtokenreport', $data);
    }

    public function export(Request $request)
    {
        if (!$this->canViewReport()) {
            abort(403);
        }

        $query = $this->filteredQuery($request);

        return Excel::download(
            new PostpaidTokenLedgerExport($query),
            'postpaid_tokens_' . date('Y-m-d_H-i-s') . '.xlsx'
        );
    }

    private function filteredQuery(Request $request)
    {
        $user = Auth::user();
        $query = TokenLedger::query()->with(['user', 'estate']);

        if ((int) $user->role === 3) {
            $query->where('estate_id', $user->estate_id);
        } elseif ((int) $user->role === 0) {
            if ($request->filled('estate_id') && $request->estate_id !== 'all') {
                $query->where('estate_id', $request->estate_id);
            }
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        if ($request->filled('token_type')) {
            $query->where('token_type', $request->token_type);
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'paid') {
                $query->whereNotNull('paid_at');
            } elseif ($request->payment_status === 'unpaid') {
                $query->whereNull('paid_at');
            }
        }

        if ($request->filled('meterNo')) {
            $query->where('meterNo', 'like', '%' . $request->meterNo . '%');
        }

        if ($request->filled('rrn')) {
            $query->where('trx_id', 'like', '%' . $request->rrn . '%');
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('trx_id', 'like', '%' . $search . '%')
                    ->orWhere('meterNo', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        return $query;
    }
}
