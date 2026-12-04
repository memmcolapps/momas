<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\EstateModFeature;
use App\Models\Logger;
use App\Models\Marketer;
use App\Models\Meter;
use App\Models\ModFeature;
use App\Models\Setting;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Utility;
use App\Services\Audit;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EstateController extends Controller
{
    public function estate_index(request $request)
    {
        $query = Estate::latest();

        if ($request->has('search') && $request->search != '') {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', '%'.$searchTerm.'%')
                    ->orWhere('state', 'like', '%'.$searchTerm.'%')
                    ->orWhere('city', 'like', '%'.$searchTerm.'%')
                    ->orWhere('lga', 'like', '%'.$searchTerm.'%');
            });
        }

        $data['estate_list'] = $query->paginate(20)->withQueryString();
        $data['estate'] = Estate::count();

        return view('admin/estate/index', $data);

    }

    public function estate_new(request $request)
    {
        $data['estate_features'] = ModFeature::select([
            'title',
            'slug',
            'status',
        ])
            ->get();

        $data['marketers'] = Marketer::orderBy('first_name')->orderBy('last_name')->get();

        return view('admin/estate/create', $data);
    }

    public function estate_store(request $request)
    {

        if ($request->charge_fee_flat != null && $request->charge_fee_percent != null) {
            return back()->with('error', 'Enter only one charge fee');
        }

        $request->validate([
            'marketer_id' => 'nullable|integer|exists:marketers,id',
        ]);

        if ($request->account_number != null) {

            $fl = Setting::where('id', 1)->first();
            $pksecret = $fl->paystack_secret;

            $data = [
                'business_name' => $request->title,
                'settlement_bank' => $request->settlement_bank,
                'account_number' => $request->account_number,
                'percentage_charge' => $request->percentage_charge,
                'description' => $request->description ?? '',
                'primary_contact_email' => $request->primary_contact_email,
                'primary_contact_name' => $request->primary_contact_name,
            ];

            try {
                $client = new Client();

                $response = $client->post('https://api.paystack.co/subaccount', [
                    'headers' => [
                        'Authorization' => 'Bearer '.$pksecret,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $data,
                ]);

                $body = json_decode($response->getBody(), true);

                return response()->json($body);
            } catch (\Exception $e) {

                return redirect('admin/estate')->with('error', $e->getMessage());

            }

        }

        $org = new estate();
        $org->title = $request->title;
        $org->state = $request->state;
        $org->lga = $request->lga;
        $org->city = $request->city;
        $org->ptype = $request->ptype;
        $org->paystack_subaccount = $request->paystack_subaccount;
        $org->flutterwave_subaccount = $request->flutterwave_subaccount;
        $org->account_no = $request->account_no;
        $org->charge_fee_precent = $request->charge_fee_precent;
        $org->charge_fee_flat = $request->charge_fee_flat;
        $org->bank = $request->bank;
        $org->account_name = $request->account_name;
        $org->account_no = $request->account_no;
        $org->ptype = $request->ptype;
        $org->status = 2;
        $org->admin_fee = $request->estate_admin_fee;
        $org->marketer_id = $request->marketer_id ?: null;
        $org->save();

        $this->refreshMarketerEstateCount($org->marketer_id);

        Audit::action('estate.created', $org);

        $estateId = $org->id;
        $features = ModFeature::all();

        foreach ($features as $feature) {
            $slug = $feature->slug;
            if ($request->has($slug)) {
                $status = $request->input($slug);
                EstateModFeature::updateOrCreate(
                    [
                        'estate_id' => $estateId,
                        'mod_feature_id' => $feature->id,
                    ],
                    ['status' => $status]
                );
            }
        }

        return redirect('admin/estate')->with('message', 'Estate created successfully');
    }

    public function estate_view(request $request)
    {

        if (Auth::user()->role == 0) {
            try {
                $client = new Client();

                $response = $client->get('https://api.paystack.co/bank', [
                    'headers' => [
                        'Authorization' => 'Bearer '.env('PAYSTACK_SECRET_KEY'),
                        'Accept' => 'application/json',
                    ],
                ]);

                $banks = json_decode($response->getBody(), true);

            } catch (\Exception $e) {

                return redirect('admin/estate')->with('error', $e->getMessage());

            }

            $data['org'] = Estate::where('id', $request->id)->first();

            if (! isset($data['org'])) {
                return redirect(url('admin/estate'))->with('error', 'Estate Not Found');
            }

            $data['paystackbank'] = $banks;

            $data['tar'] = Tariff::where('estate_id', $request->id)->first();
            // $data['utl'] = Utility::where('estate_id', $request->id)->first() ?? null;
            $data['total_utility'] = Utility::where('estate_id', $request->id)->serviceCharge()->sum('amount');
            $data['utility'] = Utility::where('estate_id', $request->id)->whereNull('user_id')->get() ?? null;
            $data['service_charges'] = Utility::where('estate_id', $request->id)->serviceCharge()->get();
            $data['debt_utilities'] = Utility::where('estate_id', $request->id)->debt()->whereNull('user_id')->get();
            $data['total_meters'] = Meter::where('estate_id', $request->id)->count() ?? null;
            $data['customers'] = User::where('estate_id', $request->id)->count() ?? null;
            $data['estate_features'] = ModFeature::query()
                ->leftJoin('estate_mod_features', function ($join) use ($data) {
                    $join->on('mod_features.id', '=', 'estate_mod_features.mod_feature_id')
                        ->where('estate_mod_features.estate_id', $data['org']->id);
                })
                ->select([
                    'mod_features.title',
                    'mod_features.slug',
                    DB::raw('COALESCE(estate_mod_features.status, mod_features.status) as status'),
                ])
                ->get();

            $data['marketers'] = Marketer::orderBy('first_name')->orderBy('last_name')->get();

        } elseif (Auth::user()->role == 1) {

        } elseif (Auth::user()->role == 2) {

        } elseif (Auth::user()->role == 3) {

            $data['org'] = Estate::where('id', Auth::user()->estate_id)->first();
            $data['tar'] = Tariff::where('estate_id', Auth::user()->estate_id)->first();
            $data['utl'] = Utility::where('estate_id', Auth::user()->estate_id)->serviceCharge()->first() ?? null;
            $data['total_utility'] = Utility::where('estate_id', Auth::user()->estate_id)->serviceCharge()->sum('amount');

            $data['utility'] = Utility::where('estate_id', Auth::user()->estate_id)->with('user')->get() ?? null;
            $data['service_charges'] = Utility::where('estate_id', Auth::user()->estate_id)->serviceCharge()->get();
            $data['debt_utilities'] = Utility::where('estate_id', Auth::user()->estate_id)->debt()->whereNull('user_id')->get();

        } elseif (Auth::user()->role == 4) {

        } elseif (Auth::user()->role == 5) {

        } else {

        }

        if (! empty($data['org'])) {
            Audit::action('estate.viewed', $data['org']);
        }

        return view('admin/estate/view', $data);
    }

    public function estate_update(request $request)
    {

        if ($request->charge_fee_flat != null && $request->charge_fee_precent != null) {
            return back()->with('error', 'Enter only one charge fee');
        }

        $request->validate([
            'marketer_id' => 'nullable|integer|exists:marketers,id',
            'access_token_ttl' => 'nullable|integer|min:1',
        ]);

        $auth_user = Auth::user();
        $estate = Estate::firstWhere('id', $request->id);
        $old_data = $estate ? clone $estate : null;

        if (! $old_data) {
            return back()->with('error', 'Error: Invalid estate_id');
        }

        $old_marketer_id = $estate->marketer_id;

        $bank_id = $old_data->bank_id;
        if ($request->filled('bank')) {
            $bank = (new \App\Services\BankService())->findOrCreateFromCode(
                $request->bank,
                $request->only(['bank_name', 'bank_slug']) + ['paystack_code' => $request->bank_paystack_code ?? $request->bank]
            );
            $bank_id = $bank->id ?? null;
        }

        $estate->update([
            'title' => $request->input('title', $estate->title),
            'status' => $request->input('status', $estate->status),
            'state' => $request->input('state', $estate->state),
            'city' => $request->input('city', $estate->city),
            'lga' => $request->input('lga', $estate->lga),
            'ptype' => $request->input('ptype', $estate->ptype),
            'paystack_subaccount' => $request->input('paystack_subaccount', $estate->paystack_subaccount),
            'flutterwave_subaccount' => $request->input('flutterwave_subaccount', $estate->flutterwave_subaccount),
            'account_no' => $request->input('account_no', $estate->account_no),
            'bank' => $request->input('bank', $estate->bank),
            'account_name' => $request->input('account_name', $estate->account_name),
            'bank_id' => $bank_id,
            'charge_fee_flat' => $request->input('charge_fee_flat', $estate->charge_fee_flat),
            'charge_fee_precent' => $request->input('charge_fee_precent', $estate->charge_fee_precent),
            'pos_tariff_id' => $request->input('pos_tariff_id', $estate->pos_tariff_id),
            'serial_no' => $request->input('serial_no', $estate->serial_no),
            'admin_fee' => $request->input('estate_admin_fee', $estate->admin_fee),
            'estate_meter_vending_type' => $request->input('estate_meter_vending_type', $estate->estate_meter_vending_type),
            'access_token_ttl' => $request->filled('access_token_ttl') ? (int) $request->access_token_ttl : $estate->access_token_ttl,
            'marketer_id' => $request->has('marketer_id') ? ($request->marketer_id ?: null) : $estate->marketer_id,
        ]);

        $this->refreshMarketerEstateCount($old_marketer_id);
        $this->refreshMarketerEstateCount($estate->marketer_id);

        Logger::info("User {$auth_user->id}  updates estate info", [
            'old_data' => $old_data,
            'new_data' => Estate::firstWhere('id', $request->id),
        ]);

        Audit::action('estate.updated', $estate);

        $redirectTo = $auth_user->isEstateAdmin() ? 'admin/settings' : 'admin/estate';

        return redirect($redirectTo)->with('message', 'Estate updated successfully');
    }

    public function estate_delete(request $request)
    {
        $estate = Estate::find($request->id);

        if ($estate) {
            $marketer_id = $estate->marketer_id;
            $estate->delete();
            $this->refreshMarketerEstateCount($marketer_id);
            Audit::action('estate.deleted', $estate);
        }

        return redirect('admin/estate')->with('message', 'Estate deleted successfully');
    }

    private function refreshMarketerEstateCount(?int $marketerId): void
    {
        if (! $marketerId) {
            return;
        }

        $marketer = Marketer::find($marketerId);

        if ($marketer) {
            $marketer->update(['no_of_estate' => $marketer->estates()->count()]);
        }
    }

    public function estate_update_tariff(request $request)
    {
        $estate = Estate::find($request->id);

        Tariff::where('estate_id', $request->id)->update([
            'estate_tariff_cost' => $request->amount,
            'vat' => $request->vat,
            'min_pur' => $request->min_pur,
            'max_pur' => $request->max_pur,

        ]);

        if ($estate) {
            Audit::action('estate.tariff_updated', $estate);
        }

        return back()->with('message', 'Tariff updated successfully');
    }

    public function estate_update_utilities(request $request)
    {
        try {
            $utilitiesData = json_decode($request->input('utilities_data'), true);
            if (! is_array($utilitiesData) || empty($utilitiesData)) {
                return back()->with('error', 'No utility data provided');
            }

            $estate = Estate::find($request->estate_id);

            foreach ($utilitiesData as $index => $utility) {
                $pos = $index + 1;

                if (empty($utility['title'])) {
                    return back()->with('error', "Title is required for utility at position {$pos}");
                }
                if (empty($utility['amount'])) {
                    return back()->with('error', "Amount is required for utility at position {$pos}");
                }

                $type = $utility['type'] ?? 'service_charge';

                if ($type === 'service_charge' && empty($utility['duration'])) {
                    return back()->with('error', 'Duration is required for service charge utilities');
                }

                if ($type === 'debt') {
                    if (empty($utility['start_date'])) {
                        return back()->with('error', 'Start date is required for debt utilities');
                    }
                    if (empty($utility['mode_of_payment'])) {
                        return back()->with('error', 'Mode of payment is required for debt utilities');
                    }
                    if (($utility['mode_of_payment'] ?? null) === 'percentage_payment' && empty($utility['percent_payment'])) {
                        return back()->with('error', '% Payment is required when mode is percentage payment');
                    }
                    if (($utility['mode_of_payment'] ?? null) === 'monthly_payment' && empty($utility['payment_months'])) {
                        return back()->with('error', 'Number of months is required when mode is monthly payment');
                    }
                }

                $monthlyEndDate = null;
                if (($utility['mode_of_payment'] ?? null) === 'monthly_payment' && ! empty($utility['start_date']) && ! empty($utility['payment_months'])) {
                    $monthlyEndDate = \Carbon\Carbon::parse($utility['start_date'])->addMonths((int) $utility['payment_months'])->toDateString();
                }

                $startDate = \Carbon\Carbon::parse($utility['start_date'] ?? now());
                // dd($utility);

                Utility::create([
                    'title' => $utility['title'],
                    'amount' => $utility['amount'],
                    'duration' => $utility['duration'] ?? null,
                    'estate_id' => $request->estate_id,
                    'type' => $type,
                    'start_date' => $utility['start_date'] ?? null,
                    'mode_of_payment' => $utility['mode_of_payment'] ?? null,
                    'activated' => ! $startDate->isFuture(),
                    'operator_id' => auth()->id(),
                    // 'percent_payment' => $utility['percent_payment'] ?? null,
                    // 'payment_months' => $utility['payment_months'] ?? null,
                    'monthly_end_date' => $monthlyEndDate,
                ]);
            }

            $utility_amount = Utility::where('estate_id', $request->estate_id)->serviceCharge()->sum('amount');
            Estate::where('id', $request->estate_id)->update(['total_utility_amount' => $utility_amount]);

            if ($estate) {
                Audit::action('estate.utilities_updated', $estate);
            }

            return back()->with('message', 'Utilities Saved successfully');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function update_duration(request $request)
    {

        $estate = Estate::find($request->id);

        if ($estate) {
            $estate->update([
                'duration' => $request->duration,
            ]);

            Audit::action('estate.duration_updated', $estate, ['duration' => $request->duration]);
        }

        return redirect()->back()->with('success', 'Duration updated successfully');

    }

    public function estate_deactivate(request $request)
    {

        $estate = Estate::find($request->id);

        if ($estate) {
            $estate->update(['status' => 0]);
            Audit::action('estate.deactivated', $estate);
        }

        return back()->with('message', 'Estate Deactivated successfully');

    }

    public function estate_activate(request $request)
    {

        $estate = Estate::find($request->id);

        if ($estate) {
            $estate->update(['status' => 2]);
            Audit::action('estate.activated', $estate);
        }

        return back()->with('message', 'Estate Activated successfully');

    }

    public function estate_feature_update(Request $request)
    {
        $estateId = $request->input('id');
        $estate = Estate::find($estateId);
        $features = ModFeature::all();

        foreach ($features as $feature) {
            $slug = $feature->slug;
            if ($request->has($slug)) {
                $status = $request->input($slug);
                EstateModFeature::updateOrCreate(
                    [
                        'estate_id' => $estateId,
                        'mod_feature_id' => $feature->id,
                    ],
                    ['status' => $status]
                );
            }
        }

        if ($estate) {
            Audit::action('estate.features_updated', $estate);
        }

        return back()->with('message', 'Features updated successfully');
    }

    public function feature_update(Request $request)
    {
        $features = ModFeature::all();

        foreach ($features as $feature) {
            $slug = $feature->slug;
            if ($request->has($slug)) {
                $status = $request->input($slug);
                ModFeature::where('id', $feature->id)->update(['status' => $status]);
            }
        }

        $feature = ModFeature::first();

        if ($feature) {
            Audit::action('feature.updated', $feature, ['section' => 'estate_features']);
        }

        return back()->with('message', 'Features updated successfully');
    }

    public function customer_store_utility(Request $request)
    {
        try {
            if (empty($request->title)) {
                return back()->with('error', 'Title is required');
            }
            if (empty($request->amount)) {
                return back()->with('error', 'Amount is required');
            }

            $type = $request->type ?? 'debt';

            if ($type === 'service_charge') {
                if (empty($request->duration)) {
                    return back()->with('error', 'Duration is required for service charge utilities');
                }
            } elseif ($type === 'debt') {
                if (empty($request->start_date)) {
                    return back()->with('error', 'Start date is required for debt utilities');
                }
                if (empty($request->mode_of_payment)) {
                    return back()->with('error', 'Mode of payment is required for debt utilities');
                }
                if ($request->mode_of_payment === 'percentage_payment' && empty($request->percent_payment)) {
                    return back()->with('error', '% Payment is required when mode is percentage payment');
                }
                if ($request->mode_of_payment === 'monthly_payment' && empty($request->payment_months)) {
                    return back()->with('error', 'Number of months is required when mode is monthly payment');
                }
            }

            $monthlyEndDate = null;
            if ($type === 'debt' && $request->mode_of_payment === 'monthly_payment' && $request->start_date && $request->payment_months) {
                $monthlyEndDate = \Carbon\Carbon::parse($request->start_date)->addMonths((int) $request->payment_months)->toDateString();
            }

            $startDate = $type === 'debt' ? \Carbon\Carbon::parse($request->start_date) : now();

            $utility = Utility::create([
                'user_id' => $request->user_id,
                'estate_id' => $request->estate_id,
                'type' => $type,
                'title' => $request->title,
                'amount' => $request->amount,
                'duration' => $type === 'service_charge' ? $request->duration : null,
                'start_date' => $type === 'debt' ? $request->start_date : null,
                'mode_of_payment' => $type === 'debt' ? $request->mode_of_payment : null,
                'activated' => ! $startDate->isFuture(),
                'operator_id' => auth()->id(),
                'percent_payment' => $request->percent_payment,
                'payment_months' => $request->payment_months,
                'monthly_end_date' => $monthlyEndDate,
            ]);

            Audit::action('utility.created', $utility);

            return back()->with('message', 'Customer Utility Saved successfully');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
