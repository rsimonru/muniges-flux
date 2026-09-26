<?php

use App\Models\Permission;
use App\Models\User;
use App\Models\Level;
use App\Models\Menu;
use App\Models\ModelHasRole;
use App\Models\Role;
use App\Models\RoleHasPermission;
use App\Models\Schedule;
use Flux\Flux;
use Livewire\Component;
use Spatie\Permission\Models\Role as ModelsRole;

new class extends Component {
    public ?Role $group = null;
    public string $name = '';
    public bool $isEditing = false;
    public string $activeTab = 'users-tab';
    public array $group_permissions = [];
    public array $group_menus = [];
    public array $group_fmenus = [];
    public array $group_users = [];
    public array $group_schedules = [];
    public int $level_number = 0;
    public ?int $level_id = null;
    public string $created_at = '';

    /**
     * Mount the component
     */
    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->group = Role::emtGet($id);
            $this->isEditing = true;
            $this->name = $this->group->description;
            $spatie_role = ModelsRole::find($id);
            $this->group_users = ($spatie_role) ? $spatie_role->users->pluck('id')->toArray() : [];
            $this->group_permissions = ($this->group) ? $this->group->permissions->where('id', '<', 1000)->pluck('id')->toArray() : [];
            $this->group_menus = ($this->group) ? $this->group->submenus->pluck('id')->toArray() : [];
            $this->group_fmenus = ($this->group) ? $this->group->fsubmenus->pluck('id')->toArray() : [];
            $this->group_schedules = ($this->group) ? $this->group->schedules->pluck('id')->toArray() : [];
            $this->level_number = $this->group->level->level;
            $this->level_id = $this->group->level_id;
            $this->created_at = $this->group->created_at?->format('Y-m-d H:i:s') ?? '';
        }
    }

    /**
     * Get component state
     */
    public function with(): array
    {
        return [
            'pageTitle' => $this->isEditing
                ? __('generic.edit_group')
                : __('generic.create_group'),
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => null],
                ['label' => trans_choice('generic.groups', 2), 'url' => route('admin.groups.index')],
                ['label' => $this->isEditing ? __('generic.edit') : __('generic.new'), 'url' => null],
            ],
            'levels' => $this->levels(),
            'users' => $this->users(),
            'menus' => $this->menus(),
            'permissions' => $this->permissions(),
            'schedules' => $this->schedules(),
        ];
    }
    public function levels()
    {
        return Level::all();
    }
    public function users()
    {
        return User::emtGet(0,0,['name' => 'asc'], [
            'townhalls_id' => session('townhall_id', null),
            'min_level' => $this->level_number
        ]);
    }
    public function permissions()
    {
        return Permission::where('class', 'permission')->get();
    }
    public function menus()
    {
        return Menu::emtGetUser(0, 0, session('townhall_id', null), $this->level_number);
    }
    public function schedules()
    {
        return Schedule::emtGet(records_in_page: -1, filters: ['townhalls_id' => session('townhall_id', null)]);
    }

    private function validateRules()
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'level_id' => ['required', 'exists:levels,id'],
        ];

        return $this->validate($rules);
    }
    public function checkGroupLevel()
    {
        $validated = $this->validateRules();

        if ($this->isEditing) {
            $levels = Level::all()->keyBy('id');
            if ($this->level_number > $levels[$validated['level_id']]->level) {
                Flux::modal('confirm-downgrade')->show();
            } else {
                $this->save($validated);
            }
        } else {
            $this->save($validated);
        }
    }
    /**
     * Save group (create or update)
     */
    public function save(?array $validated = null): void
    {
        if (empty($validated)) {
            $validated = $this->validateRules();
        }


        $levels = Level::all()->keyBy('id');
        $this->level_number = $levels[$this->level_id]->level;

        if ($this->isEditing) {
            // Update existing group
            $this->group->name = session('townhall_id', null) .'-'. $validated['name'];
            $this->group->description = $validated['name'];
            $this->group->level_id = $validated['level_id'];
            $this->group->save();
        } else {
            // Create new group
            $this->group = Role::create([
                'name' => session('townhall_id', null) .'-'. $validated['name'],
                'description' => $validated['name'],
                'level_id' => $validated['level_id'],
                'townhall_id' => session('townhall_id', null),
                'guard_name' => 'web',
            ]);
        }


        $group_menus = $this->group_permissions;
        foreach ($this->group_fmenus as $group_fmenu) {
            $group_fmenu = $group_fmenu * 1;
            $group_menus[$group_fmenu] = ['favorite' => 1];
        }
        foreach ($this->group_menus as $group_menu) {
            $group_menu = $group_menu * 1;
            if (in_array($group_menu, $this->group_fmenus)) {
                $group_menus[$group_menu] = ['favorite' => 1];
            } else {
                $group_menus[$group_menu] = ['favorite' => 0];
            }
        }
        $this->group->permissions()->sync($group_menus);
        $this->group->users()->sync($this->group_users);
        $this->group->schedules()->sync($this->group_schedules);

        $users_ids = User::select('users.*')
            ->join('users_town_halls as uth', 'uth.users_id', 'users.id')
            ->join('levels as l', 'l.id', 'uth.level_id')
            ->where('uth.townhalls_id', session('townhall_id', null))
            ->where('l.level', '<', $this->level_number)
            ->get()->keyBy('id')->keys()->all();
        ModelHasRole::where('role_id', $this->group->id)->where('model_type', User::class)->whereIn('model_id', $users_ids)->delete();

        $permissions_ids = Permission::where('level', '>', $this->level_number)->get()->keyBy('id')->keys()->all();
        RoleHasPermission::where('role_id', $this->group->id)->whereIn('permission_id', $permissions_ids)->delete();

        if ($this->isEditing) {
            Flux::toast(variant: 'success', text: __('admin.group_updated'));
            $this->dispatch('$refresh');
        } else {
            Flux::toast(variant: 'success', text: __('admin.group_created'));
            $this->redirectRoute('admin.groups.edit', ['id' => $this->group->id], navigate: true);
        }
    }

    /**
     * Cancel and return to groups list
     */
    public function cancel(): void
    {
        $this->redirect(route('admin.groups.index'), navigate: true);
    }
}; ?>

