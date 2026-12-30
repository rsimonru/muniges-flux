<?php

use App\Exports\CementeryDeathsExport;
use App\Models\CementeryDeath;
use App\Models\Select;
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
        $this->filter_name = 'services-deaths';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'cementery_deaths.created_at';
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
     * Get the deaths list
     */
    public function with(): array
    {
        $this->getFilters();

        return [
            'deaths' => $this->getDeaths(),
            'types' => Select::emtGet('cementery_services_types'),
        ];
    }

    /**
     * Get filtered and sorted deaths
     */
    public function getDeaths()
    {
        $deaths = CementeryDeath::emtGet(
            records_in_page: 50,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
            with: ['cementery_services_type'],
        );

        return $deaths;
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
        $file_name = 'Defunciones.xlsx';
        $export = new CementeryDeathsExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

    public function doDelete(): void
    {
        if ($this->deleteId) {
            $death = CementeryDeath::find($this->deleteId);
            if ($death) {
                $death->delete();
                Flux::toast(variant: 'danger', text: __('services.death_deleted'));
                $this->dispatch('$refresh');
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('services.deaths', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => trans_choice('services.services', 2), 'url' => null],
            ['label' => trans_choice('services.deaths', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="plus" href="{{ route('cementery.death.create') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$deaths">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'cementery_deaths.id'" :direction="$sortDirection" wire:click="sortBy('cementery_deaths.id')">#</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'cementery_deaths.deceased_name'" :direction="$sortDirection" wire:click="sortBy('cementery_deaths.deceased_name')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'cementery_deaths.death_date'" :direction="$sortDirection" wire:click="sortBy('cementery_deaths.death_date')">{{ __('services.death_date') }}</flux:table.column>
                    <flux:table.column align="center">{{ __('generic.address') }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('services.types', 1) }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'cementery_deaths.created_at'" :direction="$sortDirection" wire:click="sortBy('cementery_deaths.created_at')" class="hidden md:table-cell">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($deaths as $death)
                        <flux:table.row :key="$death->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $death->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">{{ $death->id }}</flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('cementery.deaths.edit', $death->id)" wire:navigate>
                                {{ $death->deceased_name }}
                            </flux:table.cell>
                            <flux:table.cell class="text-center">{{ $death->death_date?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>{{ $death->deceased_address }}</flux:table.cell>
                            <flux:table.cell class="text-center">{{ $death->cementery_services_type?->description }}</flux:table.cell>
                            <flux:table.cell class="text-center hidden md:table-cell">{{ $death->created_at?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-2 justify-center">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('cementery.deaths.edit', $death->id)" wire:navigate />
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        icon="trash"
                                        x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $death->id }};"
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
                                        {{ __('services.no_deaths') }}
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

                    <flux:select wire:model="filter.types_id" variant="listbox" label="{{ trans_choice('services.types', 1) }}"
                        clearable placeholder="{{ __('services.choose_type') }}">
                        @foreach ($types as $option)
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
