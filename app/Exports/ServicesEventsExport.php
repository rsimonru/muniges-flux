<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\ServicesEvent;

class ServicesEventsExport extends ExcelExport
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
            ['title' => trans_choice('services.categories', 1), 'type' => 'string', 'width' => 25],
            ['title' => __('generic.description'), 'type' => 'string', 'width' => 50],
            ['title' => __('generic.address'), 'type' => 'string', 'width' => 40],
            ['title' => trans_choice('generic.states', 1), 'type' => 'string', 'width' => 20],
            ['title' => __('services.assigned_to'), 'type' => 'string', 'width' => 25],
            ['title' => __('generic.created'), 'type' => 'DD/MM/YYYY', 'width' => 15],
            ['title' => __('services.closed_at'), 'type' => 'DD/MM/YYYY', 'width' => 15],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->id,
            $record->services_category?->description,
            $record->description,
            $record->address,
            $record->state?->description,
            $record->assigned_user?->name,
            $record->created_at ? $record->created_at->format('Y-m-d') : '',
            $record->closed_at ? $record->closed_at->format('Y-m-d') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = ServicesEvent::select('services_events.*')
            ->join('services_categories as c', 'c.id', 'services_events.categories_id')
            ->join('states as s', 's.id', 'services_events.states_id')
            ->with(['services_category', 'state', 'assigned_user'])
            ->when(isset($this->filters['townhalls_id']) && ! empty($this->filters['townhalls_id']), function ($query) {
                return $query->where('services_events.townhalls_id', $this->filters['townhalls_id']);
            })
            ->when(isset($this->filters['categories_id']) && ! empty($this->filters['categories_id']), function ($query) {
                return $query->where('services_events.categories_id', $this->filters['categories_id']);
            })
            ->when(isset($this->filters['states_ids']) && ! empty($this->filters['states_ids']), function ($query) {
                return $query->whereIn('services_events.states_id', $this->filters['states_ids']);
            })
            ->when(isset($this->filters['search']) && ! empty($this->filters['search']), function ($query) {
                return $query->where('services_events.description', 'like', '%'.$this->filters['search'].'%');
            })
            ->when(isset($this->filters['date']) && ! empty($this->filters['date']), function ($query) {
                return $query->whereBetween('services_events.created_at', $this->filters['date']);
            })
            ->when(isset($this->filters['assigned_users']) && ! empty($this->filters['assigned_users']), function ($query) {
                return $query->whereIn('services_events.assigned_user_id', $this->filters['assigned_users']);
            })
            ->orderBy('services_events.created_at', 'desc');
    }
}
