<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\TreasuryBanksAccount;

class BankAccountsExport extends ExcelExport
{
    public function __construct($filters)
    {
        // dd($filters);
        $this->jobLimit = 2000;
        parent::__construct($filters);
    }

    public function headings(): array
    {

        $headers = [
            ['title' => 'ID', 'type' => 'integer', 'width' => 15],
            ['title' => 'Banco', 'type' => 'string', 'width' => 30],
            ['title' => 'Nombre', 'type' => 'string', 'width' => 30],
            ['title' => 'IBAN', 'type' => 'string', 'width' => 30],
            ['title' => 'Ordinal', 'type' => 'string', 'width' => 15],
            ['title' => 'Movimientos', 'type' => 'integer', 'width' => 15],
            ['title' => 'Creado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
            ['title' => 'Modificado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->id,
            $record->bank ? $record->bank->name : '',
            $record->alias,
            $record->iban,
            $record->ordinal,
            $record->treasury_banks_accounts_movements_count,
            $record->created_at ? $record->created_at->format('Y-m-d H:i:s') : '',
            $record->updated_at ? $record->updated_at->format('Y-m-d H:i:s') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = TreasuryBanksAccount::select('*')
            ->where('townhalls_id', session('townhall_id', 0))
            ->with('bank')
            ->withCount('treasury_banks_accounts_movements');
        $this->query = TreasuryBanksAccount::dlApplyFilters($this->query, $this->filters);
    }
}
