<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\StaffEmployee;

class StaffEmployeesExport extends ExcelExport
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
            ['title' => __('generic.address'), 'type' => 'string', 'width' => 35],
            ['title' => __('generic.town'), 'type' => 'string', 'width' => 20],
            ['title' => __('generic.province'), 'type' => 'string', 'width' => 20],
            ['title' => __('generic.zip'), 'type' => 'string', 'width' => 10],
            ['title' => __('generic.email'), 'type' => 'string', 'width' => 30],
            ['title' => __('generic.phone'), 'type' => 'string', 'width' => 15],
            ['title' => __('generic.mobile'), 'type' => 'string', 'width' => 15],
            ['title' => trans_choice('staff.areas', 2), 'type' => 'string', 'width' => 30],
            ['title' => trans_choice('generic.states', 1), 'type' => 'string', 'width' => 15],
            ['title' => __('generic.created'), 'type' => 'DD/MM/YYYY', 'width' => 15],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->surname,
            $record->name,
            $record->address,
            $record->town,
            $record->province,
            $record->zip,
            $record->email,
            $record->phone,
            $record->mobile,
            $record->areas->pluck('description')->implode(','),
            $record->state?->description,
            $record->created_at ? $record->created_at->format('Y-m-d') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = StaffEmployee::select('staff_employees.*')
            ->leftJoin('staff_employees_areas as sea', 'sea.employees_id', 'staff_employees.id')
            ->with(['areas', 'state'])
            ->groupBy('staff_employees.id');
        $this->query = StaffEmployee::dlApplyFilters($this->query, $this->filters);
        $this->query->orderBy('staff_employees.surname', 'asc');
    }
}
