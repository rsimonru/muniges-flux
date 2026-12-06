<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\SportsEventsRegistration;

class SportsEventsRegistrationsExport extends ExcelExport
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
            ['title' => 'Secuenciales', 'type' => 'integer', 'width' => 20],
            ['title' => 'Grupos', 'type' => 'string', 'width' => 20],
            ['title' => 'Actividades', 'type' => 'string', 'width' => 40],
            ['title' => 'Fechas de inscripción', 'type' => 'string', 'width' => 25],
            ['title' => 'Descuentos de inscripción', 'type' => 'string', 'width' => 25],
            ['title' => 'Descuentos periódicos', 'type' => 'string', 'width' => 25],
            ['title' => 'Nombre', 'type' => 'string', 'width' => 20],
            ['title' => 'Apellido', 'type' => 'string', 'width' => 30],
            ['title' => 'DNI/NIE', 'type' => 'string', 'width' => 15],
            ['title' => 'Fecha nac.', 'type' => 'DD/MM/YYYY', 'width' => 20],
            ['title' => 'Dirección', 'type' => 'string', 'width' => 30],
            ['title' => 'Población', 'type' => 'string', 'width' => 35],
            ['title' => 'Código Postal', 'type' => 'string', 'width' => 15],
            ['title' => 'Provincia', 'type' => 'string', 'width' => 20],
            ['title' => 'Nombre tutor', 'type' => 'string', 'width' => 35],
            ['title' => 'DNI/NIE tutor', 'type' => 'string', 'width' => 35],
            ['title' => 'Creado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
            ['title' => 'Modificado', 'type' => 'DD/MM/YYYY HH:MM', 'width' => 20],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $sequentials = [];
        $groups = [];
        $activities = [];
        $registration_dates = [];
        $registration_discounts = [];
        $periodic_discounts = [];
        foreach ($record->sports_events_registrations_activities_all as $activity) {
            // $sequentials .= $activity->sequential . PHP_EOL;
            $groups[] = $activity->group_name;
            $activities[] = $activity->sports_events_activity->name.(($activity->states_id == config('states.inactive')) ? ' (Baja: '.$activity->withdrawl_date->format(config('locale.languages.'.app()->getLocale().'.5')).')' : '');
            $registration_dates[] = $activity->registration_date->format(config('locale.languages.'.app()->getLocale().'.5'));
            $registration_discounts[] = decimal2string($activity->registration_discount);
            $periodic_discounts[] = decimal2string($activity->periodic_discount);
        }
        $records = [
            $record->id,
            $record->sequential,
            implode(PHP_EOL, $groups),
            implode(PHP_EOL, $activities),
            implode(PHP_EOL, $registration_dates),
            implode(PHP_EOL, $registration_discounts),
            implode(PHP_EOL, $periodic_discounts),
            $record->name,
            $record->surname,
            $record->vat,
            $record->birthday ? $record->birthday->format('Y-m-d H:i:s') : '',
            $record->address,
            $record->town,
            $record->zip,
            $record->province,
            $record->tutor_name,
            $record->tutor_vat,
            $record->created_at ? $record->created_at->format('Y-m-d H:i:s') : '',
            $record->updated_at ? $record->updated_at->format('Y-m-d H:i:s') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = SportsEventsRegistration::select('*')
            ->with('sports_event', 'sports_events_registrations_activities_all');
        // ->withCount('treasury_banks_accounts_movements')
        $this->query = SportsEventsRegistration::dlApplyFilters($this->query, $this->filters);
    }
}
