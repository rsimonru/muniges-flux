<?php

use App\Models\SportsEventsRegistrationsActivity;
use App\Models\SportsEventsActivity;
use App\Models\SportsEventsRegistration;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public ?int $registration_activity_id = null;
    public ?int $registration_id = null;
    public ?int $activity_id = null;
    public ?string $registration_date = null;
    public ?float $registration_discount = null;
    public ?float $periodic_discount = null;
    public ?string $withdrawl_date = null;
    public ?string $group_name = null;
    public ?string $size = null;
    public ?string $more_info = null;
    public ?bool $active = null;
    public ?SportsEventsRegistration $registration = null;
    public ?SportsEventsActivity $activity = null;

    protected function rules(): array
    {
        return [
            'group_name' => ['required', 'min:4'],
            'registration_date' => ['required', 'date', 'before:today'],
            'withdrawl_date' => ['nullable', 'date'],
            'registration_discount' => ['nullable', 'numeric', 'min:0'],
            'periodic_discount' => ['nullable', 'numeric', 'min:0'],
            'active' => ['required', 'boolean'],
            'size' => ['nullable'],
            'more_info' => ['nullable'],
        ];
    }

    #[On('show-activity-edit', 'showActivityEditModal')]
    public function showActivityEditModal($activity_id)
    {
        $registration_activity = SportsEventsRegistrationsActivity::emtGet(
            model_id:$activity_id,
            with: ['sports_events_registration', 'sports_events_activity']
        );
        $this->registration = $registration_activity->sports_events_registration;
        $this->activity = $registration_activity->sports_events_activity;
        $this->registration_id = $registration_activity->registrations_id;
        $this->activity_id = $registration_activity->activities_id;
        $this->registration_activity_id = $registration_activity->id;

        $this->registration_date = $registration_activity->registration_date?->format('Y-m-d');
        $this->withdrawl_date = $registration_activity->withdrawl_date?->format('Y-m-d');
        $this->registration_discount = $registration_activity->registration_discount;
        $this->periodic_discount = $registration_activity->periodic_discount;
        $this->group_name = $registration_activity->group_name;
        $this->active = $registration_activity->states_id == config('constants.states.active') ? true : false;

        $this->size = $this->registration->size;
        $this->more_info = $this->registration->more_info;

        $this->modal('activity-edit')->show();
    }

    public function updateActivity()
    {
        $this->validate();

        $registration_activity = SportsEventsRegistrationsActivity::emtGet(
            model_id:$this->registration_activity_id,
            with: ['sports_events_registration', 'sports_events_activity']
        );

        $registration_activity->registration_date = $this->registration_date;
        $registration_activity->withdrawl_date = $this->withdrawl_date;
        $registration_activity->registration_discount = $this->registration_discount;
        $registration_activity->periodic_discount = $this->periodic_discount;
        $registration_activity->group_name = $this->group_name;
        $registration_activity->states_id = $this->active ? config('constants.states.active') : config('constants.states.inactive');
        $registration_activity->save();

        $this->registration->size = $this->size;
        $this->registration->more_info = $this->more_info;
        $this->registration->save();

        $this->dispatch('activity-updated');
        $this->modal('activity-edit')->close();
    }

}; ?>

<flux:modal name="activity-edit" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('sports.edit_activity') }}</flux:heading>
            <br />
            <flux:heading>{{ $this->registration?->name }} {{ $this->registration?->surname }}</flux:heading>
            <flux:heading class="text-text-accent">{{ $this->activity?->name }}</flux:heading>
            <flux:separator />
        </div>
        <div class="grid md:grid-cols-4 gap-2">
            <flux:date-picker label="{{ __('sports.registration_date') }}"
                wire:model="registration_date" locale="es-ES" start-day="1" error="registration_date" placeholder="{{ __('generic.choose') }}" />
            <flux:date-picker label="{{ __('sports.withdrawl_date') }}"
                wire:model="withdrawl_date" locale="es-ES" start-day="1" error="withdrawl_date" placeholder="{{ __('generic.choose') }}" />
            <flux:field>
                <flux:label>{{ __('admin.active') }}</flux:label>
                <flux:switch wire:model="active" />
            </flux:field>
            <flux:field class="md:col-span-1">
                <flux:input wire:model="group_name" label="{{ trans_choice('generic.groups', 1) }}" error="group_name" />
            </flux:field>
        </div>
        <div class="grid md:grid-cols-3 gap-2">
            <flux:field class="md:col-span-1">
                <flux:input wire:model="size" label="{{ __('sports.size') }}" />
            </flux:field>
            <flux:field class="md:col-span-1">
                <flux:label>{{ __('sports.registration_discount') }}</flux:label>
                <flux:input.group>
                    <flux:input wire:model="registration_discount" mask:dynamic="$money($input, ',')" class:input="text-right" />
                    <flux:input.group.suffix>€</flux:input.group.suffix>
                </flux:input.group>
            </flux:field>
            <flux:field class="md:col-span-1">
                <flux:label>{{ __('sports.periodic_discount') }}</flux:label>
                <flux:input.group>
                    <flux:input wire:model="periodic_discount" mask:dynamic="$money($input, ',')" class:input="text-right" />
                    <flux:input.group.suffix>€</flux:input.group.suffix>
                </flux:input.group>
            </flux:field>
        </div>
        <div class="grid grid-cols-1 gap-2">
            <flux:input wire:model="more_info" label="{{ __('sports.more_info') }}" />
        </div>

        <div class="flex gap-2">
            <flux:spacer />
            <flux:button icon="save" size="sm" variant="primary" wire:click="updateActivity()">
                {{ __('generic.button_save') }}
            </flux:button>
        </div>
    </div>
</flux:modal>
