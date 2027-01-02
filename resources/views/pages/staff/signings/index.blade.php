<?php

use App\Exports\StaffSigningsExport;
use App\Models\Select;
use App\Models\StaffSigning;
use App\Traits\WithFilters;
use App\Traits\WithSorting;
use Flux\Flux;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;
    use WithFilters;
    use WithSorting;

    public array $selected = [];
    public $showDeleteModal = false;

    public function mount() {
        $this->filter_name = 'staff-signings';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'staff_signings.date';
        $this->sortDirection = $this->filter['order'] ?? 'desc';
        $this->initValues();
    }

    public function initValues(): void
    {
        if (empty($this->filter['date'])) {
            $this->filter['date'] = [
                null,
                now()->startOfMonth()->format('Y-m-d'),
                now()->endOfMonth()->format('Y-m-d'),
            ];
        }
    }

    /**
     * Get the signings list
     */
    public function with(): array
    {
        $this->getFilters();

        return [
            'signings' => $this->getSignings(),
            'employees' => Select::emtGet('staff_employees'),
        ];
    }

    /**
     * Get filtered and sorted signings
     */
    public function getSignings()
    {
        $signings = StaffSigning::emtGet(
            records_in_page: 50,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
            with: ['employee'],
        );

        return $signings;
    }

    /**
     * Reset search
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function downloadExcel()
    {
        $file_name = 'Fichajes.xlsx';
        $export = new StaffSigningsExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

    public function doDelete(): void
    {
        $selected = array_filter($this->selected);
        if (! empty($selected)) {
            StaffSigning::whereIn('id', $selected)
                ->where('townhalls_id', session('townhall_id'))
                ->delete();
            Flux::toast(variant: 'danger', text: __('staff.signings_deleted'));
            $this->dispatch('$refresh');
        }
        $this->selected = [];
        $this->showDeleteModal = false;
    }

    public function confirmDelete(): void
    {
        $this->selected = array_filter($this->selected);
        if (! empty($this->selected)) {
            $this->showDeleteModal = true;
        } else {
            Flux::toast(variant: 'warning', text: __('staff.no_signing_selected'));
        }
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('staff.signings', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => __('staff.staff'), 'url' => null],
            ['label' => trans_choice('staff.signings', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="danger" icon="trash" class="cursor-pointer" wire:click="confirmDelete">
                <span class="hidden md:inline">{{ __('generic.button_delete') }}</span>
            </flux:button>
        </x-slot:buttons>

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$signings">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'e.surname'" :direction="$sortDirection" wire:click="sortBy('e.surname')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'staff_signings.date'" :direction="$sortDirection" wire:click="sortBy('staff_signings.date')">{{ __('generic.date') }}</flux:table.column>
                    <flux:table.column align="center">{{ __('staff.ckeck_in') }}</flux:table.column>
                    <flux:table.column align="center">{{ __('staff.ckeck_out') }}</flux:table.column>
                    <flux:table.column align="center">{{ __('staff.signing_time') }}</flux:table.column>
                    <flux:table.column align="center">{{ __('staff.balance_time') }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('staff.periods', 2) }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($signings as $signing)
                        <flux:table.row :key="$signing->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $signing->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold">
                                {{ $signing->employee?->surname }}, {{ $signing->employee?->name }}
                            </flux:table.cell>
                            <flux:table.cell class="text-center">{{ $signing->date?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="text-center">{{ $signing->sign_at?->format('H:i:s') }}</flux:table.cell>
                            <flux:table.cell class="text-center">{{ $signing->clock_out_at?->format('H:i:s') }}</flux:table.cell>
                            <flux:table.cell class="text-center">{{ emt_stringTime($signing->signing_time) }}</flux:table.cell>
                            <flux:table.cell class="text-center {{ $signing->signing_balance < 0 ? 'text-red-600' : '' }}">{{ emt_stringTime($signing->signing_balance) }}</flux:table.cell>
                            <flux:table.cell class="text-center">{{ count($signing->data['periods'] ?? []) ?: 1 }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8">
                                <div class="flex flex-col items-center gap-2 py-8">
                                    <flux:icon.clock class="size-12" variant="outline" />
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ __('staff.no_signings') }}
                                    </p>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:checkbox.group>

        <x-slot:modals>
            <flux:modal name="filter-records" flyout>
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('generic.filter') }}</flux:heading>
                    </div>

                    <flux:select wire:model="filter.employees_id" variant="listbox" :label="trans_choice('staff.employees', 1)"
                        clearable placeholder="{{ __('staff.choose_employee') }}" searchable>
                        @foreach ($employees as $option)
                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div class="flex gap-2">
                        <flux:date-picker wire:model="filter.date.1" :label="__('general.from_date')" locale="es-ES" start-day="1" class="flex-1" />
                        <flux:date-picker wire:model="filter.date.2" :label="__('general.to_date')" locale="es-ES" start-day="1" class="flex-1" />
                    </div>

                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:modal.close>
                            <flux:button size="sm" variant="ghost" wire:click="deleteFilter">{{ __('generic.button_delete_filter') }}</flux:button>
                        </flux:modal.close>
                        <flux:button size="sm" variant="primary" wire:click="searchRecords(true)">
                            {{ __('generic.button_filter') }}
                        </flux:button>
                    </div>
                </div>
            </flux:modal>

            <flux:modal class="md:w-96" wire:model.self="showDeleteModal">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
                        <flux:text class="mt-2">{{ __('generic.confirm_delete') }}</flux:text>
                    </div>
                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:modal.close>
                            <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                        </flux:modal.close>
                        <flux:button variant="danger" wire:click="doDelete">{{ __('generic.button_delete') }}</flux:button>
                    </div>
                </div>
            </flux:modal>
        </x-slot:modals>
    </x-documents.layout>
</section>
