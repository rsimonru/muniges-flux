<?php

use App\Exports\PermissionsExport;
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
        $this->filter_name = 'admin-permissions';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'name';
        $this->sortDirection = $this->filter['order'] ?? 'asc';
    }

    /**
     * Get the permissions list
     */
    public function with(): array
    {
        $this->getFilters();
        return [
            'permissions' => $this->getPermissions(),
        ];
    }

    /**
     * Get filtered and sorted permissions
     */
    public function getPermissions()
    {
        $this->filter_component = [
            'class' => 'permission',
        ];
        $permissions = Permission::emtGet(
            records_in_page: 20,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
            with: ['permission_level'],
            withCount: ['users', 'groups']
        );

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
        $file_name = 'Permisos.xlsx';
        $export = new PermissionsExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('generic.permissions', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => 'Admin', 'url' => null],
            ['label' => trans_choice('generic.permissions',2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="calendar" href="{{ route('admin.permissions.create') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>
        <!-- Permissions Table (Flux component) -->
        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$permissions">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'name'" :direction="$sortDirection" wire:click="sortBy('name')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center" >{{ __('generic.type') }}</flux:table.column>
                    <flux:table.column align="center" >{{ trans_choice('generic.users', 2) }}</flux:table.column>
                    <flux:table.column align="center" >{{ trans_choice('general.groups', 2) }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'created_at'" :direction="$sortDirection" wire:click="sortBy('created_at')">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($permissions as $permission)
                        <flux:table.row :key="$permission->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $permission->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('admin.permissions.edit', $permission->id)" wire:navigate>
                                {{ $permission->description }}
                            </flux:table.cell>

                            <flux:table.cell>{{ $permission->permission_level->name ?? ''}}</flux:table.cell>

                            <flux:table.cell class="text-center">
                                <flux:badge color="blue" size="sm">
                                    {{ $permission->users_count }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell class="text-center">
                                <flux:badge color="blue" size="sm">
                                    {{ $permission->groups_count }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:tooltip :content="$permission->created_at ? $permission->created_at->format('Y-m-d H:i') : ''">
                                    {{ $permission->created_at ? $permission->created_at->format('d-m-Y H:i') : '' }}
                                </flux:tooltip>
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="flex gap-2 justify-end">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('admin.permissions.edit', $permission->id)" wire:navigate />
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
    </x-documents.layout>
</section>
