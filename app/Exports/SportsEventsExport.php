<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\SportsEvent;

class SportsEventsExport extends ExcelExport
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
            ['title' => 'Nombre', 'type' => 'string', 'width' => 40],
            ['title' => 'Desde', 'type' => 'DD/MM/YYYY', 'width' => 25],
            ['title' => 'Hasta', 'type' => 'DD/MM/YYYY', 'width' => 25],
            ['title' => 'Inscrip. desde', 'type' => 'DD/MM/YYYY', 'width' => 25],
            ['title' => 'Inscrip. hasta', 'type' => 'DD/MM/YYYY', 'width' => 25],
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
            $record->from_date->format('Y-m-d'),
            $record->to_date->format('Y-m-d'),
            $record->inscription_from->format('Y-m-d'),
            $record->inscription_to->format('Y-m-d'),
            $record->created_at ? $record->created_at->format('Y-m-d H:i:s') : '',
            $record->updated_at ? $record->updated_at->format('Y-m-d H:i:s') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = SportsEvent::select('*');
        $this->query = SportsEvent::dlApplyFilters($this->query, $this->filters);
    }
}
