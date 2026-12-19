@extends('mails.template')

@section('content')
    <table class="email-content" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td>
                <p>{!! $html_content !!}</p>
            </td>
        </tr>
    </table>
@endsection
