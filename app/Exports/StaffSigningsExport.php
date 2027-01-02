<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\StaffSigning;

class StaffSigningsExport extends ExcelExport
{
    public function __construct($filters)
    {
        $this->jobLimit = 2000;
        parent::__construct($filters);
    }

    public function headings(): array
    {
        $headers = [
            ['title' => __('generic.surname'), 'type' => 'string', 'width' => 30],
            ['title' => __('generic.name'), 'type' => 'string', 'width' => 25],
            ['title' => __('generic.date'), 'type' => 'DD/MM/YYYY', 'width' => 15],
            ['title' => __('staff.ckeck_in'), 'type' => 'string', 'width' => 12],
            ['title' => __('staff.ckeck_out'), 'type' => 'string', 'width' => 12],
            ['title' => __('staff.signing_time'), 'type' => 'string', 'width' => 15],
            ['title' => __('staff.balance_time'), 'type' => 'string', 'width' => 15],
            ['title' => __('generic.created'), 'type' => 'DD/MM/YYYY', 'width' => 15],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->employee?->surname,
            $record->employee?->name,
            $record->date ? $record->date->format('Y-m-d') : '',
            $record->sign_at ? $record->sign_at->format('H:i:s') : '',
            $record->clock_out_at ? $record->clock_out_at->format('H:i:s') : '',
            emt_stringTime($record->signing_time),
            emt_stringTime($record->signing_balance),
            $record->created_at ? $record->created_at->format('Y-m-d') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = StaffSigning::select('staff_signings.*')
            ->leftJoin('staff_employees as e', 'e.id', 'staff_signings.employees_id')
            ->with(['employee']);
        $this->query = StaffSigning::dlApplyFilters($this->query, $this->filters);
        $this->query->orderBy('e.surname', 'asc');
    }
}
