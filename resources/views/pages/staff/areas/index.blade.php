<?php

use App\Models\StaffArea;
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
        $this->filter_name = 'staff-areas';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'staff_areas.description->'.app()->getLocale();
        $this->sortDirection = $this->filter['order'] ?? 'asc';
    }

    /**
     * Get the areas list
     */
    public function with(): array
    {
        $this->getFilters();

        return [
            'areas' => $this->getAreas(),
        ];
    }

    /**
     * Get filtered and sorted areas
     */
    public function getAreas()
    {
        $areas = StaffArea::emtGet(
            records_in_page: 20,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
            with: ['employees', 'owners'],
        );

        return $areas;
    }

    /**
     * Reset search
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function doDelete(): void
    {
        if ($this->deleteId) {
            $area = StaffArea::find($this->deleteId);
            if ($area) {
                $area->delete();
                Flux::toast(variant: 'danger', text: __('staff.area_deleted'));
                $this->dispatch('$refresh');
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('staff.areas', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => __('staff.staff'), 'url' => null],
            ['label' => trans_choice('staff.areas', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="plus" href="{{ route('staff.area-new') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$areas">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'staff_areas.description->'.app()->getLocale()" :direction="$sortDirection" wire:click="sortBy('staff_areas.description->'.app()->getLocale())">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('staff.employees', 2) }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('staff.owners', 2) }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'staff_areas.created_at'" :direction="$sortDirection" wire:click="sortBy('staff_areas.created_at')" class="hidden md:table-cell">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($areas as $area)
                        <flux:table.row :key="$area->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $area->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('staff.areas.edit', $area->id)" wire:navigate>
                                {{ $area->description }}
                            </flux:table.cell>
                            <flux:table.cell class="text-center">{{ count($area->employees) }}</flux:table.cell>
                            <flux:table.cell class="text-center">{{ count($area->owners) }}</flux:table.cell>
                            <flux:table.cell class="text-center hidden md:table-cell">{{ $area->created_at?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-2 justify-center">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('staff.areas.edit', $area->id)" wire:navigate />
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        icon="trash"
                                        x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $area->id }};"
                                        tooltip="{{ __('generic.button_delete') }}"
                                    />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6">
                                <div class="flex flex-col items-center gap-2 py-8">
                                    <flux:icon.squares-2x2 class="size-12" variant="outline" />
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ __('staff.no_areas') }}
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
