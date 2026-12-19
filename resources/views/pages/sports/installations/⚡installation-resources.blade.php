<?php

use App\Models\Select;
use App\Models\SportsInstallationsResourcesGroup;
use App\Models\SportsInstallationsResource;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public int $installationId;
    public ?int $resourceId = null;
    public ?int $resourceGroupId = null;
    public ?SportsInstallationsResourcesGroup $resource_group = null;
    public ?SportsInstallationsResource $resource = null;
    public $resource_groups = null;
    public $resources = null;

    public string $group_name = '';
    public int $group_price = 0;
    public int $group_price2 = 0;
    public int $group_min_slot = 0;
    public int $group_max_slot = 0;
    public int $group_slot = 0;
    public int $group_capacity = 0;
    // public string $group_from_hours = '';
    // public string $group_to_hours = '';
    public int $group_max_tickets = 0;

    public string $resource_name = '';
    public bool $resource_active = false;
    public bool $resource_leasable = false;

    public bool $showResourceGroupModal = false;
    public bool $showResourceModal = false;
    public bool $showResourceGroupDeleteModal = false;
    public bool $showResourceDeleteModal = false;
    public string $sortField = 'sports_installations_resources_groups.name->es';
    public string $sortDirection = 'asc';

    public function mount(int $id): void
    {
        $this->installationId = $id;
        $this->sortField = 'sports_installations_resources_groups.name->'.app()->getLocale();
    }

    public function sortByField(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openResourceGroup(?int $id = null): void
    {
        $this->resetValidation();
        $this->resourceGroupId = $id;
        $this->resource_group = $id ? SportsInstallationsResourcesGroup::findOrFail($id) : new SportsInstallationsResourcesGroup();
        $this->group_name = $this->resource_group->name ?? '';
        $this->group_price = $this->resource_group->price ?? 0;
        $this->group_price2 = $this->resource_group->price2 ?? 0;
        $this->group_min_slot = $this->resource_group->min_slot ?? 0;
        $this->group_max_slot = $this->resource_group->max_slot ?? 0;
        $this->group_slot = $this->resource_group->slot ?? 0;
        $this->group_capacity = $this->resource_group->capacity ?? 0;
        // $this->group_from_hours = $this->resource_group->from_hours ?? '';
        // $this->group_to_hours = $this->resource_group->to_hours ?? '';
        $this->group_max_tickets = $this->resource_group->max_tickets ?? 0;
        $this->showResourceGroupModal = true;
    }

    public function openResource(int $group_id, ?int $id = null): void
    {
        $this->resetValidation();
        $this->resourceId = $id;
        $this->resourceGroupId = $group_id;
        $this->resource = $id ? SportsInstallationsResource::findOrFail($id) : new SportsInstallationsResource();
        $this->resource_name = $this->resource->name ?? '';
        $this->resource_active = $this->resource->states_id == config('constants.states.active') ? true : false;
        $this->resource_leasable = $this->resource->leasable ?? false;
        $this->showResourceModal = true;
    }

    public function saveResourceGroup(): void
    {
        $rules = [
            'group_name' => ['required', 'min:4'],
            'group_price' => ['required', 'integer', 'gte:0'],
            'group_price2' => ['required', 'integer', 'gte:0'],
            'group_min_slot' => ['required', 'integer', 'gte:0'],
            'group_max_slot' => ['required', 'integer', 'gte:0'],
            'group_slot' => ['required', 'integer', 'gte:0'],
            'group_capacity' => ['required', 'integer', 'gte:0'],
            // 'group_from_hours' => ['required', 'string'],
            // 'group_to_hours' => ['required', 'string'],
            'group_max_tickets' => ['required', 'integer', 'gte:0'],
        ];
        $this->validate($rules);

        $this->resource_group->name = $this->group_name;
        $this->resource_group->price = $this->group_price;
        $this->resource_group->price2 = $this->group_price2;
        $this->resource_group->min_slot = $this->group_min_slot;
        $this->resource_group->max_slot = $this->group_max_slot;
        $this->resource_group->slot = $this->group_slot;
        $this->resource_group->capacity = $this->group_capacity;
        // $this->resource_group->from_hours = empty($this->group_from_hours) ? null : $this->group_from_hours;
        // $this->resource_group->to_hours = empty($this->group_to_hours) ? null : $this->group_to_hours;
        $this->resource_group->max_tickets = $this->group_max_tickets;

        $this->resource_group->installations_id = $this->installationId;
        $this->resource_group->save();
        $this->showResourceGroupModal = false;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
    }

    public function saveResource(): void
    {
        $rules = [
            'resource_name' => ['required', 'min:4'],
            'resource_active' => ['boolean'],
            'resource_leasable' => ['boolean'],
        ];
        $this->validate($rules);

        $this->resource->name = $this->resource_name;
        $this->resource->states_id = $this->resource_active ? config('constants.states.active') : config('constants.states.inactive');
        $this->resource->leasable = $this->resource_leasable;

        $this->resource->groups_id = $this->resourceGroupId;
        $this->resource->save();
        $this->showResourceModal = false;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
    }

    public function deleteResourceGroup(): void
    {
        $resource_group = SportsInstallationsResourcesGroup::find($this->resourceGroupId);
        $resource_group?->delete();
        $this->showResourceGroupDeleteModal = false;
        $this->resourceGroupId = null;
    }
    public function deleteResource(): void
    {
        $resource = SportsInstallationsResource::find($this->resourceId);
        $resource?->delete();
        $this->showResourceDeleteModal = false;
        $this->resourceId = null;
    }

    public function render()
    {
        $this->resource_groups = SportsInstallationsResourcesGroup::emtGet(
            records_in_page: -1,
            sort: [$this->sortField => $this->sortDirection],
            filters: ['installations_id' => $this->installationId],
            with: ['sports_installations_resources', 'sports_installations_groups_slots']
        );
        $this->resources = SportsInstallationsResource::emtGet(
            records_in_page: -1,
            filters: ['installations_id' => $this->installationId],
            withCount: ['sports_installations_reservations']
        );

        return $this->view([
            'resource_groups' => $this->resource_groups,
            'resources' => $this->resources,
            'group_slots' => Select::emtGet('sports_installations_groups_slots')
        ]);
    }
}; ?>

