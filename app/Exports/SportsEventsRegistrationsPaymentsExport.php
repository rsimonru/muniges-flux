<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\SportsEventsRegistrationsPayment;

class SportsEventsRegistrationsPaymentsExport extends ExcelExport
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
            ['title' => 'ID', 'type' => 'integer', 'width' => 10],
            ['title' => trans_choice('sports.activities', 2), 'type' => 'string', 'width' => 40],
            ['title' => trans_choice('generic.groups', 2), 'type' => 'string', 'width' => 20],
            ['title' => trans_choice('sports.payments', 1), 'type' => 'string', 'width' => 25],
            ['title' => trans_choice('generic.states', 1), 'type' => 'string', 'width' => 20],
            ['title' => __('generic.name'), 'type' => 'string', 'width' => 40],
            ['title' => __('generic.thirdparty'), 'type' => 'string', 'width' => 40],
            ['title' => __('sports.vat'), 'type' => 'string', 'width' => 20],
            ['title' => __('generic.amount'), 'type' => 'euro', 'width' => 20],
            ['title' => __('generic.billing_code'), 'type' => 'string', 'width' => 15],
            ['title' => __('treasury.payment_data'), 'type' => 'string', 'width' => 40],
            ['title' => __('generic.phone'), 'type' => 'string', 'width' => 20],
            ['title' => __('generic.email'), 'type' => 'string', 'width' => 35],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $groups = [];
        $activities = [];
        foreach ($record->sports_events_registration->sports_events_registrations_activities_all as $activity) {
            $groups[] = $activity->group_name;
            $activities[] = $activity->sports_events_activity->name.(($activity->states_id == config('states.inactive')) ? ' (Baja: '.$activity->withdrawl_date->format(config('locale.languages.'.app()->getLocale().'.5')).')' : '');
        }
        $records = [
            $record->id,
            implode(PHP_EOL, $activities),
            implode(PHP_EOL, $groups),
            $record->sports_events_payment->description,
            $record->treasury_billing_code->state->description,
            $record->sports_events_registration->surname.', '.$record->sports_events_registration->name,
            $record->treasury_billing_code->thirdparty,
            $record->treasury_billing_code->vat,
            $record->treasury_billing_code->amount,
            $record->treasury_billing_code->code,
            $record->treasury_billing_code->payment_data,
            $record->sports_events_registration->phone,
            $record->sports_events_registration->email,
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = SportsEventsRegistrationsPayment::select('*')
            ->with('treasury_billing_code', 'sports_events_registration.sports_events_registrations_activities_all.sports_events_activity');
        $this->query = SportsEventsRegistrationsPayment::dlApplyFilters($this->query, $this->filters);
    }
}
