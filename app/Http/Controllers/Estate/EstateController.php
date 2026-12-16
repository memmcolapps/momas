<?php

namespace App\Http\Controllers\Estate;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\Meter;
use App\Models\Token;
use App\Models\User;
use App\Services\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EstateController extends Controller
{

    public function get_estate(){

        $data = Estate::where('status', 2)->get()->makeHidden(['created_at','updated_at']);
        return response()->json([
            'status' => true,
            'data' => $data
        ]);


    }


    public function estate_token(request $request){



        $user_id = Auth::id();
        $visitor = $request->qty;
        $email = $request->email;
        $can_send = $request->can_send_mail;
        $estate_id = Auth::user()->estate_id;
        $estate = Estate::firstWhere('id', $estate_id);
        $ttl = $estate->access_token_ttl ?? 24;

        $request->validate([
            'expires_at' => 'nullable|date',
        ]);

        $expires_at = $request->filled('expires_at')
            ? Carbon::parse($request->expires_at)
            : Carbon::now()->addHours($ttl);
        $valid_date = $expires_at;

        $tok = (string) generate_token($user_id, $visitor, $email, $valid_date, $estate_id, $expires_at);

        $createdToken = Token::where('token', $tok)->where('user_id', $user_id)->latest('id')->first();
        if ($createdToken) {
            Audit::action('access_token.created', $createdToken);
        }

        if($can_send == 1){

            $request->validate([
                'email' => 'required|email'
            ], [
                'email.required' => 'The email field is required.',
                'email.email' => 'Enter a valid email address.',
            ]);


            $usr = User::where('id', Auth::id())->first();
            $token_code = $tok;
            $estate_title = $estate->title ?? null;
            $send = send_token_email($email, $token_code, $estate_title, $valid_date);
            $data['token'] = $send;
            $data['name'] = $usr->first_name." ".$usr->last_name;
            $data['address'] = $usr->address." ".$usr->city." ".$usr->state;
            $data['service'] = "Access token";
            if($send == 0 ){
               return response()->json([
                   'status' => true,
                   'data' => $data,
                   'message' => "token Created Successfully, token sent to visitor"
               ]);
           }
        }

        $usr = User::where('id', Auth::id())->first();
        $data['token'] = $tok;
        $data['name'] = $usr->first_name." ".$usr->last_name;
        $data['address'] = $usr->address." ".$usr->city." ".$usr->state;
        $data['service'] = "Access token";


        return response()->json([
            'status' => true,
            'data' => $data,
            'message' => "token Created Successfully"
        ]);


    }



    public function approve_token(request $request){

        $token = Token::where('id', $request->token_id)->first();
        $ck = $token->status ?? null;
        if($ck == "2"){
            return response()->json([
                'status' => false,
                'message' => "token has already been validated"
            ]);
        }else{

            if ($token) {
                $token->update(['status' => "2"]);
                Audit::action('access_token.activated', $token);
            }

            return response()->json([
                'status' => true,
                'message' => "token Successfully Validated"
            ]);

        }

    }


    public function token_list(request $request){

        $list = Token::latest()->where('estate_id', Auth::user()->estate_id)->where('status', 0)->take('50')->get() ?? null;

        if ($list && $list->isNotEmpty()) {
            Audit::action('access_token.viewed', $list->first(), [
                'count' => $list->count(),
                'estate_id' => Auth::user()->estate_id,
            ]);
        }

        return response()->json([
            'status' => true,
            'data' =>$list
        ]);


    }


    public function disapprove_token(request $request){

        $token = Token::where('id', $request->token_id)->first();

        if ($token) {
            $token->update(['status' => 3]);
            Audit::action('access_token.deactivated', $token);
        }

        return response()->json([
            'status' => true,
            'message' => "token Successfully Disapproved"
        ]);


    }


    public function delete_token(request $request){

        $token = Token::where('id', $request->token_id)->first();

        if ($token) {
            $token->delete();
            Audit::action('access_token.revoked', $token);
        }

        return response()->json([
            'status' => true,
            'message' => "token Successfully Deleted"
        ]);


    }


    public function set_default_estate(request $request){


        $estate = Estate::where('id', $request->estate_id)->first();
        $name = $estate->title ?? null;
        User::where('id', Auth::id())->update([
            'estate_id' => $request->estate_id,
            'address' => $request->address,
            'hno' => $request->hno,
            'estate_name' => $name,


        ]);

        if ($estate) {
            Audit::action('estate.default_set', $estate);
        }

        return response()->json([
            'status' => true,
            'message' => "Default Address Set successfully"
        ]);


    }


    public function estate_deactivate(request $request)
    {

        $estate = Estate::find($request->id);

        if ($estate) {
            $estate->update(['status' => 0]);
            Audit::action('estate.deactivated', $estate);
        }

        return back()->with('message', "Estate Deactivated successfully");


    }


    public function estate_activate(request $request)
    {

        $estate = Estate::find($request->id);

        if ($estate) {
            $estate->update(['status' => 2]);
            Audit::action('estate.activated', $estate);
        }

        return back()->with('message', "Estate Activated successfully");


    }





}
