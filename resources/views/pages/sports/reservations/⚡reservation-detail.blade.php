<?php

use App\Models\SportsInstallation;
use App\Models\SportsInstallationsReservation;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public int $reservationId;

    public function mount(int $installationId, int $reservationId): void
    {
        $this->installationId = $installationId;
        $this->reservationId = $reservationId;
    }

    public function with(): array
    {
        SportsInstallation::query()->findOrFail($this->installationId);

        return [
            'reservation' => SportsInstallationsReservation::query()
                ->with('state')
                ->whereHas('sports_installations_resource.sports_installations_resources_group', fn ($query) => $query->where('installations_id', $this->installationId))
                ->whereIn('states_id', [
                    config('constants.states.pending'),
                    config('constants.states.rented'),
                    config('constants.states.reserved'),
                ])
                ->findOrFail($this->reservationId),
        ];
    }
}; ?>

<div class="space-y-4">
    <flux:heading size="lg">{{ trans_choice('sports.reservations', 1) }}</flux:heading>
    <dl class="grid grid-cols-3 gap-2 text-sm">
        <dt class="font-medium text-zinc-500">{{ __('generic.name') }}</dt>
        <dd class="col-span-2">{{ $reservation->name }}</dd>
        <dt class="font-medium text-zinc-500">{{ __('sports.reservation_date') }}</dt>
        <dd class="col-span-2">
            {{ $reservation->from_date->format('d/m/Y H:i') }}
            - {{ $reservation->to_date->format('H:i') }}
        </dd>
        <dt class="font-medium text-zinc-500">{{ trans_choice('generic.states', 1) }}</dt>
        <dd class="col-span-2">{{ $reservation->state?->description }}</dd>
        <dt class="font-medium text-zinc-500">{{ __('generic.email') }}</dt>
        <dd class="col-span-2">{{ $reservation->email }}</dd>
        <dt class="font-medium text-zinc-500">{{ __('generic.phone') }}</dt>
        <dd class="col-span-2">{{ $reservation->phone }}</dd>
    </dl>
</div>