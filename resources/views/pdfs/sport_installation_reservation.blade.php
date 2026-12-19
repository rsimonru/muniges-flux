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
        $qr_data = $document->sports_installations_resource->sports_installations_resources_group->id.','.$document->sports_installations_resource->id.','.$document->id;
        $qr_data = $qr_data . '|' . \App\Classes\emtSign::sign($qr_data, $data['townhall']->app_secret);
    @endphp
    <div align="justify"><label><strong>&nbsp;</strong></label></div>
    <div align="center"><label><strong>
        {{ $document->sports_installations_resource->sports_installations_resources_group->sports_installation->name }}
        ({{ $document->sports_installations_resource->sports_installations_resources_group->sports_installation->address }})
    </strong></label></div>
    <div align="center"><label><strong>&nbsp;</strong></label></div>
    <table style="border: 1px solid black; text-align: center; width: 100%;" align="center">
        <tbody>
            <tr>
                <th style="border-bottom: 1px solid black;"><label><strong>CIF Emisor</strong></label></th>
                <th style="border-top: 2px solid black; border-left: 2px solid black; border-right: 2px solid black;"><label><strong>C&oacute;digo de reserva</strong></label></th>
                <th style="border-bottom: 1px solid black;"><label><strong>Reserva</strong></label></th>
                <th style="border-bottom: 1px solid black;"><label><strong>Fecha emisi&oacute;n</strong></label></th>
            </tr>
            <tr>
                <td><label>{{ $data['townhall']->vat }}</label></td>
                <td style="border-bottom: 2px solid black; border-left: 2px solid black; border-right: 2px solid black;">
                    <h2><label><strong>{{ $document->created_at->format("Y") . 'R' . $document->id }}</strong></label></h2>
                </td>
                <td><label>{{ $document->created_at->format("Y") . '/' . $document->id }}</label></td>
                <td><label>{{ $document->created_at->format("d/m/Y") }}</label></td>
            </tr>
        </tbody>
    </table>
    <p align="center">&nbsp;</p>
    <table style="border: 1px solid black; width: 100%;" align="center">
        <tbody>
            <tr>
                <td><strong>Nombre:</strong></td>
                <td>{{ $document->name }}</td>
            </tr>
            <tr>
                <td><strong>Tel&eacute;fono:</strong></td>
                <td>{{ $document->phone }}</td>
            </tr>
            <tr>
                <td><strong>e-mail</strong>:</td>
                <td>{{ $document->email }}</td>
            </tr>
            <tr>
                <td><strong>Opción reservada</strong>:</td>
                <td>{{ $document->sports_installations_resource->sports_installations_resources_group->name . ' - ' . $document->sports_installations_resource->name }}</td>
            </tr>
            <tr>
                <td><strong>Fecha y hora reservadas</strong>:</td>
                <td>{{ $document->from_date->format("d/m/Y H:i") }} - {{ $document->to_date->format("H:i") }}</td>
            </tr>
            <tr>
                <td><strong>Código de reserva</strong>:</td>
                <td><barcode code="{{ $qr_data }}" type="QR" class="barcode" size="2.0" error="M"></barcode></td>
            </tr>
        </tbody>
    </table>
    <p align="center">&nbsp;</p>
    <p align="center">{{ $data['townhall']->town }}, {{ $document->created_at->format("j")." de ".$document->created_at->locale(app()->getLocale())->monthName." de ".$document->created_at->format("Y") }}</p>
    {!! $document->sports_installations_resource->sports_installations_resources_group->sports_installation->information !!}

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
