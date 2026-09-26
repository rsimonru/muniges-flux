<?php

use App\Models\Permission;
use App\Models\User;
use App\Models\Level;
use App\Models\Menu;
use App\Models\ModelHasRole;
use App\Models\Role;
use App\Models\RoleHasPermission;
use App\Models\Select;
use Flux\Flux;
use Livewire\Component;
use Spatie\Permission\Models\Role as ModelsRole;

new class extends Component {
    public ?Permission $permission = null;
    public string $name = '';
    public int $level_number = 0;
    public ?int $level_id = null;
    public bool $isEditing = false;
    public string $activeTab = 'users-tab';
    public array $permission_users = [];
    public array $permission_groups = [];
    public string $created_at = '';

    /**
     * Mount the component
     */
    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->permission = Permission::emtGet($id);
            $this->isEditing = true;
            $this->name = $this->permission->description;
            $this->permission_users = ($this->permission) ? $this->permission->users->pluck('id')->toArray() : [];
            $this->permission_groups = ($this->permission) ? $this->permission->groups->pluck('id')->toArray() : [];
            $this->level_number = $this->permission->permission_level->level ?? 0;
            $this->level_id = $this->permission->level_id;
            $this->created_at = $this->permission->created_at?->format('Y-m-d H:i:s') ?? '';
        }
    }

    /**
     * Get component state
     */
    public function with(): array
    {
        return [
            'pageTitle' => $this->isEditing
                ? __('generic.edit_permission')
                : __('generic.create_permission'),
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => null],
                ['label' => trans_choice('generic.permissions', 2), 'url' => route('admin.permissions.index')],
                ['label' => $this->isEditing ? __('generic.edit') : __('generic.new'), 'url' => null],
            ],
            'groups' => $this->groups(),
            'users' => $this->users(),
            'levels' => $this->levels(),
        ];
    }
    public function groups()
    {
        return Role::all();
    }
    public function users()
    {
        return User::emtGet(0,0,['name' => 'asc'], [
            'townhalls_id' => session('townhall_id', null),
            'min_level' => $this->level_number
        ]);
    }
    public function levels()
    {
        return Level::all();
    }

    private function validateRules()
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'level_id' => ['required', 'exists:levels,id'],
        ];

        return $this->validate($rules);
    }

    /**
     * Save permission (create or update)
     */
    public function save(): void
    {
        $validated = $this->validateRules();

        if ($this->isEditing) {
            // Update existing permission
            $this->permission->description = $validated['name'];
            $this->permission->level_id = $validated['level_id'];
            $this->permission->save();
        } else {
            // Create new permission
            $this->permission = Permission::create([
                'description' => $validated['name'],
                'level_id' => $validated['level_id'],
            ]);
        }

        $permission_users =[];
        foreach ($this->permission_users as $permission_user) {
            $permission_user = [
                $permission_user => ['model_type' => User::class]
            ];
        }

        $this->permission->users()->sync($permission_users);
        $this->permission->groups()->sync($this->permission_groups);

        if ($this->isEditing) {
            Flux::toast(variant: 'success', text: __('admin.permission_updated'));
            $this->dispatch('$refresh');
        } else {
            Flux::toast(variant: 'success', text: __('admin.permission_created'));
            $this->redirectRoute('admin.permissions.edit', ['id' => $this->permission->id], navigate: true);
        }
    }

    /**
     * Cancel and return to permissions list
     */
    public function cancel(): void
    {
        $this->redirect(route('admin.permissions.index'), navigate: true);
    }
}; ?>

<section class="w-full h-full">
    <x-document.layout
        :title="$pageTitle"
        :breadcrumbs="$breadcrumbs"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="filled" href="{{ route('admin.permissions.index') }}">
                {{ __('generic.button_cancel') }}
            </flux:button>

            <flux:button type="button" icon="save" size="sm" variant="primary" color="blue" wire:click="save">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>
        <!-- Two-column layout: Form on left, Tabs on right (desktop), stacked on mobile -->
        <div class="flex flex-col gap-6 lg:flex-row h-full">
            <!-- Left Column: Main Form -->
            <div class="w-full lg:w-1/2">
                <form class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Name Field -->
                    <flux:field class="grid col-span-1 lg:col-span-2">
                        <flux:label>{{ __('generic.name') }}</flux:label>
                        <flux:input
                            wire:model="name"
                            type="text"
                            autofocus
                            autocomplete="name"
                            placeholder="{{ __('admin.name_placeholder') }}"
                        />
                        <flux:error name="name" />
                    </flux:field>
                    <flux:select wire:model="level_id" variant="combobox"
                        label="{{ __('generic.type') }}"
                        placeholder="{{ __('generic.choose') }}">
                        @foreach ($levels as $level)
                            <flux:select.option :value="$level->id">{{ $level->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </form>
            </div>

            <!-- Right Column: Tabs (desktop), Below on mobile -->
            <div class="w-full lg:w-1/2 h-full">
                <flux:tab.group class="space-y-6">
                    <flux:tabs wire:model="activeTab">
                        <flux:tab name="users-tab" icon="user">{{ trans_choice('generic.users', 2) }} <flux:badge>{{ count($permission_users) }}</flux:badge></flux:tab>
                        <flux:tab name="groups-tab" icon="users">{{ trans_choice('generic.groups', 2) }}<flux:badge>{{ count($permission_groups) }}</flux:badge></flux:tab>
                    </flux:tabs>

                    <flux:tab.panel name="users-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Users list with vertical scroll -->
                        <flux:checkbox.group wire:model="permission_users">
                            @foreach ($users as $user)
                                <flux:checkbox value="{{ $user['id'] }}" label="{{ $user['name'] }}" />
                            @endforeach
                        </flux:checkbox.group>
                    </flux:tab.panel>
                    <flux:tab.panel name="groups-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Groups list with vertical scroll -->
                        <flux:checkbox.group wire:model="permission_groups">
                            @foreach ($groups as $group)
                                <flux:checkbox value="{{ $group['id'] }}" label="{{ $group['description'] }}" />
                            @endforeach
                        </flux:checkbox.group>
                    </flux:tab.panel>
                </flux:tab.group>
            </div>
        </div>
    </x-document.layout>
</section>
