<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\UtilitiesPayment;
use App\Services\UtilityManagementService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    

    public function balance(request $request){

        $user = user();
        $unit = 944663746655;
        $estateId = $user->estate_id;

        $totalArrears = 0;
        $totalDebt = 0;

        if ($estateId) {
            $totalArrears = round((float) UtilitiesPayment::where('user_id', $user->id)
                ->where('estate_id', $estateId)
                ->where('type', 'utilities')
                ->where('status', '!=', 2)
                ->sum('amount'), 2);

            $totalDebt = round((float) (app(UtilityManagementService::class)
                ->calculateUserOwedUtility((int) $user->id, (int) $estateId)['total_owed'] ?? 0), 2);
        }


        return response()->json([

            'status' => true,
            'main_wallet' => $user->main_wallet,
            'unit' => $unit,
            'total_arrears' => $totalArrears,
            'total_debt' => $totalDebt

        ], 200);


    }

}
