<?php

namespace App\Classes;

use App\Models\TreasuryTpvControl;
use Exception;
use Illuminate\Support\Facades\Http;
use SoapClient;
use SoapParam;
use Ssheduardo\Redsys\Facades\Redsys as LaravelRedsys;
use stdClass;
use Illuminate\Support\Str;

class Redsys
{

    public static function getForm($townhall, $id, $amount, $url, $model='', $models_id=0, $product='Tasa')
    {
        $form = null;
        try{
            if ($id) {
                LaravelRedsys::setAmount($amount);
                LaravelRedsys::setOrder($id.sprintf('%03d',time()%1000));
                LaravelRedsys::setMerchantcode($townhall->tpv_id);
                LaravelRedsys::setCurrency('978');
                LaravelRedsys::setTransactiontype('0');
                LaravelRedsys::setTerminal('1');
                LaravelRedsys::setMethod('T'); //Solo pago con tarjeta, no mostramos iupay
                if (!empty($model) && !empty($models_id)) {
                    LaravelRedsys::setNotification(route('redsys.wh',
                        ['mg_model' => $model, 'mg_id' => $models_id, 'mg_token' => emtSign::sign($model.$models_id, session('townhall')->tpv_secret)])); //Url de notificacion
                } else {
                    LaravelRedsys::setNotification(route('redsys.wh')); //Url de notificacion
                }
                LaravelRedsys::setUrlOk($url); //Url OK
                LaravelRedsys::setUrlKo($url); //Url KO
                LaravelRedsys::setVersion('HMAC_SHA256_V1');
                LaravelRedsys::setTradeName($townhall->name);
                LaravelRedsys::setTitular($townhall->name);
                LaravelRedsys::setProductDescription($product);
                LaravelRedsys::setEnviroment(config('redsys.environment')); //Entorno

                $signature = LaravelRedsys::generateMerchantSignature($townhall->tpv_secret);
                LaravelRedsys::setMerchantSignature($signature);

                LaravelRedsys::setAttributesSubmit(
                    'btn_redsys_submit',
                    'btn_redsys_submit',
                    __('treasury.button_pay'),
                    '',     // CSS Style
                    'button'      // CSS Class
                );
                $form = LaravelRedsys::createForm();
            } else {
                $form = "No existe el registro indicado";
            }

        }
        catch(Exception $e){
            $form = $e->getMessage();
        }
        return $form;
    }
    public static function getTPVPCInfo($townhall, $from_date, $to_date, $page = 1)
    {

        $url = 'https://tpvpc.redsys.es/TPV_PC/wsdl/SerClsConsultasSOAPv2d0.wsdl';

        $client = new SoapClient($url, ["trace" => 1, "exception" => 0]);

        $from_date_str = $from_date->format('Y-m-d-H.i.s');
        $to_date_str = $to_date->format('Y-m-d-H.i.s');
        $vendor_id = $townhall->tpvpc_id;
        $timestamp = date('Ymd His');
        $hash = hash('sha256', '01'.$from_date_str.$to_date_str.$vendor_id.$timestamp.$townhall->tpvpc_secret);

        $query = '<Consultas version="2.2">
                        <consulta>
                            <operacion>
                                <terminal>01</terminal>
                                <fechaInicio>'.$from_date_str.'</fechaInicio>
                                <fechaFin>'.$to_date_str.'</fechaFin>
                            </operacion>
                            <numpagina>'.($page > 1 ? ($page -1) : 0) .'</numpagina>
                            <comercio>'.$vendor_id.'</comercio>
                            <timestamp>'.$timestamp.'</timestamp>
                            <firma>'.$hash.'</firma>
                        </consulta>
                    </Consultas>';

        $search_query = new stdClass();
        $search_query->xmlEntrada = $query;

        $result = $client->__soapCall("trataPeticionConsulta", [$search_query]);

        // dd($result->trataPeticionConsultaReturn);

        $xml = simplexml_load_string($result->trataPeticionConsultaReturn);
        // dd($xml);
        $json = json_encode($xml->resultadoConsulta);
        $result = json_decode($json,TRUE);

        return $result;

    }
    public static function doRefund($tpv_id, $amount = 0)
    {
        $payment = TreasuryTpvControl::find($tpv_id);
        if (empty($payment)) {
            return [
                'error' => 'INVALID_PAYMENT',
                'description' => 'El pago indicado no existe'
            ];
        }
        if ($payment->returned_amount + $amount > $payment->amount) {
            return [
                'error' => 'INVALID_AMOUNT',
                'description' => 'El importe de la devolución es superior al importe pendiente'
            ];
        }

        $is_total_return = (empty($amount) || $payment->returned_amount + $amount == $payment->amount) ? true : false;
        $amount_to_return = ($amount > 0) ? $amount : $payment->amount - $payment->returned_amount;

        LaravelRedsys::setAmount($amount_to_return);
        LaravelRedsys::setOrder($payment->order);
        LaravelRedsys::setMerchantcode(env('REDSYS_'.strtoupper(env('REDSYS_ENVIRONMENT', 'test')).'_MERCHANT_CODE'));
        LaravelRedsys::setCurrency('978');
        LaravelRedsys::setTransactiontype('3');
        LaravelRedsys::setTerminal(env('REDSYS_'.strtoupper(env('REDSYS_ENVIRONMENT', 'test')).'_TERMINAL_CODE'));

        $env = 'rest' . Str::ucfirst(strtolower(env('REDSYS_ENVIRONMENT', 'test')));

        LaravelRedsys::setEnviroment($env);
        $signature = LaravelRedsys::generateMerchantSignature(env('REDSYS_'.strtoupper(env('REDSYS_ENVIRONMENT', 'test')).'_KEY'));
        LaravelRedsys::setMerchantSignature($signature);

        // dd(LaravelRedsys::getParameters());
        $result = LaravelRedsys::send();
        $data = json_decode($result, true);
        // dd($data);
        if (isset($data['Ds_MerchantParameters'])) {
            $parameters = LaravelRedsys::getMerchantParameters($data['Ds_MerchantParameters']);
            if (empty($payment->data)) {
                $data = [];
            } else {
                $data = $payment->data;
            }
            $data[] = $parameters;
            $payment->data = $data;
            if (isset($parameters['Ds_Response']) && $parameters['Ds_Response']=='0900') {
                //$payment->state_id = config('constants.states.refunded');

            }
            $payment->save();
        } else {
            $parameters = $data;
        }
        return $parameters;
    }
}
