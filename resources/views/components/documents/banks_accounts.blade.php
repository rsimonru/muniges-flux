<table style="width: 70%; {{ $css_style }}" class="{{ $css_classes }}">
    <tbody>
        @foreach ($accounts as $account)
            <tr class="odd gradeX">
                <td>{{ $account->bank->name }}</td>
                <td class="text-center">{{ $account->iban }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
