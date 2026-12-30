<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\CementeryDeath;

class CementeryDeathsExport extends ExcelExport
{
    public function __construct($filters)
    {
        $this->jobLimit = 2000;
        parent::__construct($filters);
    }

    public function headings(): array
    {
        $headers = [
            ['title' => 'ID', 'type' => 'integer', 'width' => 10],
            ['title' => __('generic.name'), 'type' => 'string', 'width' => 40],
            ['title' => __('generic.address'), 'type' => 'string', 'width' => 40],
            ['title' => trans_choice('services.types', 1), 'type' => 'string', 'width' => 30],
            ['title' => __('services.death_date'), 'type' => 'DD/MM/YYYY', 'width' => 15],
            ['title' => __('generic.created'), 'type' => 'DD/MM/YYYY', 'width' => 15],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->id,
            $record->deceased_name,
            $record->deceased_address,
            $record->cementery_services_type?->description,
            $record->death_date ? $record->death_date->format('Y-m-d') : '',
            $record->created_at ? $record->created_at->format('Y-m-d') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = CementeryDeath::select('cementery_deaths.*')
            ->leftJoin('cementery_services_types as t', 't.id', 'cementery_deaths.types_id');
        $this->query = CementeryDeath::dlApplyFilters($this->query, $this->filters);
        $this->query->orderBy('cementery_deaths.created_at', 'desc');
    }
}
