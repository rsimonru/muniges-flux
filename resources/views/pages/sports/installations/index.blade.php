<?php

use App\Exports\SportsInstallationsExport;
use App\Models\SportsEvent;
use App\Models\SportsInstallation;
use App\Models\Select;
use App\Traits\WithFilters;
use App\Traits\WithSorting;
use Flux\Flux;
use Livewire\Attributes\Computed;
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
        $this->filter_name = 'sports-installations';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'name';
        $this->sortDirection = $this->filter['order'] ?? 'asc';
    }

    /**
     * Get the groups list
     */
    public function with(): array
    {
        $this->getFilters();

        return [
            'installations' => $this->getInstallations(),
        ];
    }

    /**
     * Get filtered and sorted groups
     */
    public function getInstallations()
    {
        $installations = SportsInstallation::emtGet(
            records_in_page: 20,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
            counts: ['sports_installations_resources_groups'],
        );

        return $installations;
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
        $file_name = 'Instalaciones.xlsx';
        $export = new SportsInstallationsExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

    public function doDelete(): void
    {
        if ($this->deleteId) {
            $installation = SportsInstallation::find($this->deleteId);
            if ($installation) {
                $installation->delete();
                Flux::toast(variant: 'danger', text: __('admin.installation_deleted'));
                $this->dispatch('$refresh'); // Refresh computed property
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('sports.installations', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => trans_choice('sports.sports',2), 'url' => null],
            ['label' => trans_choice('sports.installations',2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="users" href="{{ route('sports.installations.create') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>
        <!-- Groups Table (Flux component) -->
        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$installations">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'name'" :direction="$sortDirection" wire:click="sortBy('name')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center" >{{ __('generic.address') }}</flux:table.column>
                    <flux:table.column align="center" >{{ __('sports.icon') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'created_at'" :direction="$sortDirection" wire:click="sortBy('created_at')">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($installations as $installation)
                        <flux:table.row :key="$installation->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $installation->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('sports.installations.edit', $installation->id)" wire:navigate>
                                {{ $installation->name }}
                            </flux:table.cell>

                            <flux:table.cell>
                                {{ $installation->address }}
                            </flux:table.cell>

                            <flux:table.cell class="text-center">
                                @if($installation->icon_class == 'fas fa-basketball-ball')
                                <div class="flex gap-2 justify-center">
                                    <flux:icon.basketball-ball class="size-6" variant="outline" />
                                </div>
                                @else
                                    {{ $installation->icon_class }}
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="text-center">{{ $installation->created_at?->format('d/m/Y') }}</flux:table.cell>

                            <flux:table.cell>
                                <div class="flex gap-2 justify-center">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('sports.installations.edit', $installation->id)" wire:navigate />
                                    @if($installation->sports_installations_resources_groups_count == 0)
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        icon="trash"
                                        x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $installation->id }};"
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
