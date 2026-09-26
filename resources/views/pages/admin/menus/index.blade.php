<?php

use App\Exports\MenusExport;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Select;
use App\Traits\WithFilters;
use App\Traits\WithSorting;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;
    use WithFilters;
    use WithSorting;

    public array $selected = [];

    public function mount() {
        $this->filter_name = 'admin-menus';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'name';
        $this->sortDirection = $this->filter['order'] ?? 'asc';
    }

    /**
     * Get the menus list
     */
    public function with(): array
    {
        $this->getFilters();
        return [
            'menus' => $this->getMenus(),
            'permissions' => $this->getPermissions(),
        ];
    }

    /**
     * Get filtered and sorted menus
     */
    public function getMenus()
    {
        $menus = Menu::emtGet(
            records_in_page: 100,
            filters: $this->getMergeFilters(),
            // sort: [$this->sortByField => $this->sortDirection],
            sort: ['pmenus_id' => 'asc', 'deep' => 'asc', 'order' => 'asc'],
            with: ['permission']
        );

        return $menus;
    }
    public function getPermissions()
    {
        $this->filter_component = [
            'class' => 'model',
        ];
        $permissions = Permission::emtGet(
            records_in_page: -1,
            filters: $this->getMergeFilters(),
            // with: ['users', 'groups'],
            withCount: ['users', 'groups'],
            keyBy: 'model_id'
        );

        // dd($menus, $permissions->last()->users_count, $permissions->last()->groups_count);

        return $permissions;
    }

    #[Computed]
    public function levels()
    {
        return Select::emtGet('levels');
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
        $file_name = 'Menus.xlsx';
        $export = new MenusExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('generic.menus', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => 'Admin', 'url' => null],
            ['label' => trans_choice('generic.menus',2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
        </x-slot:buttons>
        <!-- Menus Table (Flux component) -->
        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$menus">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center">{{ __('generic.type') }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('generic.users', 2) }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('general.groups', 2) }}</flux:table.column>
                    <flux:table.column align="center">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($menus as $menu)
                        <flux:table.row :key="$menu->id" class="{{ empty($menu->route) ? 'bg-blue-100 dark:bg-zinc-700' : '' }}">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $menu->id }}" />
                                </div>
                            </flux:table.cell>
                            @if (!empty($menu->route))
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('admin.menus.edit', $menu->permission->id)" wire:navigate>
                                <div class="flex gap-2 align-middle">
                                    @if ($menu->hero_icon)
                                        <flux:icon icon="{{ str_replace('heroicon-o-', '', $menu->hero_icon) }}" />
                                    @endif

                                    <span>{{ $menu->description }}</span>
                                </div>
                            </flux:table.cell>
                            @else
                            <flux:table.cell class="font-semibold cursor-pointer">
                                <div class="flex gap-2 align-middle">
                                    @if ($menu->hero_icon)
                                        <flux:icon icon="{{ str_replace('heroicon-o-', '', $menu->hero_icon) }}" />
                                    @endif

                                    <span>{{ $menu->description }}</span>
                                </div>
                            </flux:table.cell>
                            @endif

                            <flux:table.cell>{{ $menu->level}}</flux:table.cell>

                            <flux:table.cell class="text-center">
                                @if (!empty($menu->route))
                                <flux:badge color="blue" size="sm">
                                    {{ $permissions[$menu->id]->users_count ?? 0 }}
                                </flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell class="text-center">
                                @if (!empty($menu->route))
                                <flux:badge color="blue" size="sm">
                                    {{ $permissions[$menu->id]->groups_count ?? 0 }}
                                </flux:badge>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:tooltip :content="$menu->created_at ? $menu->created_at->format('Y-m-d H:i') : ''">
                                    {{ $menu->created_at ? $menu->created_at->format('d-m-Y H:i') : '' }}
                                </flux:tooltip>
                            </flux:table.cell>

                            <flux:table.cell>
                                @if (!empty($menu->route))
                                <div class="flex gap-2 justify-end">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('admin.menus.edit', $menu->id)" wire:navigate />
                                </div>
                                @endif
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
    </x-documents.layout>
</section>
