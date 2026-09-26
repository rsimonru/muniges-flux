<?php

use App\Exports\SchedulesExport;
use App\Models\Schedule;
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
        $this->filter_name = 'admin-schedules';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'name';
        $this->sortDirection = $this->filter['order'] ?? 'asc';
    }

    /**
     * Get the schedules list
     */
    public function with(): array
    {
        $this->getFilters();
        return [
            'schedules' => $this->getSchedules(),
        ];
    }

    /**
     * Get filtered and sorted schedules
     */
    public function getSchedules()
    {
        $schedules = Schedule::emtGet(
            records_in_page: 20,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
            withCount: ['users', 'groups', 'schedules_appointments']
        );

        return $schedules;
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
        $file_name = 'Agendas.xlsx';
        $export = new SchedulesExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

    public function doDelete(): void
    {
        if ($this->deleteId) {
            $schedule = Schedule::find($this->deleteId);
            if ($schedule) {
                $schedule->delete();
                Flux::toast(variant: 'danger', text: __('admin.schedule_deleted'));
                $this->dispatch('$refresh'); // Refresh computed property
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('generic.schedules', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => 'Admin', 'url' => null],
            ['label' => trans_choice('generic.schedules',2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="calendar" href="{{ route('admin.schedules.create') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>
        <!-- Schedules Table (Flux component) -->
        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$schedules">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'name'" :direction="$sortDirection" wire:click="sortBy('name')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center" >{{ trans_choice('generic.users', 2) }}</flux:table.column>
                    <flux:table.column align="center" >{{ trans_choice('general.groups', 2) }}</flux:table.column>
                    <flux:table.column align="center" >{{ trans_choice('general.events', 2) }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'created_at'" :direction="$sortDirection" wire:click="sortBy('created_at')">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($schedules as $schedule)
                        <flux:table.row :key="$schedule->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $schedule->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('admin.schedules.edit', $schedule->id)" wire:navigate>
                                <div class="flex items-center gap-3">
                                    <flux:badge variant="solid" :color="$schedule->color">&nbsp;&nbsp;&nbsp;&nbsp;</flux:badge>
                                        {{ $schedule->description }}
                                    </div>
                                </div>
                            </flux:table.cell>

                            <flux:table.cell class="text-center">
                                <flux:badge color="blue" size="sm">
                                    {{ $schedule->users_count }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell class="text-center">
                                <flux:badge color="blue" size="sm">
                                    {{ $schedule->groups_count }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell class="text-center">
                                <flux:badge color="blue" size="sm">
                                    {{ $schedule->schedules_appointments_count }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:tooltip :content="$schedule->created_at ? $schedule->created_at->format('Y-m-d H:i') : ''">
                                    {{ $schedule->created_at ? $schedule->created_at->format('d-m-Y H:i') : '' }}
                                </flux:tooltip>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="flex gap-2 justify-end">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('admin.schedules.edit', $schedule->id)" wire:navigate />
                                    @if($schedule->schedules_appointments_count == 0)
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            icon="trash"
                                            x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $schedule->id }};"
                                            tooltip="{{ __('generic.button_delete') }}"
                                        />
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4">
                                <div class="flex flex-col items-center gap-2 py-8">
                                    <flux:icon.users class="size-12" variant="outline" />
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ __('generic.no_records_found') }}
                                    </p>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:checkbox.group>
        <x-slot:modals>
            <x-delete-modal wire:model="showDeleteModal" />
        </x-slot:modals>
    </x-documents.layout>
</section>
