<?php

use Carbon\Carbon;
use App\Models\SportsInstallation;
use App\Models\SportsInstallationsReservation;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public string $selectedDate;
    public string $formattedDate;

    public function mount(int $installationId, string $selectedDate): void
    {
        $this->installationId = $installationId;
        $this->selectedDate = $selectedDate;
        $this->formattedDate = Carbon::parse($selectedDate)->format('d/m/Y');
    }

    public function selectReservation(int $reservation_id): void
    {
        if ($reservation_id) {
            $this->dispatch('calendar-event-click', selectedEvent: ['id' => $reservation_id]);
        }
    }

    public function with(): array
    {
        SportsInstallation::query()->findOrFail($this->installationId);

        $date = Carbon::parse($this->selectedDate);

        return [
            'reservations' => SportsInstallationsReservation::query()
                ->with('sports_installations_resource', 'state')
                ->whereHas('sports_installations_resource.sports_installations_resources_group', fn ($query) => $query->where('installations_id', $this->installationId))
                ->whereIn('states_id', [
                    config('constants.states.pending'),
                    config('constants.states.rented'),
                    config('constants.states.reserved'),
                ])
                ->whereBetween('from_date', [$date->clone()->startOfDay(), $date->clone()->endOfDay()])
                // ->dd()
                ->get(),
        ];
    }
}; ?>

<div class="space-y-4">
    <flux:heading size="lg">{{ trans_choice('sports.reservations', 2) }} {{ $formattedDate }}</flux:heading>
    @foreach ($reservations as $reservation)
        @php
            $resource = $reservation->sports_installations_resource?->name;
            switch ($reservation->states_id) {
                case config('constants.states.pending'):
                    $color = 'amber';
                    break;
                case config('constants.states.rented'):
                    $color = 'green';
                    break;
                case config('constants.states.reserved'):
                    $color = 'blue';
                    break;
                default:
                    $color = 'primary';
            }
        @endphp
        <flux:button
            wire:click.stop="selectReservation({{ $reservation->id }})"
            wire:key="reservation-{{ $reservation->id }}"
            class="w-full truncate rounded-md px-2 py-1 text-left text-xs font-medium"
            variant="filled"
            color="{{ $color }}"
        >
            <span class="block truncate font-bold ">{{ $reservation->name }}</span>
            <span class="block truncate">
                {{ trim(Carbon::parse($reservation->from_date)->format('H:i').' - '.Carbon::parse($reservation->to_date)->format('H:i').($resource ? ' · '.$resource : '')) }}
            </span>

        </flux:button>
    @endforeach
</div>
