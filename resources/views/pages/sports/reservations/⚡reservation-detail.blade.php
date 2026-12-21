<?php

use App\Models\SportsInstallation;
use App\Models\SportsInstallationsReservation;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public int $reservationId;

    public string $to_time = '';

    public function mount(int $installationId, int $reservationId): void
    {
        $this->installationId = $installationId;
        $this->reservationId = $reservationId;
        $this->to_time = $this->reservation()->to_date->format('H:i');
    }

    private function reservation(): SportsInstallationsReservation
    {
        SportsInstallation::query()->findOrFail($this->installationId);

        return SportsInstallationsReservation::query()
            ->with('state')
            ->whereHas('sports_installations_resource.sports_installations_resources_group', fn ($query) => $query->where('installations_id', $this->installationId))
            ->whereIn('states_id', [
                config('constants.states.pending'),
                config('constants.states.rented'),
                config('constants.states.reserved'),
            ])
            ->findOrFail($this->reservationId);
    }

    public function with(): array
    {
        return [
            'reservation' => $this->reservation(),
        ];
    }

    public function stateColors(int $stateId): string
    {
        return match ($stateId) {
            (int) config('constants.states.pending') => 'amber',
            (int) config('constants.states.rented') => 'green',
            default => 'blue',
        };
    }

    public function saveToTime(): void
    {
        $reservation = $this->reservation();

        if ($reservation->states_id != config('constants.states.reserved')) {
            Flux::toast(variant: 'danger', text: __('sports.reservation_end_time_not_editable'));

            return;
        }

        $this->validate(['to_time' => 'required|date_format:H:i']);

        $newToDate = $reservation->to_date->clone()->setTimeFromTimeString($this->to_time);

        if ($newToDate <= $reservation->from_date) {
            $this->addError('to_time', __('sports.end_time_after_start'));

            return;
        }

        $reservation->to_date = $newToDate;
        $reservation->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->dispatch('reservation-updated');
    }
}; ?>

<div class="space-y-4">
    <flux:heading size="lg">{{ trans_choice('sports.reservations', 1) }}</flux:heading>
    <dl class="grid grid-cols-3 gap-2 text-sm">
        <dt class="font-medium text-zinc-500">{{ __('generic.name') }}</dt>
        <dd class="col-span-2">{{ $reservation->name }}</dd>
        <dt class="font-medium text-zinc-500">{{ __('generic.from') }}</dt>
        <dd class="col-span-2">
            <flux:input :value="$reservation->from_date->format('d/m/Y H:i')" readonly size="sm" class="w-44" />
        </dd>
        <dt class="font-medium text-zinc-500">{{ __('generic.to') }}</dt>
        <dd class="col-span-2">
            @if ($reservation->states_id == config('constants.states.reserved'))
                <div class="flex items-center gap-2">
                    <flux:input wire:model="to_time" type="time" size="sm" class="min-w-0 flex-1" />
                    <flux:button size="sm" variant="primary" icon="save" wire:click="saveToTime" :tooltip="__('generic.button_save')" class="shrink-0" />
                </div>
                @error('to_time')
                    <flux:text color="red" class="mt-1 text-xs">{{ $message }}</flux:text>
                @enderror
            @else
                <flux:input :value="$reservation->to_date->format('d/m/Y H:i')" readonly size="sm" class="w-44" />
            @endif
        </dd>
        <dt class="font-medium text-zinc-500">{{ trans_choice('generic.states', 1) }}</dt>
        <dd class="col-span-2"><flux:badge :color="$this->stateColors((int) $reservation->states_id)" label="{{ $reservation->state?->description }}" /></dd>
        <dt class="font-medium text-zinc-500">{{ __('generic.email') }}</dt>
        <dd class="col-span-2">{{ $reservation->email }}</dd>
        <dt class="font-medium text-zinc-500">{{ __('generic.phone') }}</dt>
        <dd class="col-span-2">{{ $reservation->phone }}</dd>
    </dl>
</div>
