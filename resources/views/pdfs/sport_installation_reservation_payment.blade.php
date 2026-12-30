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
        $payment = $document->treasury_billing_code;
    @endphp
    <h1 style="width: 100%; text-align: center;">
        <label><strong><span style="font-size: 24px;">Carta de pago - {{ $document->sports_installations_resource->sports_installations_resources_group->name . ' - ' . $document->sports_installations_resource->name }}</span></strong></label>
    </h1>
    <table style="border: 1px solid black;" width="100%">
        <tbody>
            <tr>
                <td><label><strong>Código de pago</strong></label></td>
                <td style="border: 1px solid black;" colspan="2">
                    <h1>{{ $payment->code }}</h1>
                </td>
            </tr>
            <tr>
                <td><label><strong>NIF / CIF / NIE</strong></label></td>
                <td style="border: 1px solid black;" colspan="2">{{ $payment->vat }}</td>
            </tr>
            <tr>
                <td><label><strong>Tercero</strong></label></td>
                <td style="border: 1px solid black;" colspan="2">{{ $payment->thirdparty }}</td>
            </tr>
            <tr>
                <td><label><strong>Concepto</strong></label></td>
                <td style="border: 1px solid black;" colspan="2">Reserva - {{ $document->sports_installations_resource->sports_installations_resources_group->name . ' - ' . $document->sports_installations_resource->name }}</td>
            </tr>
            <tr>
                <td><label><strong>Importe</strong></label></td>
                <td style="border: 1px solid black;" colspan="2">{{ $payment->amount }}</td>
            </tr>
            <tr>
                <td><label><strong>Periodo de pago</strong></label></td>
                <td style="border: 1px solid black;" colspan="2">Hasta el {{ $payment->expiration_date ? $payment->expiration_date->format("d/m/Y") : '' }}</td>
            </tr>
            <tr>
                <td><label><strong>Observaciones</strong></label></td>
                <td style="border: 1px solid black;" colspan="2">{{ $payment->observations }}</td>
            </tr>
        </tbody>
    </table>
    <p><strong>Forma de pago</strong></p>
    <ul>
        <li>En el Ayuntamiento mediante tarjeta de crédito</li>
        <li>En Internet a través de la página <strong>{{ $data['sac_url'] }}</strong>, opción "Pagos/Realizar pago"</li>
        <li>Mediante transferencia o ingreso en cuenta, indicando el <strong>código de pago</strong> en el concepto: <br /><br />
            {!! $data['bank_accounts_html'] !!}
        </li>
    </ul>
    <p style="width: 100%; text-align: center; font-size: 10px;">
        <label>{{ $data['townhall']->town }}, {{ $document->created_at->format("j")." de ".$document->created_at->locale(app()->getLocale())->monthName." de ".$document->created_at->format("Y") }}</label><br />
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
