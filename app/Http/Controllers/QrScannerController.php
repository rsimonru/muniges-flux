<?php

namespace App\Http\Controllers;

use App\Classes\emtSign;
use App\Models\ShowsTicket;
use App\Models\SportsInstallationsPass;
use App\Models\SportsInstallationsReservation;
use App\Models\TownHallsUrl;
use Illuminate\Http\Request;

class QrScannerController extends Controller
{
    public function validateQR(Request $request)
    {
        $url = parse_url($request->fullUrl());
        $townhall_url = TownHallsUrl::where('url', parse_url($url['host']))->get()->first();
        $townhall = $townhall_url->townhall;

        $qr_data = $request->input('qr_data');
        $values = explode('|', $qr_data);
        if ((length($values) == 2) && emtSign::hasValidSignature($values[0], $values[1], $townhall->app_secret)) {
            if ($request->input('sessions_id') > 0) {
                $sessions_id = $request->input('sessions_id');
                $values = explode(',', $values[0]);
                if ($values[1] == $sessions_id) {
                    $ticket = ShowsTicket::emtGet($values[2]);
                    $val_data = ($ticket->val_data) ? $ticket->val_data : [];
                    if ($ticket) {
                        if ($ticket->used_at) {
                            $difference = $ticket->used_at->diffForHumans(now());
                            $val_data[] = ['result' => 'err_dup', 'date' => now()];
                            $ticket->val_data = $val_data;
                            $ticket->save();
                            $validated = ShowsTicket::emtGet(0, -1, [], [
                                'sessions_id' => $sessions_id,
                                'validated' => 1,
                            ]);
                            $t_validated = length($validated);

                            return response()->json([
                                'error' => __('tickets.error_ticket_validated').' '.$difference.' ('.sprintf('%03d', $ticket->sequential).')'.'.<br><u>'.__('tickets.validated').': '.$t_validated.'</u>',
                                'data' => [
                                    'ticket' => $ticket,
                                    'message' => __('tickets.error_ticket_validated'),
                                ],
                            ]);
                        } else {
                            $val_data[] = ['result' => 'ok', 'date' => now()];
                            $ticket->val_data = $val_data;
                            $ticket->used_at = now();
                            $ticket->save();
                            $validated = ShowsTicket::emtGet(0, -1, [], [
                                'sessions_id' => $sessions_id,
                                'validated' => 1,
                            ]);
                            $t_validated = length($validated);

                            return response()->json([
                                'data' => [
                                    'ticket' => $ticket,
                                    'message' => __('generic.qr_valid').'.<br><u>'.__('tickets.validated').': '.$t_validated.'</u>',
                                    'tickets_ok' => $t_validated,
                                ],
                            ]);
                        }
                    } else {
                        return response()->json(['error' => __('tickets.error_session')]);
                    }
                } else {
                    return response()->json(['error' => __('tickets.error_session')]);
                }
            } elseif ($request->input('groups_id') > 0) {
                $groups_id = $request->input('groups_id');
                $values = explode(',', $values[0]);
                if ($values[0] == $groups_id) {
                    $validated = SportsInstallationsReservation::emtGet(0, -1, [], [
                        'groups_id' => $groups_id,
                        'validated' => 1,
                    ]);
                    $t_validated = length($validated);
                    if (length($values) == 4 && $values[3] == 'pass') {
                        $pass = SportsInstallationsPass::emtGet($values[2], -1, [], [], ['sports_installations_config_pass']);
                        if ($pass) {
                            $val_data = ($pass->val_data) ? $pass->val_data : [];
                            $used_at = (empty($pass->used_at)) ? [] : $pass->used_at;
                            if ($pass->used_tickets == $pass->tickets) {
                                return response()->json([
                                    'error' => __('sports.error_ticket_validated'),
                                    'data' => [
                                        'pass' => $pass,
                                        'message' => __('sports.error_ticket_validated'),
                                    ],
                                ]);
                            } else {
                                $val_data[] = ['result' => 'ok', 'date' => now()];
                                $used_at[] = now();
                                $pass->used_at = $used_at;
                                $pass->val_data = $val_data;
                                $pass->used_tickets++;
                                $pass->save();

                                return response()->json([
                                    'data' => [
                                        'pass' => $pass,
                                        'message' => __('generic.qr_valid').'.<br><u>'.__('sports.used_tickets').': '.$pass->used_tickets.' / '.$pass->tickets.'</u>'
                                            .'.<br>'.$pass->sports_installations_config_pass->name,
                                        'tickets_ok' => $t_validated,
                                    ],
                                ]);
                            }
                        } else {
                            return response()->json(['error' => __('sports.error_group')]);
                        }
                    } else {
                        $reservation = SportsInstallationsReservation::emtGet($values[2]);
                        if ($reservation) {
                            $val_data = ($reservation->val_data) ? $reservation->val_data : [];
                            if ($reservation->used_at) {
                                return response()->json([
                                    'error' => __('sports.error_ticket_validated'),
                                    'data' => [
                                        'reservation' => $reservation,
                                        'message' => __('sports.error_ticket_validated'),
                                    ],
                                ]);
                            } else {
                                $val_data[] = ['result' => 'ok', 'date' => now()];
                                $reservation->val_data = $val_data;
                                $reservation->used_at = now();
                                $reservation->save();

                                return response()->json([
                                    'data' => [
                                        'reservation' => $reservation,
                                        'message' => __('generic.qr_valid'),
                                    ],
                                ]);
                            }
                        } else {
                            return response()->json(['error' => __('sports.error_group')]);
                        }
                    }
                } else {
                    return response()->json(['error' => __('sports.error_group')]);
                }
            }
        } else {
            return response()->json(['error' => __('generic.qr_not_valid')]);
        }
    }
}
