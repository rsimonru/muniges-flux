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
        @endphp
        <h3 style="width: 100%; text-align: center;">
            <label><strong>Listado de reservas/entradas del {{ $data['from_date']->format('d/m/Y') }} al {{ $data['to_date']->format('d/m/Y') }}, {{ $data['installation']->name }}</strong></label>
        </h3>
        <p>{!! $document['reservations_table'] !!}</p>
        <p>{!! $document['totals_table'] !!}</p>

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
