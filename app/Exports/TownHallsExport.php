<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\TownHall;

class TownHallsExport extends ExcelExport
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
            ['title' => 'Nombre', 'type' => 'string', 'width' => 30],
            ['title' => 'NIF', 'type' => 'string', 'width' => 15],
            ['title' => 'Dirección', 'type' => 'string', 'width' => 30],
            ['title' => 'Población', 'type' => 'string', 'width' => 30],
            ['title' => 'Provincia', 'type' => 'string', 'width' => 25],
            ['title' => 'Creado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
            ['title' => 'Modificado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->id,
            $record->name,
            $record->vat,
            $record->address,
            $record->town,
            $record->province,
            $record->created_at ? $record->created_at->format('Y-m-d H:i:s') : '',
            $record->updated_at ? $record->updated_at->format('Y-m-d H:i:s') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = TownHall::select('*');
        $this->query = TownHall::dlApplyFilters($this->query, $this->filters);
    }
}
