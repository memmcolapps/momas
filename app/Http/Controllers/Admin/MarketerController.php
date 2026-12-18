<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\Marketer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MarketerController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        $query = Marketer::query()->withCount('estates')->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', '%'.$search.'%')
                    ->orWhere('last_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        $data['marketer_list'] = $query->paginate(20)->withQueryString();
        $data['marketer_count'] = Marketer::count();

        return view('admin/marketer/index', $data);
    }

    public function create()
    {
        $this->ensureSuperAdmin();

        return view('admin/marketer/create');
    }

    public function store(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:marketers,email',
            'phone' => 'nullable|string|max:20',
        ]);

        $validated['no_of_estate'] = 0;

        Marketer::create($validated);

        return redirect('admin/marketer')->with('message', 'Marketer created successfully');
    }

    public function fetch(Request $request)
    {
        $this->ensureSuperAdmin();

        $request->validate([
            'id' => 'required|integer|exists:marketers,id',
        ]);

        $marketer = Marketer::with(['estates' => fn ($query) => $query->orderBy('title')])
            ->findOrFail($request->id);

        $data['marketer'] = $marketer;
        $data['available_estates'] = Estate::whereNull('marketer_id')
            ->orderBy('title')
            ->get();

        return view('admin/marketer/view', $data);
    }

    public function update(Request $request)
    {
        $this->ensureSuperAdmin();

        $request->validate([
            'id' => 'required|integer|exists:marketers,id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('marketers', 'email')->ignore($request->id),
            ],
            'phone' => 'nullable|string|max:20',
        ]);

        $marketer = Marketer::findOrFail($request->id);
        $marketer->update($request->only(['first_name', 'last_name', 'email', 'phone']));

        return redirect('admin/view-marketer?id='.$marketer->id)
            ->with('message', 'Marketer updated successfully');
    }

    public function delete(Request $request)
    {
        $this->ensureSuperAdmin();

        $request->validate([
            'id' => 'required|integer|exists:marketers,id',
        ]);

        Marketer::whereKey($request->id)->delete();

        return redirect('admin/marketer')->with('message', 'Marketer deleted successfully');
    }

    public function attachToEstate(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'marketer_id' => 'required|integer|exists:marketers,id',
            'estate_id' => 'required|integer|exists:estates,id',
        ]);

        $marketer = Marketer::findOrFail($validated['marketer_id']);
        $estate = Estate::findOrFail($validated['estate_id']);

        if ($estate->marketer_id && (int) $estate->marketer_id !== (int) $marketer->id) {
            return redirect('admin/view-marketer?id='.$marketer->id)
                ->with('error', 'This estate is already attached to another marketer. Detach it first.');
        }

        $estate->update(['marketer_id' => $marketer->id]);
        $this->refreshEstateCount($marketer);

        return redirect('admin/view-marketer?id='.$marketer->id)
            ->with('message', 'Estate attached successfully');
    }

    public function detachFromEstate(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'marketer_id' => 'required|integer|exists:marketers,id',
            'estate_id' => 'required|integer|exists:estates,id',
        ]);

        $marketer = Marketer::findOrFail($validated['marketer_id']);
        $estate = Estate::findOrFail($validated['estate_id']);

        if ((int) $estate->marketer_id !== (int) $marketer->id) {
            return redirect('admin/view-marketer?id='.$marketer->id)
                ->with('error', 'This estate is not attached to this marketer.');
        }

        $estate->update(['marketer_id' => null]);
        $this->refreshEstateCount($marketer);

        return redirect('admin/view-marketer?id='.$marketer->id)
            ->with('message', 'Estate detached successfully');
    }

    private function refreshEstateCount(Marketer $marketer): void
    {
        $marketer->update(['no_of_estate' => $marketer->estates()->count()]);
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless(
            Auth::check() && Auth::user()->isSuperAdmin(),
            403,
            'Only super admins can manage marketers.'
        );
    }
}