<section class="w-full h-full">
    <x-document.layout
        :title="$pageTitle"
        :breadcrumbs="$breadcrumbs"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="filled" href="{{ route('admin.groups.index') }}">
                {{ __('generic.button_cancel') }}
            </flux:button>

            <flux:button type="button" icon="save" size="sm" variant="primary" color="blue" wire:click="checkGroupLevel">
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
                        <flux:tab name="users-tab" icon="users">{{ trans_choice('generic.users', 2) }} <flux:badge>{{ count($group_users) }}</flux:badge></flux:tab>
                        <flux:tab name="menus-tab" icon="bars-3">{{ trans_choice('generic.menus', 2) }}<flux:badge>{{ count($group_menus) }}</flux:badge></flux:tab>
                        <flux:tab name="permissions-tab" icon="key">{{ trans_choice('generic.permissions', 2) }}<flux:badge>{{ count($group_permissions) }}</flux:badge></flux:tab>
                        <flux:tab name="schedules-tab" icon="calendar">{{ trans_choice('generic.schedules', 2) }}<flux:badge>{{ count($group_schedules) }}</flux:badge></flux:tab>
                    </flux:tabs>

                    <flux:tab.panel name="users-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Users list with vertical scroll -->
                        <flux:checkbox.group wire:model="group_users">
                            @foreach ($users as $user)
                                <flux:checkbox value="{{ $user['id'] }}" label="{{ $user['name'] }}" />
                            @endforeach
                        </flux:checkbox.group>
                    </flux:tab.panel>
                    <flux:tab.panel name="menus-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Menus list with vertical scroll -->
                        <div>
                            @foreach ($menus as $id => $menu)
                                @php
                                    $menu_desc = json_decode($menu['description'], true);
                                    $menu_desc = $menu_desc[app()->getLocale()] ?? $menu_desc[config('app.fallback_locale')];
                                @endphp
                                <div class="h-full mt-2 border rounded-lg bg-zinc-100 dark:bg-zinc-800 flex gap-2 px-4">
                                    <flux:brand name="{{ $menu_desc }}" href="#">
                                        <x-slot name="logo">
                                            <flux:icon name="{{ str_replace('heroicon-o-', '',$menu['hero_icon']) }}" />
                                        </x-slot>
                                    </flux:brand>
                                </div>
                                @if (length($menu['submenu'])>0)
                                    <div class="w-full grid grid-cols-3">
                                        @foreach ($menu['submenu'] as $id2 => $submenu)
                                            @php
                                                $submenu_desc = json_decode($submenu['description'], true);
                                                $submenu_desc = $submenu_desc[app()->getLocale()] ?? $submenu_desc[config('app.fallback_locale')];
                                            @endphp
                                                <div class="col-span-2 mt-1">
                                                    <flux:checkbox label="{{ $submenu_desc }}" value="{{ $submenu['permission']['id'] }}" wire:model="group_menus" />
                                                </div>
                                                <div class="col-span-1 mt-1 flex flex-nowrap">
                                                    <flux:icon name="star" variant="solid" class="size-4 text-yellow-500" />
                                                    <flux:checkbox value="{{ $submenu['permission']['id'] }}" wire:model="group_fmenus"/>
                                                </div>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </flux:tab.panel>
                    <flux:tab.panel name="permissions-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Permissions list with vertical scroll -->
                        <flux:checkbox.group wire:model="group_permissions">
                            @foreach ($permissions as $permission)
                                <flux:checkbox value="{{ $permission['id'] }}" label="{{ $permission['description'] }}" />
                            @endforeach
                        </flux:checkbox.group>
                    </flux:tab.panel>
                    <flux:tab.panel name="schedules-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Schedules list with vertical scroll -->
                        <flux:checkbox.group wire:model="group_schedules">
                            @foreach ($schedules as $schedule)
                                <flux:checkbox value="{{ $schedule['id'] }}" label="{{ $schedule['description'] }}" />
                            @endforeach
                        </flux:checkbox.group>
                    </flux:tab.panel>
                </flux:tab.group>
            </div>
        </div>

        <x-slot:modals>
            <flux:modal name="confirm-downgrade">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('admin.downgrade_user') }}</flux:heading>
                    </div>
                    <div>
                        <p>{{ __('admin.downgrade_user_info') }}</p>
                    </div>
                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:modal.close>
                            <flux:button size="sm" variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                        </flux:modal.close>
                        <flux:modal.close>
                            <flux:button size="sm" variant="primary" icon="save" wire:click="save()">
                                {{ __('generic.button_save') }}
                            </flux:button>
                        </flux:modal.close>
                    </div>
                </div>
            </flux:modal>
        </x-slot:modals>
    </x-document.layout>
</section>
