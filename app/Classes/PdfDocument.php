<?php
namespace App\Classes;

use App\Classes\PdfFile;
use App\Models\Show;
use App\Models\ShowsTicket;
use App\Models\SportsEvent;
use App\Models\SportsInstallationsReservation;
use App\Models\SportsEventsRegistration;
use App\Models\SportsEventsRegistrationsPayment;
use App\Models\SportsInstallation;
use App\Models\Event;
use App\Models\EventsRegistration;
use App\Models\EventsRegistrationsPayment;
use App\Models\SportsInstallationsPass;
use App\Models\Template;
use App\Models\TownHall;
use App\Models\TreasuryBanksAccount;
use App\Models\TreasuryBillingCode;
use App\Models\TreasuryLiquidation;
use App\Models\TreasuryVaLiquidation;
use Carbon\Carbon;

class PdfDocument
{
    function generateSportsEventsRegistration($model_id)
    {
        $registration = SportsEventsRegistration::emtGet($model_id);
        $event = SportsEvent::emtGet($registration->events_id);
        $townhall = TownHall::emtGet($event->townhalls_id);
        $payments = $registration->sports_events_registrations_payments;
        $payment = null;
        foreach ($payments as $pay) {
            if ($pay->sports_events_payment->types_id == config('constants.sports_events_payments_types.inscription')) {
                $payment = $pay;
            }
        }
        $ractivities = $registration->sports_events_registrations_activities;
        $activities = '';
        foreach ($ractivities as $activity) {
            $activities .= $activity->sports_events_activity->name.'<br>';
        }

        $pdf = new PdfFile();
        $pdf->file_name = 'inscripcion';
        $pdf->multi_record = true;
        $template = Template::emtGet($event->inscr_templates_id);
        $pdf->templates[0] = $template->content;
        if ($event->bonus_templates_id) {
            $template = Template::emtGet($event->bonus_templates_id);
            $pdf->templates[1] = $template->content;
        }
        if ($event->third_templates_id) {
            $template = Template::emtGet($event->third_templates_id);
            $pdf->templates[2] = $template->content;
        }
        $html_accounts = view('documents.banks_accounts',[
            'css_style' => 'font-size: 10px;',
            'css_classes' => 'tbl-with-border',
            'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                'townhalls_id' => $townhall->id,
                'public' => 1,
            ]),
        ])->render();
        $pdf->records[] = [
            0 => [
                "[NOM_EVENTO]" => $event->name,
                "[LIQUIDACION]" => $registration->created_at->format("Y")."/".$registration->id,
                "[FECHA_EMISION]" => date("d/m/Y"),
                "[CIF_EMISOR]" => $townhall->vat,
                "[CODCOBRO]" => $payment->treasury_billing_code->code??'',
                "[NOMBRE]" => $registration->name,
                "[APELLIDOS]" => $registration->surname,
                "[DIRECCION]" => $registration->address,
                "[POBLACION]" => $registration->town,
                "[COD_POSTAL]" => $registration->zip,
                "[DNI_NIE]" => $registration->vat,
                "[NOMBRE_TUTOR]" => $registration->tutor_name,
                "[DNI_NIE_TUTOR]" => $registration->tutor_vat,
                "[TELEFONO]" => $registration->phone,
                "[EMAIL]" => $registration->email,
                "[CCIBAN]" => $registration->iban,
                "[OBSERVACIONES]" => $registration->observations,
                "[INFO_ADICIONAL]" => str_replace('[CUENTAS]', $html_accounts, $event->information),
                "[FECHA_NACIMIENTO]" => $registration->birthday->format("d/m/Y"),
                "[MUNICIPIO]" => $townhall->town,
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[FECHA]" => $registration->created_at->format("j")." de ".$registration->created_at->locale(app()->getLocale())->monthName." de ".$registration->created_at->format("Y"),
                "[ESTADOPAGO]" => ($payment && $payment->treasury_billing_code && $payment->treasury_billing_code->states_id==config('states.payed')) ?
                    $payment->treasury_billing_code->state->description.': '.decimal2string($payment->treasury_billing_code->amount)."€" :
                    (($payment && $payment->treasury_billing_code) ? $payment->treasury_billing_code->state->description : ""),
                "[DATOSPAGO]" => ($payment && $payment->treasury_billing_code && $payment->treasury_billing_code->states_id==config('states.payed')) ?
                    $payment->treasury_billing_code->payment_data : "",
                "[ACTIVIDADES]" => $activities,
            ],
            1 => ($event->bonus_templates_id) ? [
                "[NOM_EVENTO]" => $event->name,
                "[NOMBRE]" => $registration->name,
                "[APELLIDOS]" => $registration->surname,
                "[DIRECCION]" => $registration->address,
                "[POBLACION]" => $registration->town,
                "[COD_POSTAL]" => $registration->zip,
                "[TELEFONO]" => $registration->phone,
                "[EMAIL]" => $registration->email,
                "[NOMBRE_TUTOR]" => $registration->tutor_name,
                "[DNI_NIE_TUTOR]" => $registration->tutor_vat,
                "[CCIBAN]" => ($registration->iban),
                "[MUNICIPIO]" => $townhall->town,
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[FECHA]" => $registration->created_at->format("j")." de ".$registration->created_at->locale(app()->getLocale())->monthName." de ".$registration->created_at->format("Y"),
            ] : null,
            2 => ($event->third_templates_id) ? [
                "[NOM_EVENTO]" => $event->name,
                "[NOMBRE]" => $registration->name,
                "[APELLIDOS]" => $registration->surname,
                "[DIRECCION]" => $registration->address,
                "[POBLACION]" => $registration->town,
                "[COD_POSTAL]" => $registration->zip,
                "[DNI_NIE]" => $registration->vat,
                "[NOMBRE_TUTOR]" => $registration->tutor_name,
                "[DNI_NIE_TUTOR]" => $registration->tutor_vat,
                "[TELEFONO]" => $registration->phone,
                "[EMAIL]" => $registration->email,
                "[CCIBAN]" => ($registration->iban),
                "[MUNICIPIO]" => $townhall->town,
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[FECHA]" => $registration->created_at->format("j")." de ".$registration->created_at->locale(app()->getLocale())->monthName." de ".$registration->created_at->format("Y"),
            ] : null,
        ];
        $content = $pdf->generateFromTemplate('', false);
        return [
            'content' => $content,
            'filename' => $pdf->getFileName(),
        ];

    }
    function generateSportsEventsRegistrationBibNumbers($models_ids)
    {
        $registrations = SportsEventsRegistration::emtGet(0,-1,['sports_events_registrations.surname' => 'asc'],[
            'townhalls_id' => session('townhall')->id,
            'registrations_ids' => $models_ids,
        ]);
        if (length($registrations)>0) {
            $registration = $registrations->first();
            $event = $registration->sports_event;
            // $event = SportsEvent::emtGet($registration->sports_event->id);
            if ($event->dorsal_templates_id) {
                $pdf = new PdfFile();
                $pdf->file_name = 'dorsales';
                $pdf->multi_record = true;
                $pdf->header_footer = false;
                $pdf->page_2x1 = true;

                $template = Template::emtGet($event->dorsal_templates_id);
                $pdf->templates[0] = $template->content;
                foreach ($registrations as $registration) {
                    foreach ($registration->sports_events_registrations_activities as $activity) {
                        $pdf->records[] = [
                            0 => [
                                "[EVENTO]" => $event->name,
                                "[DORSAL]" => $activity->sequential,
                                "[NOMBRE]" => $registration->name,
                                "[LOGO]" => url("storage/aytos/".session('townhall')->id."/logo_med.png"),
                            ],
                        ];
                    }
                }
                $content = $pdf->generateFromTemplate('', false);
                return [
                    'content' => $content,
                    'filename' => $pdf->getFileName(),
                ];
            } else {
                return null;
            }
        }else {
            return null;
        }
    }
    function generateSportsEventsRegistrationsPayments($models_ids, $multi_record = false)
    {
        $payments = SportsEventsRegistrationsPayment::emtGet(0,-1,['r.surname' => 'asc'],[
            'townhalls_id' => session('townhall')->id,
            'payments_ids' => $models_ids,
        ]);
        $payment = $payments->first();
        $event = $payment->sports_events_registration->sports_event;
        if ($event->payme_templates_id) {
            $template = Template::emtGet($event->payme_templates_id);
            $html_accounts = view('documents.banks_accounts',[
                'css_style' => 'font-size: 10px;',
                'css_classes' => 'tbl-with-border',
                'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                    'townhalls_id' => session('townhall')->id,
                    'public' => 1,
                ]),
            ])->render();
            $pdf = new PdfFile();
            $pdf->file_name = 'carta_pago';
            $pdf->templates[0] = $template->content;
            $pdf->multi_record = $multi_record;

            foreach ($payments as $payment) {
                $pdf->records[] = [
                    0 => [
                        "[EVENTO]" => $event->name,
                        "[CONCEPTO]" => $payment->sports_events_payment->description,
                        "[CODIGO_PAGO]" => $payment->treasury_billing_code->code,
                        "[FECHA_PAGO]" => ($payment->treasury_billing_code->payment_date)?$payment->treasury_billing_code->payment_date->format("d/m/Y"):"",
                        "[FIN_PAGO]" => ($payment->treasury_billing_code->expiration_date)?$payment->treasury_billing_code->expiration_date->format("d/m/Y"):"",
                        "[NIF]" => $payment->treasury_billing_code->vat,
                        "[PROCEDIMIENTO]" => $payment->treasury_billing_code->treasury_procedure->description,
                        "[TERCERO]" => $payment->treasury_billing_code->thirdparty,
                        "[IMPORTE]" => decimal2string($payment->treasury_billing_code->amount)." &euro;",
                        "[DATOS_PAGO]" => $payment->treasury_billing_code->payment_data,
                        "[ESTADO]" => $payment->treasury_billing_code->state->description,
                        "[OBSERVACIONES]" => $payment->treasury_billing_code->observations,
                        "[URL_SAC]" => "https://".(session('townhall')->town_halls_urls[2]->url),
                        "[MUNICIPIO]" => session('townhall')->town,
                        "[FECHA]" => date(config('locale.languages.'.app()->getLocale().'.5')),
                        "[CUENTAS]" => $html_accounts,
                    ],
                ];
            }
            $content = $pdf->generateFromTemplate('', true);
            return [
                'content' => $content,
                'filename' => $pdf->getFileName(),
            ];
        } else {
            return false;
        }
    }
    function generateSportsInstallationsReservation($model_id)
    {
        $reservation = SportsInstallationsReservation::emtGet($model_id);
        $installation = SportsInstallation::emtGet($reservation->sports_installations_resource->sports_installations_resources_group->sports_installation->id);
        $townhall = TownHall::emtGet($installation->townhalls_id);
        if ($reservation->states_id == config('states.pending')) {
            $template = Template::emtGet(session('townhall')->payletter_templates_id);
        } else {
            $template = Template::emtGet($installation->templates_id);
        }
        $pdf = new PdfFile();
        $pdf->file_name = 'justificante';
        $pdf->templates[0] = $template->content;

        if ($reservation->states_id == config('states.pending')) {
            $html_accounts = view('documents.banks_accounts',[
                'css_style' => 'font-size: 10px;',
                'css_classes' => 'tbl-with-border',
                'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                    'townhalls_id' => $installation->townhalls_id,
                    'public' => 1,
                ]),
            ])->render();
            $date = Carbon::now()->locale(app()->getLocale());
            $pdf->records[] = [
                0 => [
                    "[CODIGO_PAGO]" => $reservation->treasury_billing_code->code,
                    "[FECHA_PAGO]" => ($reservation->treasury_billing_code->payment_date)?$reservation->treasury_billing_code->payment_date->format("d/m/Y"):"",
                    "[NIF]" => $reservation->treasury_billing_code->vat,
                    "[PROCEDIMIENTO]" => $reservation->treasury_billing_code->treasury_procedure->description,
                    "[TERCERO]" => $reservation->treasury_billing_code->thirdparty,
                    "[IMPORTE]" => decimal2string($reservation->treasury_billing_code->amount)." &euro;",
                    "[DATOS_PAGO]" => $reservation->treasury_billing_code->payment_data,
                    "[ESTADO]" => $reservation->treasury_billing_code->state->description,
                    "[OBSERVACIONES]" => $reservation->treasury_billing_code->observations,
                    "[URL_SAC]" => "https://".($townhall->town_halls_urls[2]->url),
                    "[MUNICIPIO]" => $townhall->town,
                    "[FECHA]" => $date->isoFormat('LL'),
                    "[CUENTAS]" => $html_accounts,
                ],
            ];
        }
        else {
            $qr_data = $reservation->sports_installations_resource->sports_installations_resources_group->id.','.$reservation->sports_installations_resource->id.','.$reservation->id;
            $pdf->records[] = [
                0 => [
                    "[NOM_INSTALACION]" => $installation->name." (".$installation->address.")",

                    "[LIQUIDACION]" => date("Y")."/".$reservation->id,
                    "[FECHA_EMISION]" => date("d/m/Y"),
                    "[CIF_EMISOR]" => $townhall->vat,
                    "[CODRESERVA]" => $reservation->created_at->format("Y").'R'.sprintf("%05d",$reservation->id%100000),
                    "[NOMBRE]" => $reservation->name,
                    "[TELEFONO]" => $reservation->phone,
                    "[EMAIL]" => $reservation->email,
                    "[GRUPO]" => $reservation->sports_installations_resource->sports_installations_resources_group->name,
                    "[PISTA]" => ($reservation->sports_installations_resource->sports_installations_resources_group->slot<0) ?
                        ' - '.__('sports.tickets').': '.$reservation->tickets.' - '.__('sports.reduced_tickets').': '.$reservation->tickets2 :
                        $reservation->sports_installations_resource->name,
                    "[INFO_ADICIONAL]" => ($installation->information!='') ? '<p><label><b>'.__('generic.additional_info').':</b></label><br><span style="font-size: 9px;">'.$installation->information.'</span></p>':'',
                    "[FECHARESERVA]" => $reservation->from_date->format('d/m/Y H:i').'-'.$reservation->to_date->format('H:i'),
                    "[MUNICIPIO]" => $townhall->town,
                    "[FECHA]" => $reservation->created_at->isoFormat('LL'),
                    "[ESTADOPAGO]" => ($reservation->states_id == config('states.rented') && $reservation->treasury_billing_code) ?
                        strtoupper($reservation->treasury_billing_code->state->description).": ".decimal2string($reservation->treasury_billing_code->amount)."€" :
                        (($reservation->treasury_billing_code) ? strtoupper(__('generic.payment_pending')) : $reservation->state->description),
                    "[DATOSPAGO]" => ($reservation->states_id==config('states.rented')) ?
                        (($reservation->treasury_billing_code && $reservation->treasury_billing_code->states_id==config('states.payed')) ?
                        $reservation->treasury_billing_code->payment_data : "") :"",
                    "[BIDI_RESERVA]" => $qr_data.'|'.emtSign::sign($qr_data, $townhall->app_secret),
                ],
            ];
        }
        return [
            'content' => $pdf->generateFromTemplate('', ($reservation->states_id == config('states.pending')) ? true:false),
            'filename' => $pdf->getFileName(),
        ];
    }
    function generateSportsInstallationsPass($model_id)
    {
        $pass = SportsInstallationsPass::emtGet($model_id);
        $installation = SportsInstallation::emtGet($pass->sports_installations_config_pass->sports_installations_resources_group->sports_installation->id);
        $townhall = TownHall::emtGet($installation->townhalls_id);
        if ($pass->states_id == config('states.pending')) {
            $template = Template::emtGet(session('townhall')->payletter_templates_id);
        } else {
            $template = Template::emtGet($installation->templates_id);
        }
        $pdf = new PdfFile();
        $pdf->file_name = 'justificante';
        $pdf->templates[0] = $template->content;

        if ($pass->states_id == config('states.pending')) {
            $html_accounts = view('documents.banks_accounts',[
                'css_style' => 'font-size: 10px;',
                'css_classes' => 'tbl-with-border',
                'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                    'townhalls_id' => $installation->townhalls_id,
                    'public' => 1,
                ]),
            ])->render();
            $date = Carbon::now()->locale(app()->getLocale());
            $pdf->records[] = [
                0 => [
                    "[CODIGO_PAGO]" => $pass->treasury_billing_code->code,
                    "[FECHA_PAGO]" => ($pass->treasury_billing_code->payment_date)?$pass->treasury_billing_code->payment_date->format("d/m/Y"):"",
                    "[NIF]" => $pass->treasury_billing_code->vat,
                    "[PROCEDIMIENTO]" => $pass->treasury_billing_code->treasury_procedure->description,
                    "[TERCERO]" => $pass->treasury_billing_code->thirdparty,
                    "[IMPORTE]" => decimal2string($pass->treasury_billing_code->amount)." &euro;",
                    "[DATOS_PAGO]" => $pass->treasury_billing_code->payment_data,
                    "[ESTADO]" => $pass->treasury_billing_code->state->description,
                    "[OBSERVACIONES]" => $pass->treasury_billing_code->observations,
                    "[URL_SAC]" => "https://".($townhall->town_halls_urls[2]->url),
                    "[MUNICIPIO]" => $townhall->town,
                    "[FECHA]" => $date->isoFormat('LL'),
                    "[CUENTAS]" => $html_accounts,
                ],
            ];
        }
        else {
            $qr_data = $pass->sports_installations_config_pass->sports_installations_resources_group->id.','.$pass->sports_installations_config_pass->id.','.$pass->id.',pass';
            $pdf->records[] = [
                0 => [
                    "[NOM_INSTALACION]" => $installation->name." (".$installation->address.")",

                    "[LIQUIDACION]" => date("Y")."/".$pass->id,
                    "[FECHA_EMISION]" => date("d/m/Y"),
                    "[CIF_EMISOR]" => $townhall->vat,
                    "[CODRESERVA]" => $pass->created_at->format("Y").'R'.sprintf("%05d",$pass->id%100000),
                    "[NOMBRE]" => $pass->name,
                    "[TELEFONO]" => $pass->phone,
                    "[EMAIL]" => $pass->email,
                    "[GRUPO]" => trans_choice('sports.passes', 1).' '.$pass->sports_installations_config_pass->name,
                    "[PISTA]" => ($pass->sports_installations_config_pass->sports_installations_resources_group->slot<0) ?
                        __('sports.tickets').': '.$pass->tickets :
                        $pass->sports_installations_resource->name,
                    "[INFO_ADICIONAL]" => ($installation->information!='') ? '<p><label><b>'.__('generic.additional_info').':</b></label><br><span style="font-size: 9px;">'.$installation->information.'</span></p>':'',
                    "[FECHARESERVA]" => $pass->from_date->format('d/m/Y H:i').'-'.$pass->to_date->format('H:i'),
                    "[MUNICIPIO]" => $townhall->town,
                    "[FECHA]" => $pass->created_at->isoFormat('LL'),
                    "[ESTADOPAGO]" => ($pass->states_id == config('states.rented') && $pass->treasury_billing_code) ?
                        strtoupper($pass->treasury_billing_code->state->description).": ".decimal2string($pass->treasury_billing_code->amount)."€" :
                        (($pass->treasury_billing_code) ? strtoupper(__('generic.payment_pending')) : $pass->state->description),
                    "[DATOSPAGO]" => ($pass->states_id==config('states.rented')) ?
                        (($pass->treasury_billing_code && $pass->treasury_billing_code->states_id==config('states.payed')) ?
                        $pass->treasury_billing_code->payment_data : "") :"",
                    "[BIDI_RESERVA]" => $qr_data.'|'.emtSign::sign($qr_data, $townhall->app_secret),
                ],
            ];
        }
        return [
            'content' => $pdf->generateFromTemplate('', ($pass->states_id == config('states.pending')) ? true:false),
            'filename' => $pdf->getFileName(),
        ];
    }
    function generateShowsTickets($models_ids, $multi_record = true)
    {
        $tickets = ShowsTicket::emtGet(0,-1,[],[
            'tickets_ids' => $models_ids,
        ]);
        $fticket = $tickets->first();
        $fticket = ShowsTicket::emtGet($fticket->id);
        $show = Show::emtGet($fticket->shows_events_session->shows_event->shows_id);
        $townhall = TownHall::emtGet($show->townhalls_id);
        $room = $fticket->shows_events_session->shows_event->room;
        if ($show->templates_id) {
            $template = Template::emtGet($show->templates_id);
            $pdf = new PdfFile();
            $pdf->file_name = 'entradas';
            $pdf->templates[0] = $template->content;
            $pdf->multi_record = $multi_record;
            foreach ($tickets as $ticket) {
                $zone = 0;
                $row = 0;
                $seat = '';
                if($room->numbered) {
                    $seat_data = explode('_',$ticket->seat);
                    $zone = $seat_data[0] ?? 0;
                    $row = $seat_data[1] ?? 0;
                    $seat = $seat_data[2] ?? '';
                }
                $qr_data = $ticket->shows_events_session->shows_event->id.','.$ticket->sessions_id.','.$ticket->id;
                $pdf->records[] = [
                    0 => [
                        "[ESPECTACULO]" => $show->description,
                        "[EVENTO]" => $ticket->shows_events_session->shows_event->description,
                        "[LUGAR]" => $ticket->shows_events_session->shows_event->room->description.' - '.$ticket->shows_events_session->shows_event->room->address,
                        "[PASE]" => $ticket->shows_events_session->date->format("d/m/Y H:i"),
                        "[ENTRADA]" => ($room->numbered) ? $room->zones[$zone]['description'].' - '.trans_choice('tickets.rows',1).': '.$row.' - '.trans_choice('tickets.seats',1).': '.$seat : sprintf("%03d",$ticket->sequential),
                        "[FECHA]" => date(config('locale.languages.'.app()->getLocale().'.5')),
                        "[ESTADO]" => $ticket->state->description,
                        "[DATOS_PAGO]" => $ticket->payment_data,
                        "[FECHA_PAGO]" => ($ticket->purchase_date) ? $ticket->purchase_date->format("d/m/Y H:i"):"",
                        "[INFO_LEGAL]" => (!empty($show->information))?'<p><label><b>'.__('generic.additional_info').':</b></label><br><span style="font-size: 9px;">'.$show->information.'</span></p>':'',
                        "[IMAGEN]" => storage_path('app/public/'.$ticket->shows_events_session->shows_event->image_path),
                        "[BIDI_ENTRADA]" => $qr_data.'|'.emtSign::sign($qr_data, $townhall->app_secret),
                    ],
                ];
            }
            $content = $pdf->generateFromTemplate('', false);
            return [
                'content' => $content,
                'filename' => $pdf->getFileName(),
            ];
        } else {
            return false;
        }
    }
    function generateTreasuryVaLiquidation($models_id)
    {
        $liquidation = TreasuryVaLiquidation::emtGet($models_id);
        $townhall = TownHall::emtGet($liquidation->townhalls_id);
        $template = Template::emtGet($liquidation->treasury_va_liquidations_ltype->templates_id);
        $pdf = new PdfFile();
        $pdf->file_name = 'plusvalia';
        $pdf->templates[0] = $template->content;

        $html_accounts = view('documents.banks_accounts',[
            'css_style' => 'font-size: 10px;',
            'css_classes' => 'tbl-with-border',
            'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                'townhalls_id' => $liquidation->townhalls_id,
                'public' => 1,
            ]),
        ])->render();
        $pdf->records[] = [
            0 => [
                "[CIF_AYTO]" => $townhall->vat,
                "[LIQUIDACION]" => $liquidation->created_at->format("Y")."/".$liquidation->id,
                "[FECHA]" => $liquidation->created_at->format("d/m/Y"),
                "[CODCOBRO]" => $liquidation->billing_code,

                "[NOMBREADQ]" => ($liquidation->acq_name),
                "[NIFADQ]" => ($liquidation->acq_vat),
                "[DIRECCIONADQ]" => ($liquidation->acq_address),
                "[POBLACIONADQ]" => ($liquidation->acq_town),
                "[CPADQ]" => ($liquidation->acq_zip),
                "[PROVINCIAADQ]" => ($liquidation->acq_province),
                "[NOMBRETRANS]" => ($liquidation->tra_name),
                "[DNITRANS]" => ($liquidation->tra_vat),
                "[DIRECCIONTRANS]" => ($liquidation->tra_address),
                "[POBLACIONTRANS]" => ($liquidation->tra_town),
                "[CPTRANS]" => ($liquidation->tra_zip),
                "[PROVINCIATRANS]" => ($liquidation->tra_province),

                "[DIRECCIONTERR]" => $liquidation->parcel_address,
                "[REFCATASTRAL]" => $liquidation->cadastral_reference,
                "[TIPOPLUSVALIA]" => $liquidation->treasury_va_liquidations_type->description,
                "[TIPODOCUMENTO]" => $liquidation->treasury_va_liquidations_dtype->description,
                "[FECHADOCUMENTO]" => $liquidation->document_date->format("d/m/Y"),
                "[PROTOCOLO]" => $liquidation->protocol,
                "[NOTARIO]" => $liquidation->notary,
                "[FECHATRANSMISION]" => $liquidation->transmission_date->format("d/m/Y"),
                "[FECHAANTERIOR]" => $liquidation->previous_date->format("d/m/Y"),
                "[TELEFONO]" => $liquidation->phone,
                "[EMAIL]" => $liquidation->email,
                "[OBSERVACIONES]" => $liquidation->observations,

                "[METODO]" => ($liquidation->method == 0) ? __('treasury.before_decret'):($liquidation->method == 1 ? __('treasury.option_a'):__('treasury.option_b')),
                "[VALORTERRENO]" => decimal2string($liquidation->terrain_value),
                "[VALOREDIFICIO]" => decimal2string($liquidation->building_value),
                "[BENEFICIO]" => decimal2string($liquidation->profit),
                "[POCENTAJETRANS]" => decimal2string($liquidation->percent),
                "[VALORTRANSMITIDO]" => decimal2string($liquidation->calculations['transmitted_value']),
                "[ANIOS]" => $liquidation->calculations['years'],
                "[%INCREMENTO]" => decimal2string($liquidation->calculations['increase_percent']),
                "[BASEIMPONIBLE]" => decimal2string($liquidation->calculations['tax_base']),
                "[CUOTA]" => decimal2string($liquidation->calculations['quote'],2,",","."),
                "[%BONIFICACION]" => decimal2string($liquidation->bonus_percent),
                "[BONIFICACION]" => decimal2string($liquidation->calculations['bonus']),
                "[%RECARGO]" => decimal2string($liquidation->surcharge_percent),
                "[RECARGO]" => decimal2string($liquidation->calculations['surcharge']),
                "[IMPORTE]" => decimal2string($liquidation->treasury_billing_code->amount),
                "[ESTADOPAGO]" => ($liquidation->treasury_billing_code->states_id==config('states.payed')) ? "PAGADO" : "",
                "[DATOSPAGO]" => ($liquidation->treasury_billing_code->states_id==config('states.payed')) ? ($liquidation->treasury_billing_code->payment_data) : "",
                "[POBLACION_AYTO]" => $townhall->town,
                "[FECHA2]" => $liquidation->created_at->format("j")." de ".$liquidation->created_at->locale(app()->getLocale())->monthName." de ".$liquidation->created_at->format("Y"),
                "[INFO_ADICIONAL]" => $liquidation->treasury_va_liquidations_ltype->information,
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[FORMAS_DE_PAGO]" => str_replace('[URL_SAC]', "https://".$townhall->town_halls_urls[2]->url ,str_replace('[CUENTAS]', $html_accounts, $townhall->payments_text)),
            ],
        ];

        $content = $pdf->generateFromTemplate('', true);
        return [
            'content' => $content,
            'filename' => $pdf->getFileName(),
        ];
    }
    function generateTreasuryLiquidation($models_id)
    {
        $liquidation = TreasuryLiquidation::emtGet($models_id);
        $townhall = TownHall::emtGet($liquidation->townhalls_id);
        $template = Template::emtGet($liquidation->treasury_liquidations_type->templates_id);
        $pdf = new PdfFile();
        $pdf->file_name = 'liquidacion';
        $pdf->templates[0] = $template->content;

        $html_accounts = view('documents.banks_accounts',[
            'css_style' => 'font-size: 10px;',
            'css_classes' => 'tbl-with-border',
            'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                'townhalls_id' => $liquidation->townhalls_id,
                'public' => 1,
            ]),
        ])->render();

        $concepts="<table style='border-spacing: 5px; font-size: 10px;'>".
            "<tr><th style=\"border: 1px solid black;\" colspan='3' width='50%'>".__('generic.concept')."</th>".
            "<th style=\"border: 1px solid black; text-align: right; \" width='25%'>".__('generic.value')."</th>".
            "<th style=\"border: 1px solid black; text-align: right; \" width='25%'>".__('generic.amount')."</th></tr>";
        $lines = $liquidation->treasury_liquidations_lines;
        foreach ($lines as $line) {
            if ($line->treasury_liquidations_concept->ctypes_id == config('constants.treasury_liquidations_concepts_types.description')) {
                $concepts=$concepts."<tr><td style=\"border-bottom: 1px dotted black; padding: 10px;\" colspan='3'>".($line->treasury_liquidations_concept->description)."</td>".
                    "<td style=\"border-bottom: 1px dotted black;\" colspan='2'>".$line->text_value."</td></tr>";
            } elseif ($line->treasury_liquidations_concept->ctypes_id == config('constants.treasury_liquidations_concepts_types.section')) {
                $concepts=$concepts."<tr><td style=\"border-bottom: 1px solid black;\" colspan='3'>".strtoupper($line->treasury_liquidations_concept->description)."</td><td colspan='2'></td></tr>";
            } else {
                $concepts=$concepts."<tr><td style=\"border-bottom: 1px dotted black; padding: 10px;\" colspan='3'>".($line->treasury_liquidations_concept->description)."</td>".
                    "<td style=\"text-align: right; border-bottom: 1px dotted black;\">".decimal2string($line->quantity)."</td>".
                    "<td style=\"text-align: right; border-bottom: 1px dotted black;\">".decimal2string($line->amount)." €</td></tr>";
            }
        }
        $concepts=$concepts."</table>";
        $pdf->records[] = [
            0 => [
                "[CIF_AYTO]" => $townhall->vat,
                "[TITULO]" => "Solicitud y autoliquidación ".($liquidation->treasury_liquidations_type->description),
                "[LIQUIDACION]" => $liquidation->created_at->format("Y")."/".$liquidation->id,
                "[FECHA]" => $liquidation->created_at->format("d/m/Y"),
                "[CODCOBRO]" => $liquidation->billing_code,

                "[NOMBRE]" => ($liquidation->name),
                "[NIF]" => ($liquidation->vat),
                "[DIRECCION]" => ($liquidation->address),
                "[POBLACION]" => ($liquidation->town),
                "[CP]" => ($liquidation->zip),
                "[PROVINCIA]" => ($liquidation->province),

                "[NOMBREREPR]" => ($liquidation->rep_name),
                "[NIFREPR]" => ($liquidation->rep_vat),
                "[DIRECCIONREPR]" => ($liquidation->rep_address),
                "[POBLACIONREPR]" => ($liquidation->rep_town),
                "[CPREPR]" => ($liquidation->rep_zip),
                "[PROVINCIAREPR]" => ($liquidation->rep_province),
                "[CAMPO1]" => (!empty($liquidation->treasury_liquidations_type->extra_field)) ? ($liquidation->treasury_liquidations_type->extra_field.": ".$liquidation->extra_field_value):"",
                "[TELEFONO]" => ($liquidation->phone),
                "[EMAIL]" => ($liquidation->email),
                "[OBSERVACIONES]" => ($liquidation->vcObservaciones),

                "[CONCEPTOS]" => $concepts,
                "[IMPORTE]" => decimal2string($liquidation->treasury_billing_code->amount),
                "[ESTADOPAGO]" => ($liquidation->treasury_billing_code->states_id==config('states.payed')) ? "PAGADO" : "",
                "[DATOSPAGO]" => ($liquidation->treasury_billing_code->states_id==config('states.payed')) ? ($liquidation->treasury_billing_code->payment_data) : "",
                "[POBLACION_AYTO]" => $townhall->town,
                "[FECHA2]" => $liquidation->created_at->format("j")." de ".$liquidation->created_at->locale(app()->getLocale())->monthName." de ".$liquidation->created_at->format("Y"),
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[INFO_ADICIONAL]" => $liquidation->treasury_liquidations_type->information,
                "[FORMAS_DE_PAGO]" => str_replace('[URL_SAC]', "https://".$townhall->town_halls_urls[2]->url ,str_replace('[CUENTAS]', $html_accounts, $townhall->payments_text)),
            ],
        ];

        $content = $pdf->generateFromTemplate('', true);
        return [
            'content' => $content,
            'filename' => $pdf->getFileName(),
        ];
    }
    function generateTreasuryBillingCode($models_id)
    {
        $bcode = TreasuryBillingCode::emtGet($models_id);
        $townhall = TownHall::emtGet($bcode->townhalls_id);
        if ($bcode->states_id == config('states.payed')) {
            $template = Template::emtGet($townhall->payproof_templates_id);
        } else {
            $template = Template::emtGet($townhall->payletter_templates_id);
        }
        $html_accounts = view('documents.banks_accounts',[
            'css_style' => 'font-size: 10px;',
            'css_classes' => 'tbl-with-border',
            'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                'townhalls_id' => $bcode->townhalls_id,
                'public' => 1,
            ]),
        ])->render();
        $pdf = new PdfFile();
        $pdf->file_name = ($bcode->states_id == config('states.payed')) ? 'justificante' : 'carta_pago';
        $pdf->templates[0] = $template->content;
        $pdf->records[] = [
            0 => [
                "[CODIGO_PAGO]" => $bcode->code,
                "[FECHA_PAGO]" => ($bcode->payment_date)?$bcode->payment_date->format("d/m/Y"):"",
                "[NIF]" => $bcode->vat,
                "[PROCEDIMIENTO]" => $bcode->treasury_procedure->description,
                "[TERCERO]" => $bcode->thirdparty,
                "[IMPORTE]" => decimal2string($bcode->amount)." &euro;",
                "[DATOS_PAGO]" => $bcode->payment_data,
                "[ESTADO]" => $bcode->state->description,
                "[OBSERVACIONES]" => $bcode->observations,
                "[URL_SAC]" => "https://".($townhall->town_halls_urls[2]->url),
                "[MUNICIPIO]" => ($townhall->town),
                "[FECHA]" => date(config('locale.languages.'.app()->getLocale().'.5')),
                "[CUENTAS]" => $html_accounts,
            ],
        ];
        $content = $pdf->generateFromTemplate('', true);
        return [
            'content' => $content,
            'filename' => $pdf->getFileName(),
        ];
    }
    function generateEventsRegistration($model_id)
    {
        $registration = EventsRegistration::emtGet($model_id);
        $event = Event::emtGet($registration->events_id);
        $townhall = TownHall::emtGet($event->townhalls_id);
        $payments = $registration->events_registrations_payments;
        $payment = null;
        foreach ($payments as $pay) {
            if ($pay->events_payment->types_id == config('constants.events_payments_types.inscription')) {
                $payment = $pay;
            }
        }
        $ractivities = $registration->events_registrations_activities;
        $activities = '';
        foreach ($ractivities as $activity) {
            $activities .= $activity->events_activity->name.'<br>';
        }

        $pdf = new PdfFile();
        $pdf->file_name = 'inscripcion';
        $pdf->multi_record = true;
        $template = Template::emtGet($event->inscr_templates_id);
        $pdf->templates[0] = $template->content;
        if ($event->bonus_templates_id) {
            $template = Template::emtGet($event->bonus_templates_id);
            $pdf->templates[1] = $template->content;
        }
        if ($event->third_templates_id) {
            $template = Template::emtGet($event->third_templates_id);
            $pdf->templates[2] = $template->content;
        }
        $pdf->records[] = [
            0 => [
                "[NOM_EVENTO]" => $event->name,
                "[LIQUIDACION]" => $registration->created_at->format("Y")."/".$registration->id,
                "[FECHA_EMISION]" => date("d/m/Y"),
                "[CIF_EMISOR]" => $townhall->vat,
                "[CODCOBRO]" => $payment->treasury_billing_code->code??'',
                "[NOMBRE]" => $registration->name,
                "[APELLIDOS]" => $registration->surname,
                "[DIRECCION]" => $registration->address,
                "[POBLACION]" => $registration->town,
                "[COD_POSTAL]" => $registration->zip,
                "[DNI_NIE]" => $registration->vat,
                "[NOMBRE_TUTOR]" => $registration->tutor_name,
                "[DNI_NIE_TUTOR]" => $registration->tutor_vat,
                "[TELEFONO]" => $registration->phone,
                "[EMAIL]" => $registration->email,
                "[CCIBAN]" => $registration->iban,
                "[OBSERVACIONES]" => $registration->observations,
                "[INFO_ADICIONAL]" => $event->information,
                "[FECHA_NACIMIENTO]" => $registration->birthday->format("d/m/Y"),
                "[MUNICIPIO]" => $townhall->town,
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[FECHA]" => $registration->created_at->format("j")." de ".$registration->created_at->locale(app()->getLocale())->monthName." de ".$registration->created_at->format("Y"),
                "[ESTADOPAGO]" => ($payment && $payment->treasury_billing_code && $payment->treasury_billing_code->states_id==config('states.payed')) ?
                    $payment->treasury_billing_code->state->description.': '.decimal2string($payment->treasury_billing_code->amount)."€" :
                    (($payment && $payment->treasury_billing_code) ? $payment->treasury_billing_code->state->description : ""),
                "[DATOSPAGO]" => ($payment && $payment->treasury_billing_code && $payment->treasury_billing_code->states_id==config('states.payed')) ?
                    $payment->treasury_billing_code->payment_data : "",
                "[ACTIVIDADES]" => $activities,
            ],
            1 => ($event->bonus_templates_id) ? [
                "[NOM_EVENTO]" => $event->name,
                "[NOMBRE]" => $registration->name,
                "[APELLIDOS]" => $registration->surname,
                "[DIRECCION]" => $registration->address,
                "[POBLACION]" => $registration->town,
                "[COD_POSTAL]" => $registration->zip,
                "[TELEFONO]" => $registration->phone,
                "[EMAIL]" => $registration->email,
                "[NOMBRE_TUTOR]" => $registration->tutor_name,
                "[DNI_NIE_TUTOR]" => $registration->tutor_vat,
                "[CCIBAN]" => ($registration->iban),
                "[MUNICIPIO]" => $townhall->town,
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[FECHA]" => $registration->created_at->format("j")." de ".$registration->created_at->locale(app()->getLocale())->monthName." de ".$registration->created_at->format("Y"),
            ] : null,
            2 => ($event->third_templates_id) ? [
                "[NOM_EVENTO]" => $event->name,
                "[NOMBRE]" => $registration->name,
                "[APELLIDOS]" => $registration->surname,
                "[DIRECCION]" => $registration->address,
                "[POBLACION]" => $registration->town,
                "[COD_POSTAL]" => $registration->zip,
                "[DNI_NIE]" => $registration->vat,
                "[NOMBRE_TUTOR]" => $registration->tutor_name,
                "[DNI_NIE_TUTOR]" => $registration->tutor_vat,
                "[TELEFONO]" => $registration->phone,
                "[EMAIL]" => $registration->email,
                "[CCIBAN]" => ($registration->iban),
                "[MUNICIPIO]" => $townhall->town,
                "[TEXTO_LOPD]" => $townhall->lopd_text,
                "[FECHA]" => $registration->created_at->format("j")." de ".$registration->created_at->locale(app()->getLocale())->monthName." de ".$registration->created_at->format("Y"),
            ] : null,
        ];
        $content = $pdf->generateFromTemplate('', false);
        return [
            'content' => $content,
            'filename' => $pdf->getFileName(),
        ];

    }
    function generateEventsRegistrationBibNumbers($models_ids)
    {
        $registrations = EventsRegistration::emtGet(0,-1,['events_registrations.surname' => 'asc'],[
            'townhalls_id' => session('townhall')->id,
            'registrations_ids' => $models_ids,
        ]);
        if (length($registrations)>0) {
            $registration = $registrations->first();
            $event = $registration->event;
            if ($event->dorsal_templates_id) {
                $pdf = new PdfFile();
                $pdf->file_name = 'dorsales';
                $pdf->multi_record = true;
                $pdf->header_footer = false;
                $pdf->page_2x1 = true;

                $template = Template::emtGet($event->dorsal_templates_id);
                $pdf->templates[0] = $template->content;
                foreach ($registrations as $registration) {
                    foreach ($registration->events_registrations_activities as $activity) {
                        $pdf->records[] = [
                            0 => [
                                "[EVENTO]" => $event->name,
                                "[DORSAL]" => $activity->sequential,
                                "[NOMBRE]" => $registration->name,
                                "[LOGO]" => url("storage/aytos/".session('townhall')->id."/logo_med.png"),
                            ],
                        ];
                    }
                }
                $content = $pdf->generateFromTemplate('', false);
                return [
                    'content' => $content,
                    'filename' => $pdf->getFileName(),
                ];
            } else {
                return null;
            }
        }else {
            return null;
        }
    }
    function generateEventsRegistrationsPayments($models_ids, $multi_record = false)
    {
        $payments = EventsRegistrationsPayment::emtGet(0,-1,['r.surname' => 'asc'],[
            'townhalls_id' => session('townhall')->id,
            'payments_ids' => $models_ids,
        ],
        ['events_registration','treasury_billing_code','events_payment']);
        $payment = $payments->first();
        $event = $payment->events_registration->event;
        if ($event->payme_templates_id) {
            $template = Template::emtGet($event->payme_templates_id);
            $html_accounts = view('documents.banks_accounts',[
                'css_style' => 'font-size: 10px;',
                'css_classes' => 'tbl-with-border',
                'accounts' => TreasuryBanksAccount::emtGet(0,0,
                    ['b.name' => 'asc'],
                    [
                        'townhalls_id' => session('townhall')->id,
                        'public' => 1,
                    ],
                    ['bank']
                ),
            ])->render();
            $pdf = new PdfFile();
            $pdf->file_name = 'carta_pago';
            $pdf->templates[0] = $template->content;
            $pdf->multi_record = $multi_record;

            foreach ($payments as $payment) {
                $pdf->records[] = [
                    0 => [
                        "[EVENTO]" => $event->name,
                        "[CONCEPTO]" => $payment->events_payment->description,
                        "[CODIGO_PAGO]" => $payment->treasury_billing_code->code,
                        "[FECHA_PAGO]" => ($payment->treasury_billing_code->payment_date)?$payment->treasury_billing_code->payment_date->format("d/m/Y"):"",
                        "[FIN_PAGO]" => ($payment->treasury_billing_code->expiration_date)?$payment->treasury_billing_code->expiration_date->format("d/m/Y"):"",
                        "[NIF]" => $payment->treasury_billing_code->vat,
                        "[PROCEDIMIENTO]" => $payment->treasury_billing_code->treasury_procedure->description,
                        "[TERCERO]" => $payment->treasury_billing_code->thirdparty,
                        "[IMPORTE]" => decimal2string($payment->treasury_billing_code->amount)." &euro;",
                        "[DATOS_PAGO]" => $payment->treasury_billing_code->payment_data,
                        "[ESTADO]" => $payment->treasury_billing_code->state->description,
                        "[OBSERVACIONES]" => $payment->treasury_billing_code->observations,
                        "[URL_SAC]" => "https://".(session('townhall')->town_halls_urls[2]->url),
                        "[MUNICIPIO]" => session('townhall')->town,
                        "[FECHA]" => date(config('locale.languages.'.app()->getLocale().'.5')),
                        "[CUENTAS]" => $html_accounts,
                    ],
                ];
            }
            $content = $pdf->generateFromTemplate('', true);
            return [
                'content' => $content,
                'filename' => $pdf->getFileName(),
            ];
        } else {
            return false;
        }
    }
}
