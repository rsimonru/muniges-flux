<?php

use App\Exports\ServicesEventsExport;
use App\Models\Select;
use App\Models\ServicesEvent;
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
        $this->filter_name = 'services-events';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'services_events.created_at';
        $this->sortDirection = $this->filter['order'] ?? 'desc';
        $this->initValues();
    }

    public function initValues(): void
    {
        if (empty($this->filter['date'])) {
            $this->filter['date'] = [
                null,
                now()->subMonths(12)->format('Y-m-d'),
                now()->format('Y-m-d'),
            ];
        }
    }

    /**
     * Get the events list
     */
    public function with(): array
    {
        $this->getFilters();

        return [
            'events' => $this->getEvents(),
            'categories' => Select::emtGet('services_categories'),
            'states' => Select::emtGet('states', ServicesEvent::class),
            'assigned_users' => Select::emtGet('services_events_assigned_users'),
        ];
    }

    /**
     * Get filtered and sorted events
     */
    public function getEvents()
    {
        $filters = $this->getMergeFilters();
        $filters['townhalls_id'] = session('townhall_id');

        $events = ServicesEvent::emtGet(
            records_in_page: $this->filter['iPerPage'] ?? config('constants.pagination.DEFAULT_PAGE_RECORDS'),
            filters: $filters,
            sort: [$this->sortByField => $this->sortDirection],
        );

        return $events;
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
        $file_name = 'Incidencias.xlsx';
        $filters = $this->getMergeFilters();
        $filters['townhalls_id'] = session('townhall_id');
        $export = new ServicesEventsExport($filters);
        $export->fileName = $file_name;
        return $export->download();
    }

    public function doDelete(): void
    {
        if ($this->deleteId) {
            $event = ServicesEvent::find($this->deleteId);
            if ($event) {
                $event->delete();
                Flux::toast(variant: 'danger', text: __('services.event_deleted'));
                $this->dispatch('$refresh');
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('services.events', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.description')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => trans_choice('services.services', 2), 'url' => null],
            ['label' => trans_choice('services.events', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="plus" href="{{ route('services.event-new') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$events">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'services_events.id'" :direction="$sortDirection" wire:click="sortBy('services_events.id')">#</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'services_events.description'" :direction="$sortDirection" wire:click="sortBy('services_events.description')">{{ __('generic.description') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'services_events.address'" :direction="$sortDirection" wire:click="sortBy('services_events.address')">{{ __('generic.address') }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('services.categories', 1) }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('generic.states', 1) }}</flux:table.column>
                    <flux:table.column align="center">{{ __('services.assigned_to') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'services_events.created_at'" :direction="$sortDirection" wire:click="sortBy('services_events.created_at')" class="hidden md:table-cell">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($events as $event)
                        <flux:table.row :key="$event->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $event->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">{{ $event->id }}</flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('services.events.edit', $event->id)" wire:navigate>
                                {{ $event->description }}
                            </flux:table.cell>
                            <flux:table.cell>{{ $event->address }}</flux:table.cell>
                            <flux:table.cell class="text-center">{{ $event->services_category?->description }}</flux:table.cell>
                            <flux:table.cell class="text-center">
                                <flux:badge :color="$event->state?->class === 'success' ? 'green' : ($event->state?->class === 'danger' ? 'red' : 'amber')">
                                    {{ $event->state?->description }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">{{ $event->assigned_user?->name ?? __('services.unassigned') }}</flux:table.cell>
                            <flux:table.cell class="text-center hidden md:table-cell">{{ $event->created_at?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-2 justify-center">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('services.events.edit', $event->id)" wire:navigate />
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        icon="trash"
                                        x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $event->id }};"
                                        tooltip="{{ __('generic.button_delete') }}"
                                    />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9">
                                <div class="flex flex-col items-center gap-2 py-8">
                                    <flux:icon.users class="size-12" variant="outline" />
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ __('services.no_events') }}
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

                    <flux:select wire:model="filter.categories_id" variant="listbox" label="{{ trans_choice('services.categories', 1) }}"
                        clearable placeholder="{{ __('services.choose_category') }}">
                        @foreach ($categories as $option)
                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model="filter.states_ids" variant="listbox" multiple label="{{ trans_choice('generic.states', 1) }}"
                        clearable placeholder="{{ __('generic.choose') }}">
                        @foreach ($states as $option)
                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model="filter.assigned_users" variant="listbox" multiple label="{{ __('services.assigned_to') }}"
                        clearable placeholder="{{ __('generic.choose') }}">
                        @foreach ($assigned_users as $option)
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
            <x-delete-modal wire:model="showDeleteModal" />
        </x-slot:modals>
    </x-documents.layout>
</section>
