<?php

namespace App\Exports;

use App\Classes\ExcelExport;
use App\Models\SocialServicesFile;

class SocialServicesFilesExport extends ExcelExport
{
    public function __construct($filters)
    {
        $this->jobLimit = 2000;
        parent::__construct($filters);
    }

    public function headings(): array
    {
        $headers = [
            ['title' => trans_choice('social-services.files', 1), 'type' => 'string', 'width' => 15],
            ['title' => __('generic.name'), 'type' => 'string', 'width' => 30],
            ['title' => __('generic.surname'), 'type' => 'string', 'width' => 30],
            ['title' => __('social-services.ubication'), 'type' => 'string', 'width' => 30],
            ['title' => __('generic.observations'), 'type' => 'string', 'width' => 40],
            ['title' => __('generic.created'), 'type' => 'DD/MM/YYYY', 'width' => 15],
        ];

        return $headers;
    }

    public function map($record): array
    {
        $records = [
            $record->file_number,
            $record->name,
            $record->surname,
            $record->ubication,
            $record->observations,
            $record->created_at ? $record->created_at->format('Y-m-d') : '',
        ];

        return $records;
    }

    public function setQuery()
    {
        $this->query = SocialServicesFile::select('social_services_files.*');
        $this->query = SocialServicesFile::dlApplyFilters($this->query, $this->filters);
        $this->query->orderBy('social_services_files.file_order', 'desc');
    }
}
