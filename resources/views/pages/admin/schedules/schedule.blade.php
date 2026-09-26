<?php

use App\Models\Permission;
use App\Models\User;
use App\Models\Level;
use App\Models\Menu;
use App\Models\ModelHasRole;
use App\Models\Role;
use App\Models\RoleHasPermission;
use App\Models\Schedule;
use App\Models\Select;
use Flux\Flux;
use Livewire\Component;
use Spatie\Permission\Models\Role as ModelsRole;

new class extends Component {
    public ?Schedule $schedule = null;
    public string $name = '';
    public string $color = '';
    public bool $isEditing = false;
    public string $activeTab = 'users-tab';
    public array $schedule_users = [];
    public array $schedule_groups = [];
    public string $created_at = '';

    /**
     * Mount the component
     */
    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->schedule = Schedule::emtGet($id);
            $this->isEditing = true;
            $this->name = $this->schedule->description;
            $this->color = $this->schedule->color ? $this->schedule->color : '';
            $this->schedule_users = ($this->schedule) ? $this->schedule->users->pluck('id')->toArray() : [];
            $this->schedule_groups = ($this->schedule) ? $this->schedule->groups->pluck('id')->toArray() : [];
            $this->created_at = $this->schedule->created_at?->format('Y-m-d H:i:s') ?? '';
        }
    }

    /**
     * Get component state
     */
    public function with(): array
    {
        return [
            'pageTitle' => $this->isEditing
                ? __('generic.edit_schedule')
                : __('generic.create_schedule'),
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => null],
                ['label' => trans_choice('generic.schedules', 2), 'url' => route('admin.schedules.index')],
                ['label' => $this->isEditing ? __('generic.edit') : __('generic.new'), 'url' => null],
            ],
            'groups' => $this->groups(),
            'users' => $this->users(),
            'colors' => $this->colors(),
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
        ]);
    }
    public function colors()
    {
        return Select::emtGet('colors');
    }

    private function validateRules()
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['required', 'in:' . implode(',', array_column(Select::emtGet('colors'), 'value'))],
        ];

        return $this->validate($rules);
    }

    /**
     * Save schedule (create or update)
     */
    public function save(): void
    {
        $validated = $this->validateRules();

        if ($this->isEditing) {
            // Update existing schedule
            $this->schedule->description = $validated['name'];
            $this->schedule->color = $validated['color'];
            $this->schedule->save();
        } else {
            // Create new schedule
            $this->schedule = Schedule::create([
                'description' => $validated['name'],
                'color' => $validated['color'],
                'townhalls_id' => session('townhall_id'),
            ]);
        }

        $this->schedule->users()->sync($this->schedule_users);
        $this->schedule->groups()->sync($this->schedule_groups);

        if ($this->isEditing) {
            Flux::toast(variant: 'success', text: __('admin.schedule_updated'));
            $this->dispatch('$refresh');
        } else {
            Flux::toast(variant: 'success', text: __('admin.schedule_created'));
            $this->redirectRoute('admin.schedules.edit', ['id' => $this->schedule->id], navigate: true);
        }
    }

    /**
     * Cancel and return to schedules list
     */
    public function cancel(): void
    {
        $this->redirect(route('admin.schedules.index'), navigate: true);
    }
}; ?>

<section class="w-full h-full">
    <x-document.layout
        :title="$pageTitle"
        :breadcrumbs="$breadcrumbs"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="filled" href="{{ route('admin.schedules.index') }}">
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
                    <flux:select wire:model="color" variant="listbox"
                        label="{{ __('admin.color') }}"
                        placeholder="{{ __('admin.choose_color') }}">
                        @foreach ($colors as $color)
                            <flux:select.option value="{{ $color['value'] }}">
                                <flux:badge variant="solid" color="{{ $color['value'] }}">
                                    &nbsp;&nbsp;&nbsp;&nbsp;
                                </flux:badge>
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </form>
            </div>

            <!-- Right Column: Tabs (desktop), Below on mobile -->
            <div class="w-full lg:w-1/2 h-full">
                <flux:tab.group class="space-y-6">
                    <flux:tabs wire:model="activeTab">
                        <flux:tab name="users-tab" icon="user">{{ trans_choice('generic.users', 2) }} <flux:badge>{{ count($schedule_users) }}</flux:badge></flux:tab>
                        <flux:tab name="groups-tab" icon="users">{{ trans_choice('generic.groups', 2) }}<flux:badge>{{ count($schedule_groups) }}</flux:badge></flux:tab>
                    </flux:tabs>

                    <flux:tab.panel name="users-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Users list with vertical scroll -->
                        <flux:checkbox.group wire:model="schedule_users">
                            @foreach ($users as $user)
                                <flux:checkbox value="{{ $user['id'] }}" label="{{ $user['name'] }}" />
                            @endforeach
                        </flux:checkbox.group>
                    </flux:tab.panel>
                    <flux:tab.panel name="groups-tab" class="!pt-1 max-h-[calc(100vh-14rem)] overflow-y-auto">
                        <!-- Groups list with vertical scroll -->
                        <flux:checkbox.group wire:model="schedule_groups">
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
