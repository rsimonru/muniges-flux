<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\Schedule;

class SchedulesExport extends ExcelExport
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
            ['title' => 'Usuarios', 'type' => 'integer', 'width' => 15],
            ['title' => 'Grupos', 'type' => 'integer', 'width' => 15],
            ['title' => 'Eventos', 'type' => 'integer', 'width' => 15],
            ['title' => 'Creado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
            ['title' => 'Modificado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->id,
            $record->description,
            $record->users_count,
            $record->groups_count,
            $record->schedules_appointments_count,
            $record->updated_at ? $record->updated_at->format('Y-m-d H:i:s') : '',
            $record->created_at ? $record->created_at->format('Y-m-d H:i:s') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = Schedule::select('schedules.*')
            ->where('schedules.townhalls_id', session('townhall_id', 0))
            ->withCount('users', 'groups', 'schedules_appointments');
        $this->query = Schedule::dlApplyFilters($this->query, $this->filters);
    }
}