<div class="space-y-4">
    <div class="flex justify-end">
        @if (app()->getLocale() === config('app.fallback_locale'))
            <flux:button size="sm" icon="plus" variant="primary" wire:click="openResourceGroup">
                {{ __('generic.button_new') }}
            </flux:button>
        @endif
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column sortable
                :sorted="$sortField === 'sports_installations_resources_groups.name->'.app()->getLocale()"
                :direction="$sortDirection"
                wire:click="sortByField('sports_installations_resources_groups.name->{{ app()->getLocale() }}')">

                {{ __('generic.name') }}
            </flux:table.column>
            <flux:table.column align="center">{{ __('generic.amount') }}</flux:table.column>
            <flux:table.column align="center">{{ __('sports.amount_light_reduced') }}</flux:table.column>
            <flux:table.column align="center">{{ __('sports.slot') }}</flux:table.column>
            <flux:table.column align="center">{{ __('sports.slots_max_min') }}</flux:table.column>
            <flux:table.column align="center">{{ __('generic.capacity') }}</flux:table.column>
            <flux:table.column align="center"></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($resource_groups as $resource_group)
                <flux:table.row :key="$resource_group->id" class="bg-zinc-200 dark:bg-zinc-600">
                    <flux:table.cell wire:click="openResourceGroup({{ $resource_group->id }})" class="cursor-pointer">
                        {{ $resource_group->name }}
                    </flux:table.cell>
                    <flux:table.cell align="center">{{ decimal2string($resource_group->price, 'number2') }}</flux:table.cell>
                    <flux:table.cell align="center">{{ decimal2string($resource_group->price2, 'number2') }}</flux:table.cell>
                    <flux:table.cell align="center">{{ $resource_group->sports_installations_groups_slots->description }}</flux:table.cell>
                    <flux:table.cell align="center">{{ $resource_group->max_slot }} / {{ $resource_group->min_slot }}</flux:table.cell>
                    <flux:table.cell align="center">{{ $resource_group->capacity }}</flux:table.cell>
                    <flux:table.cell align="center">
                        <flux:button variant="primary" size="sm" icon="plus" wire:click="openResource({{ $resource_group->id }})"></flux:button>
                        @if (! $resource_group->sports_installations_resources()->exists())
                            <flux:button variant="danger" size="sm" icon="trash"
                                wire:click="$wire.showResourceGroupDeleteModal = true; $wire.resourceGroupId={{ $resource_group->id }};">
                            </flux:button>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
                @forelse ($resource_group->sports_installations_resources as $iresource)
                    <flux:table.row :key="$resource_group->id.'-'.$iresource->id">
                        <flux:table.cell colspan="2" wire:click="openResource({{ $resource_group->id }}, {{ $iresource->id }})" class="cursor-pointer">
                            {{ $iresource->name }}
                        </flux:table.cell>
                        <flux:table.cell align="center">
                            {{ trans_choice('generic.states', 1) }}:
                            @if($iresource->states_id == 6)
                                <flux:badge color="green">{{ $iresource->state->description }}</flux:badge>
                            @else
                                <flux:badge color="red">{{ $iresource->state->description }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="center">
                            {{ __('sports.leasable') }}:
                            @if($iresource->leasable)
                                <flux:badge color="green">{{ __('generic.true') }}</flux:badge>
                            @else
                                <flux:badge color="red">{{ __('generic.false') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell colspan="2"></flux:table.cell>
                        <flux:table.cell align="center">
                            @if($resources[$iresource->id]->sports_installations_reservations_count == 0)
                                <flux:button variant="danger" size="sm" icon="trash"
                                    wire:click="$wire.showResourceDeleteModal = true; $wire.resourceId={{ $iresource->id }};">
                                </flux:button>
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" align="center">
                            <flux:badge color="red">{{ __('sports.add_resource') }}</flux:badge>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="7" align="center">
                        <flux:badge color="red">{{ __('sports.no_resources') }}</flux:badge>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal wire:model.self="showResourceGroupModal" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __( $resourceGroupId ? 'sports.edit_group' : 'sports.create_group') }}</flux:heading>
            <div class="grid gap-4 md:grid-cols-4">
                <div class="md:col-span-2">
                    <flux:input wire:model="group_name" label="{{ __('generic.name') }}" />
                    <flux:error name="group_name" />
                </div>
                <div>
                    <flux:input wire:model="group_price" label="{{ __('generic.amount') }}" class:input="text-right"
                        mask:dynamic="$money($input, ',')" decimals="2" icon:trailing="euro"/>
                    <flux:error name="group_price" />
                </div>
                <div>
                    <flux:input wire:model="group_price2" label="{{ __('generic.amount') }}" class:input="text-right"
                        mask:dynamic="$money($input, ',')" decimals="2" icon:trailing="euro"/>
                    <flux:error name="group_price2" />
                </div>
                <div>
                    <flux:select wire:model="group_slot" variant="combobox" label="{{ __('sports.slot') }}" placeholder="{{ __('generic.choose') }}">
                        @foreach ($group_slots as $group_slot)
                            <flux:select.option :value="$group_slot['value']">{{ $group_slot['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div>
                    <flux:input wire:model="group_min_slot" label="{{ __('sports.min_slot') }}" class:input="text-right"
                        mask:dynamic="$money($input, ',')" decimals="0"/>
                    <flux:error name="group_min_slot" />
                </div>
                <div>
                    <flux:input wire:model="group_max_slot" label="{{ __('sports.max_slot') }}" class:input="text-right"
                        mask:dynamic="$money($input, ',')" decimals="0"/>
                    <flux:error name="group_max_slot" />
                </div>
                <div>
                    <flux:input wire:model="group_capacity" label="{{ __('generic.capacity') }}" class:input="text-right"
                        mask:dynamic="$money($input, ',')" decimals="0"/>
                    <flux:error name="group_capacity" />
                </div>
                <div>
                    <flux:input wire:model="group_max_tickets" label="{{ __('sports.max_tickets') }}" class:input="text-right"
                        mask:dynamic="$money($input, ',')" decimals="0"/>
                    <flux:error name="group_max_tickets" />
                </div>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" icon="save" wire:click="saveResourceGroup">{{ __('generic.button_save') }}</flux:button>
            </div>
        </div>
    </flux:modal>
    <flux:modal wire:model.self="showResourceModal" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __( $resourceId ? 'sports.edit_resource' : 'sports.create_resource') }}</flux:heading>
            <div class="grid gap-4 md:grid-cols-4">
                <div class="md:col-span-2">
                    <flux:input wire:model="resource_name" label="{{ __('generic.name') }}" />
                    <flux:error name="resource_name" />
                </div>
                <div>
                    <flux:field>
                        <flux:label>{{ __('generic.active') }}</flux:label>
                        <flux:switch wire:model="resource_active" />
                        <flux:error name="resource_active" />
                    </flux:field>
                </div>
                <div>
                    <flux:field>
                        <flux:label>{{ __('sports.leasable') }}</flux:label>
                        <flux:switch wire:model="resource_leasable" />
                        <flux:error name="resource_leasable" />
                    </flux:field>
                </div>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" icon="save" wire:click="saveResource">{{ __('generic.button_save') }}</flux:button>
            </div>
        </div>
    </flux:modal>
    <flux:modal wire:model.self="showResourceGroupDeleteModal">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteResourceGroup">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
    <flux:modal wire:model.self="showResourceDeleteModal">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteResource">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
