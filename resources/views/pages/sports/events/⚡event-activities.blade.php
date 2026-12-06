<?php

use App\Models\SportsEvent;
use App\Models\SportsEventsActivity;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public int $eventId;
    public $activities;
    public ?SportsEventsActivity $activity = null;
    public ?int $activityId = null;
    public string $name = '';
    public int $quota = 0;
    public ?string $birthday_from = null;
    public ?string $birthday_to = null;
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public string $sortField = 'sports_events_activities.name->es';
    public string $sortDirection = 'asc';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'min:4'],
            'quota' => ['required', 'integer', 'gte:0'],
            'birthday_from' => ['nullable', 'date'],
            'birthday_to' => ['nullable', 'after_or_equal:birthday_from', 'date'],
        ];
    }

    public function mount(int $id): void
    {
        $this->eventId = $id;
        $this->sortField = 'sports_events_activities.name->'.app()->getLocale();
        $this->loadActivities();
    }

    public function with(): array
    {
        $this->loadActivities();

        return ['activities' => $this->activities];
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

    public function openActivity(?int $id = null): void
    {
        $this->resetValidation();
        $this->activityId = $id;
        $this->activity = $id ? SportsEventsActivity::findOrFail($id) : new SportsEventsActivity();
        $this->name = $this->activity->name ?? '';
        $this->quota = $this->activity->quota ?? 0;
        $this->birthday_from = $this->activity->birthday_from?->format('Y-m-d');
        $this->birthday_to = $this->activity->birthday_to?->format('Y-m-d');
        $this->showModal = true;
    }

    public function saveActivity(): void
    {
        $this->validate();
        if (! $this->activityId) {
            $this->activity->registered = 0;
            $this->activity->sequential = 0;
            $this->activity->events_id = $this->eventId;
        }
        $this->activity->birthday_from = $this->birthday_from ? Carbon::parse($this->birthday_from)->startOfDay() : null;
        $this->activity->birthday_to = $this->birthday_to ? Carbon::parse($this->birthday_to)->startOfDay() : null;
        $this->activity->name = $this->name;
        $this->activity->quota = $this->quota;

        $this->activity->save();
        $this->showModal = false;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->loadActivities();
    }

    public function deleteActivity(): void
    {
        $this->activity?->delete();
        $this->showDeleteModal = false;
        $this->showModal = false;
        $this->loadActivities();
    }

    private function loadActivities(): void
    {
        $this->activities = SportsEventsActivity::emtGet(
            records_in_page: -1,
            sort: [$this->sortField => $this->sortDirection],
            filters: ['events_id' => $this->eventId],
        );
    }
}; ?>

<div class="space-y-4">
    <div class="flex justify-end">
        @if (app()->getLocale() === config('app.fallback_locale'))
            <flux:button size="sm" icon="plus" variant="primary" wire:click="openActivity">
                {{ __('generic.button_new') }}
            </flux:button>
        @endif
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortField === 'sports_events_activities.name->'.app()->getLocale()" :direction="$sortDirection" wire:click="sortByField('sports_events_activities.name->{{ app()->getLocale() }}')">
                {{ __('generic.name') }}
            </flux:table.column>
            <flux:table.column align="center">{{ __('sports.quota') }}</flux:table.column>
            <flux:table.column align="center">{{ __('sports.birthday_from') }}</flux:table.column>
            <flux:table.column align="center">{{ __('sports.birthday_to') }}</flux:table.column>
            <flux:table.column align="center"></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($activities as $activity)
                <flux:table.row :key="$activity->id">
                    <flux:table.cell wire:click="openActivity({{ $activity->id }})" class="cursor-pointer">{{ $activity->name }}</flux:table.cell>
                    <flux:table.cell align="center">{{ $activity->quota }}</flux:table.cell>
                    <flux:table.cell align="center">{{ $activity->birthday_from }}</flux:table.cell>
                    <flux:table.cell align="center">{{ $activity->birthday_to }}</flux:table.cell>
                    <flux:table.cell align="center">
                        @if (! $activity->sports_events_registrations_activities()->exists())
                            <flux:button variant="danger" size="sm" icon="trash" wire:click="$set('showDeleteModal', true)"></flux:button>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="2">{{ __('sports.no_activities') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal wire:model.self="showModal" class="md:w-2xl">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('sports.edit_activity') }}</flux:heading>
            <div class="grid gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <flux:input wire:model="name" label="{{ __('generic.name') }}" />
                    <flux:error name="name" />
                </div>
                <div>
                    <flux:input wire:model="quota" label="{{ __('sports.quota') }}" mask:dynamic="$money($input, ',')" decimals="0" />
                    <flux:error name="quota" />
                </div>
                <flux:date-picker wire:model="birthday_from" label="{{ __('sports.birthday_from') }}" selectable-header="true"
                    locale="es-ES" start-day="1" error="birthday_from" placeholder="{{ __('generic.choose_date') }}" />
                <flux:date-picker wire:model="birthday_to" label="{{ __('sports.birthday_to') }}" selectable-header="true"
                    locale="es-ES" start-day="1" error="birthday_to" placeholder="{{ __('generic.choose_date') }}" />
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="primary" icon="save" wire:click="saveActivity">{{ __('generic.button_save') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showDeleteModal" class="md:w-96">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteActivity">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
