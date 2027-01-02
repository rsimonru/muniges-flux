<?php

use App\Exports\StaffEmployeesExport;
use App\Models\Select;
use App\Models\StaffEmployee;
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
    public $deleteId = null;

    public function mount() {
        $this->filter_name = 'staff-employees';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'staff_employees.surname';
        $this->sortDirection = $this->filter['order'] ?? 'asc';
    }

    /**
     * Get the employees list
     */
    public function with(): array
    {
        $this->getFilters();

        return [
            'employees' => $this->getEmployees(),
            'signings' => $this->getSigningsSummary(),
            'areas' => Select::emtGet('staff_areas'),
            'states' => Select::emtGet('states', StaffEmployee::class),
        ];
    }

    /**
     * Get filtered and sorted employees
     */
    public function getEmployees()
    {
        $employees = StaffEmployee::emtGet(
            records_in_page: 20,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
        );

        return $employees;
    }

    /**
     * Get signings summary for current month
     */
    public function getSigningsSummary()
    {
        $last_signing = StaffSigning::orderBy('sign_at', 'desc')->first();
        if ($last_signing) {
            return StaffSigning::emtGetSummary([
                'townhalls_id' => session('townhall_id'),
                'date' => ['sign_at', $last_signing->sign_at->startOfMonth(), $last_signing->sign_at->endOfMonth()],
            ], -1, ['staff_signings.employees_id'])->keyBy('employees_id');
        }

        return [];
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
        $file_name = 'Empleados.xlsx';
        $export = new StaffEmployeesExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

    public function doDelete(): void
    {
        if ($this->deleteId) {
            $employee = StaffEmployee::find($this->deleteId);
            if ($employee) {
                $employee->delete();
                Flux::toast(variant: 'danger', text: __('staff.employee_deleted'));
                $this->dispatch('$refresh');
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('staff.employees', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => __('staff.staff'), 'url' => null],
            ['label' => trans_choice('staff.employees', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="plus" href="{{ route('staff.employee-new') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$employees">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'staff_employees.surname'" :direction="$sortDirection" wire:click="sortBy('staff_employees.surname')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('staff.areas', 2) }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('generic.states', 1) }}</flux:table.column>
                    <flux:table.column align="center" class="hidden md:table-cell">{{ __('staff.signing_time') }}</flux:table.column>
                    <flux:table.column align="center" class="hidden md:table-cell">{{ __('staff.balance_time') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'staff_employees.created_at'" :direction="$sortDirection" wire:click="sortBy('staff_employees.created_at')" class="hidden md:table-cell">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($employees as $employee)
                        <flux:table.row :key="$employee->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $employee->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('staff.employees.edit', $employee->id)" wire:navigate>
                                {{ $employee->surname }}, {{ $employee->name }}
                                @if($employee->position)
                                    <br><span class="text-xs text-zinc-500 font-normal">{{ $employee->position }}</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-2">
                                    <flux:badge size="sm" color="sky">{{ count($employee->areas) }}</flux:badge>
                                    <span class="text-sm">{{ $employee->areas->pluck('description')->implode(', ') }}</span>
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">
                                <flux:badge size="sm" :color="$employee->state?->class ?? 'zinc'">{{ $employee->state?->description }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-center hidden md:table-cell">
                                {{ isset($signings[$employee->id]) ? emt_stringTime($signings[$employee->id]->signing_time) : '' }}
                            </flux:table.cell>
                            <flux:table.cell class="text-center hidden md:table-cell {{ isset($signings[$employee->id]) && $signings[$employee->id]->signing_balance < 0 ? 'text-red-600' : '' }}">
                                {{ isset($signings[$employee->id]) ? emt_stringTime($signings[$employee->id]->signing_balance) : '' }}
                            </flux:table.cell>
                            <flux:table.cell class="text-center hidden md:table-cell">{{ $employee->created_at?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-2 justify-center">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('staff.employees.edit', $employee->id)" wire:navigate />
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        icon="trash"
                                        x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $employee->id }};"
                                        tooltip="{{ __('generic.button_delete') }}"
                                    />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8">
                                <div class="flex flex-col items-center gap-2 py-8">
                                    <flux:icon.users class="size-12" variant="outline" />
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ __('staff.no_employees') }}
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

                    <flux:select wire:model="filter.areas_id" variant="listbox" :label="trans_choice('staff.areas', 1)"
                        clearable placeholder="{{ __('staff.choose_area') }}">
                        @foreach ($areas as $option)
                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model="filter.states_ids" variant="listbox" multiple :label="trans_choice('generic.states', 1)"
                        clearable placeholder="{{ __('generic.choose_state') }}">
                        @foreach ($states as $option)
                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>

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
            <x-delete-modal wire:model="showDeleteModal" />
        </x-slot:modals>
    </x-documents.layout>
</section>
