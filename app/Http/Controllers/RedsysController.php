<?php

namespace App\Http\Controllers;

use App\Classes\emtSign;
use App\Events\BillingCodePayed;
use App\Models\Log;
use App\Models\TownHallsUrl;
use App\Models\TreasuryBillingCode;
use App\Models\TreasuryTpvControl;
use Illuminate\Http\Request;
use Ssheduardo\Redsys\Facades\Redsys;

class RedsysController extends Controller
{
    public function paymentWH(Request $request)
    {
        $url = parse_url(app('request')->fullUrl());
        $townhall_url = TownHallsUrl::where('url', parse_url($url['host']))->get()->first();
        $townhall = $townhall_url->townhall;
        session(['townhall' => $townhall_url->townhall]);

        $key = $townhall->tpv_secret;
        $parameters = Redsys::getMerchantParameters($request->input('Ds_MerchantParameters'));
        $DsResponse = $parameters['Ds_Response'] * 1;

        Log::doLog(__METHOD__, [
            'request' => $request->all(),
            'parameters' => $parameters,
        ]);

        if (Redsys::check($key, $request->input()) && $DsResponse <= 99) {
            $code = substr($parameters['Ds_Order'], 0, -3);
            $payment = TreasuryBillingCode::emtGet(
                filters: [
                    'townhalls_id' => $townhall->id,
                    'code' => $code,
                ]
            );
            if ($payment) {
                $payment->states_id = config('states.payed');
                $payment->payment_date = today();
                $payment->payment_data = 'Aut. TPVi: '.$parameters['Ds_AuthorisationCode'];
                $payment->save();
            }
            if ($request->input('mg_model') && $request->input('mg_id') && $request->input('mg_token')) {
                if (emtSign::hasValidSignature($request->input('mg_model').$request->input('mg_id'), $request->input('mg_token'), $townhall->tpv_secret)) {
                    event(new BillingCodePayed($request->input('mg_model'), $request->input('mg_id'), 'Aut. TPVi: '.$parameters['Ds_AuthorisationCode']));
                }
            }
            $control = new TreasuryTpvControl;
            $control->townhalls_id = $townhall->id;
            $control->code = $code;
            $control->type = 'TPV';
            $control->amount = $parameters['Ds_Amount'] / 100;
            $control->model = $payment->model ?? $request->input('mg_model') ?? '';
            $control->autorization = $parameters['Ds_AuthorisationCode'];
            $control->order = '';
            $control->data = json_encode($parameters);
            $control->save();
        }

        http_response_code(200);
    }
}
