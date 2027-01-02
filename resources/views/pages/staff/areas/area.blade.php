<?php

use App\Models\StaffArea;
use App\Models\StaffAreasOwner;
use App\Models\StaffEmployee;
use App\Models\StaffEmployeesArea;
use App\Models\User;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public ?int $area_id = null;
    public bool $isEditing = false;
    public ?StaffArea $area = null;
    public string $activeTab = 'employees-tab';
    public bool $showDeleteModal = false;

    public ?string $description = null;

    // Tab data
    public array $area_employees = [];
    public array $area_owners = [];

    protected function rules(): array
    {
        return [
            'description' => ['required', 'string', 'min:3'],
        ];
    }

    public function mount(?int $id = null): void
    {
        $this->area_id = $id;

        if ($this->area_id) {
            $this->isEditing = true;
            $this->area = StaffArea::emtGet(
                model_id: $this->area_id,
                filters: ['townhalls_id' => session('townhall_id')],
                with: ['employees', 'owners']
            );
            $this->description = $this->area?->description;
            $this->loadRelations();
        } else {
            $this->area = new StaffArea();
        }
    }

    private function loadRelations(): void
    {
        $this->area_employees = $this->area->staff_employees_areas->keyBy('employees_id')->toArray();
        $this->area_owners = $this->area->staff_areas_owners->keyBy('users_id')->toArray();
    }

    public function with(): array
    {
        $employees = StaffEmployee::emtGet(0, 0, ['surname' => 'asc'], [
            'townhalls_id' => session('townhall_id'),
        ]);

        $owners = User::emtGet(0, 0, ['name' => 'asc'], [
            'townhalls_id' => session('townhall_id'),
            'min_level' => 4,
            'active' => 1,
        ]);

        return [
            'pageTitle' => $this->area_id ? ($this->area?->description ?? __('generic.new')) : __('generic.new'),
            'breadcrumbs' => [
                ['label' => __('staff.staff'), 'url' => null],
                ['label' => trans_choice('staff.areas', 2), 'url' => route('staff.areas.index')],
                ['label' => $this->area_id ? ($this->area?->description ?? $this->area_id) : __('generic.new'), 'url' => null],
            ],
            'employees' => $employees,
            'owners' => $owners,
        ];
    }

    public function updatedAreaEmployees($value, $key): void
    {
        $employee_id = (int) $key;
        $existing = StaffEmployeesArea::where('employees_id', $employee_id)
            ->where('areas_id', $this->area_id)
            ->first();

        if ($value === false && $existing) {
            $existing->delete();
        } elseif ($value !== false && ! $existing) {
            $earea = new StaffEmployeesArea();
            $earea->employees_id = $employee_id;
            $earea->areas_id = $this->area_id;
            $earea->save();
        }

        $this->refreshArea();
    }

    public function updatedAreaOwners($value, $key): void
    {
        $user_id = (int) $key;
        $existing = StaffAreasOwner::where('users_id', $user_id)
            ->where('areas_id', $this->area_id)
            ->first();

        if ($value === false && $existing) {
            $existing->delete();
        } elseif ($value !== false && ! $existing) {
            $uarea = new StaffAreasOwner();
            $uarea->users_id = $user_id;
            $uarea->areas_id = $this->area_id;
            $uarea->save();
        }

        $this->refreshArea();
    }

    private function refreshArea(): void
    {
        $this->area = StaffArea::emtGet(
            model_id: $this->area_id,
            filters: ['townhalls_id' => session('townhall_id')],
            with: ['employees', 'owners']
        );
        $this->loadRelations();
    }

    public function saveArea(): void
    {
        $this->validate();

        if ($this->isEditing) {
            $this->area = $this->area ?: StaffArea::find($this->area_id);
        } else {
            $this->area = new StaffArea();
            $this->area->townhalls_id = session('townhall_id');
        }

        $this->area->description = $this->description;
        $this->area->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));

        if (! $this->isEditing) {
            $this->redirect(route('staff.areas.edit', $this->area->id), navigate: true);
        } else {
            $this->dispatch('$refresh');
        }
    }

    public function deleteArea(): void
    {
        $this->area?->delete();
        Flux::toast(variant: 'danger', text: __('staff.area_deleted'));
        $this->redirect(route('staff.areas.index'), navigate: true);
    }
}; ?>

<section class="flex flex-col w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
            <flux:button size="sm" variant="filled" :href="route('staff.areas.index')" wire:navigate>
                {{ __('generic.button_cancel') }}
            </flux:button>
            @if ($area_id)
                <flux:button size="sm" variant="danger" icon="trash" x-on:click="$wire.showDeleteModal = true" tooltip="{{ __('generic.button_delete') }}" />
            @endif
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveArea">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>

        <div class="flex flex-col lg:flex-row gap-4 w-full">
            {{-- Left column: Area data --}}
            <div class="flex flex-col gap-4 w-full lg:w-5/12">
                <flux:card>
                    <flux:heading size="lg" class="mb-4 pb-2 border-b">{{ __('generic.general') }}</flux:heading>
                    <form class="grid grid-cols-12 gap-3" wire:submit="saveArea">
                        <div class="col-span-12">
                            <flux:input wire:model="description" :label="__('generic.name')" />
                            <flux:error name="description" />
                        </div>
                    </form>
                </flux:card>
            </div>

            {{-- Right column: Tabs for Employees / Owners --}}
            @if ($area_id)
                <div class="w-full lg:w-7/12">
                    <flux:tab.group class="flex flex-col h-full">
                        <flux:tabs wire:model="activeTab">
                            <flux:tab name="employees-tab" icon="users">{{ trans_choice('staff.employees', 2) }}</flux:tab>
                            <flux:tab name="owners-tab" icon="user-circle">{{ trans_choice('staff.owners', 2) }}</flux:tab>
                        </flux:tabs>

                        <flux:tab.panel name="employees-tab" class="pt-4!">
                            <flux:card>
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                    @foreach ($employees as $employee)
                                        <flux:checkbox
                                            wire:model.live="area_employees.{{ $employee->id }}"
                                            :label="$employee->surname.', '.$employee->name"
                                            :value="$employee->id"
                                            :checked="isset($area_employees[$employee->id])"
                                        />
                                    @endforeach
                                </div>
                            </flux:card>
                        </flux:tab.panel>

                        <flux:tab.panel name="owners-tab" class="pt-4!">
                            <flux:card>
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                    @foreach ($owners as $owner)
                                        <flux:checkbox
                                            wire:model.live="area_owners.{{ $owner->id }}"
                                            :label="$owner->name"
                                            :value="$owner->id"
                                            :checked="isset($area_owners[$owner->id])"
                                        />
                                    @endforeach
                                </div>
                            </flux:card>
                        </flux:tab.panel>
                    </flux:tab.group>
                </div>
            @endif
        </div>
    </x-document.layout>

    <flux:modal class="md:w-96" wire:model.self="showDeleteModal">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('staff.delete_area') }}</flux:heading>
                <flux:text class="mt-2">{{ __('staff.delete_area_warning') }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteArea">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
