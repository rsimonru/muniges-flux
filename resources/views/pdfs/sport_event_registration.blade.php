@extends('pdfs.document')

@section('document_data')
    @php
        $documents = is_array($document) ? $document : [$document];
        $pages_count = length($documents);
        $i = 0;
    @endphp

    @foreach ($documents as $document)
    @php
        $i++;
        $payment = null;
        foreach ($document->sports_events_registrations_payments as $rpayment) {
            if ($rpayment->sports_events_payment?->types_id === config('constants.sports_events_payments_types.inscription')) {
                $payment = $rpayment;
                break;
            }
        }
    @endphp
    <p style="width: 100%; text-align: center;"><label><strong>{{ $document->sports_event->name }}</strong></label></p>
    <table style="border: 1px solid black; text-align: center;" width="100%">
        <tbody>
            <tr>
                <th style="border-bottom: 1px solid black;"><label><strong>CIF Emisor</strong></label></th>
                <th style="border-top: 2px solid black; border-left: 2px solid black; border-right: 2px solid black;"><label><strong>Código de pago</strong></label></th>
                <th style="border-bottom: 1px solid black;"><label><strong>Inscripción</strong></label></th>
                <th style="border-bottom: 1px solid black;"><label><strong>Fecha emisión</strong></label></th>
            </tr>
            <tr>
                <td><label>{{ $data['townhall']->vat }}</label></td>
                <td style="border-bottom: 2px solid black; border-left: 2px solid black; border-right: 2px solid black;">
                    <label><strong>{{ $payment ? $payment->billing_code : '' }}</strong></label>
                </td>
                <td><label>{{ $document->created_at->format("Y") . "/" . $document->id, }}</label></td>
                <td><label>{{ date("d/m/Y") }}</label></td>
            </tr>
        </tbody>
    </table>
    <p><br /><br /></p>
    <table style="border: 1px solid black;" width="100%">
        <tbody>
            <tr>
                <td colspan="3"><label><strong>Nombre:</strong> {{ $document->name }} {{ $document->surname }}</label></td>
                <td><label><strong>DNI/NIE:</strong> {{ $document->vat }}</label></td>
            </tr>
            <tr>
                <td colspan="4"><label><strong>Fecha nacimiento:</strong> {{ $document->birthday->format("d/m/Y") ?? '' }}</label></td>
            </tr>
            <tr>
                <td colspan="3"><label><strong>Nombre padre, madre o tutor:</strong> {{ $document->tutor_name }}</label></td>
                <td><label><strong>DNI/NIE:</strong> {{ $document->tutor_vat }}</label></td>
            </tr>
            <tr>
                <td colspan="4"><label><strong>Dirección:</strong> {{ $document->address }}</label></td>
            </tr>
            <tr>
                <td colspan="2"><label><strong>Población:</strong> {{ $document->town }}</label></td>
                <td colspan="2"><label><strong>Código postal:</strong> {{ $document->postal_code }}</label></td>
            </tr>
            <tr>
                <td><label><strong>Teléfono:</strong> {{ $document->phone }}</label></td>
                <td colspan="3"><label><strong>Correo electrónico:</strong> {{ $document->email }}</label></td>
            </tr>
            <tr>
                <td colspan="4"><label><strong>Observaciones:</strong> {{ $document->observations }}</label></td>
            </tr>
            <tr>
                <td colspan="2">
                    <label><strong>
                        {{ ($payment && $payment->treasury_billing_code && $payment->treasury_billing_code->states_id==config('constants.states.paid')) ?
                            $payment->treasury_billing_code->state->description.': '.decimal2string($payment->treasury_billing_code->amount)."€" :
                            (($payment && $payment->treasury_billing_code) ? $payment->treasury_billing_code->state->description : "") }}
                    </strong></label>
                </td>
                <td style="text-align: right;" colspan="2">
                    <strong>
                        {{ ($payment && $payment->treasury_billing_code && $payment->treasury_billing_code->states_id==config('constants.states.paid')) ?
                            $payment->treasury_billing_code->payment_data : "" }}
                    </strong>
                </td>
            </tr>
        </tbody>
    </table>
    @php
        $activities = [];
        foreach ($document->sports_events_registrations_activities as $activity) {
            $activities[] = $activity->sports_events_activity->name;
        }
        $activities = implode('<br />', $activities);
    @endphp
    <p><label><strong>Actividades elegidas:</strong></label></p>
    <p style="font-size: 9px;"><label>{!! $activities !!}</label></p>
    <hr />
    <p><label><strong>Información adicional:</strong></label></p>
    <article style="font-size: 9px; text-align: justify; line-height: 1.2;">{!! $document->sports_event->information !!}</article>
    <p style="width: 100%; text-align: center; font-size: 10px;">
        <label>{{ $document->town }}, {{ $document->created_at->format("j")." de ".$document->created_at->locale(app()->getLocale())->monthName." de ".$document->created_at->format("Y") }}</label><br />
        <label>(Firma)</label>
    </p>
    @if ($i < $pages_count)
        <pagebreak />
    @endif
    @endforeach
@endsection


@section('footer_data')
    <htmlpagefooter name="myFooter">
        <div style="width: 100%; text-align: right; font-size: 10px;">
            <label>{PAGENO} / {nb}</label>
        </div>
    </htmlpagefooter>
@endsection
