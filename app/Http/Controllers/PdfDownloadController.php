<?php

namespace App\Http\Controllers;

use App\Classes\PdfDocument;
use App\Classes\PdfFile;
use App\Models\ShowsTicket;
use App\Models\SportsInstallationsReservation;
use App\Models\Townhall;
use Illuminate\Http\Request;

class PdfDownloadController extends Controller
{
    public function download(Request $request, $model, $model_id)
    {
        $pdf = new PdfDocument;

        if (! empty($model_id) && ! empty($model)) {
            $townhall = Townhall::emtGet(session('townhall_id'));
            if ($model == 'SportsEventsRegistration') {
                $result = $pdf->generateSportsEventsRegistration($model_id);

                return response()->streamDownload(
                    fn () => print (
                        $result['content']
                    ),
                    $result['filename'],
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            } elseif ($model == 'SportsInstallationsReservation') {
                $reservation = SportsInstallationsReservation::emtGet($model_id);
                $pdf = new PdfFile;
                $pdf->documents = $reservation;
                $pdf->data = [
                    'townhall' => $townhall,
                ];
                $data = $pdf->generateFromTemplate('pdfs.sport_installation_reservation');

                return response()->streamDownload(
                    fn () => print ($data),
                    'Reserva.pdf',
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            } elseif ($model == 'SportsInstallationsPass') {
                $result = $pdf->generateSportsInstallationsPass($model_id);

                return response()->streamDownload(
                    fn () => print (
                        $result['content']
                    ),
                    $result['filename'],
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            } elseif ($model == 'ShowsTicket') {
                $ticket = ShowsTicket::emtGet($model_id);
                $tickets = ShowsTicket::emtGet(0, -1, [], [
                    'states_id' => config('states.payed'),
                    'sessions_id' => $ticket->sessions_id,
                    'lock_id' => $ticket->lock_id,
                ]);
                $result = $pdf->generateShowsTickets(array_keys($tickets->toArray()));

                return response()->streamDownload(
                    fn () => print (
                        $result['content']
                    ),
                    $result['filename'],
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            } elseif ($model == 'TreasuryVaLiquidation') {
                $result = $pdf->generateTreasuryVaLiquidation($model_id);

                return response()->streamDownload(
                    fn () => print (
                        $result['content']
                    ),
                    $result['filename'],
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            } elseif ($model == 'TreasuryLiquidation') {
                $result = $pdf->generateTreasuryLiquidation($model_id);

                return response()->streamDownload(
                    fn () => print (
                        $result['content']
                    ),
                    $result['filename'],
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            } elseif ($model == 'TreasuryBillingCode') {
                $result = $pdf->generateTreasuryBillingCode($model_id);

                return response()->streamDownload(
                    fn () => print (
                        $result['content']
                    ),
                    $result['filename'],
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            } elseif ($model == 'EventsRegistration') {
                $result = $pdf->generateEventsRegistration($model_id);

                return response()->streamDownload(
                    fn () => print (
                        $result['content']
                    ),
                    $result['filename'],
                    [
                        'Content-Type' => 'application/pdf',
                    ]
                );
            }
        }

        return response(null);
    }
}
