<?php

use App\Models\SportsInstallationsReservation;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public int $reservationId;

    public string $repeat_from_date = '';
    public string $repeat_to_date = '';
    public array $selected_weekdays = [];

    public function mount(int $installationId, int $reservationId): void
    {
        $this->installationId = $installationId;
        $this->reservationId = $reservationId;

        $reservation = $this->reservation;

        $this->repeat_from_date = $reservation->from_date->format('Y-m-d');
        $this->repeat_to_date = $reservation->from_date->clone()->addMonth()->format('Y-m-d');

        // Pre-check the reservation's weekday (ISO: 1=Monday ... 7=Sunday)
        $this->selected_weekdays = [$reservation->from_date->dayOfWeekIso];
    }

    public function getReservationProperty(): ?SportsInstallationsReservation
    {
        return SportsInstallationsReservation::query()
            ->with('sports_installations_resource.sports_installations_resources_group')
            ->find($this->reservationId);
    }

    public function getWeekdayOptionsProperty(): array
    {
        $options = [];
        $monday = Carbon::now()->startOfWeek();
        for ($i = 0; $i < 7; $i++) {
            $day = $monday->clone()->addDays($i);
            $options[$day->dayOfWeekIso] = $day->locale(app()->getLocale())->isoFormat('dddd');
        }

        return $options;
    }

    protected function rules(): array
    {
        return [
            'repeat_from_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'repeat_to_date' => 'required|date_format:Y-m-d|after_or_equal:repeat_from_date',
            'selected_weekdays' => 'required|array|min:1',
        ];
    }

    public function repeatReservation(): void
    {
        $this->validate();

        $reservation = $this->reservation;
        if (! $reservation) {
            Flux::toast(variant: 'danger', text: __('sports.no_reservations'));

            return;
        }

        $group = $reservation->sports_installations_resource?->sports_installations_resources_group;
        if (! $group) {
            Flux::toast(variant: 'danger', text: __('sports.no_resources'));

            return;
        }

        $from = Carbon::parse($this->repeat_from_date)->startOfDay();
        $to = Carbon::parse($this->repeat_to_date)->endOfDay();
        $originalDate = $reservation->from_date->format('Y-m-d');
        $fromTime = $reservation->from_date->format('H:i:s');
        $toTime = $reservation->to_date->format('H:i:s');

        $originId = $reservation->origin_reservations_id > 0
            ? $reservation->origin_reservations_id
            : $reservation->id;

        $generated = 0;
        $current = $from->clone();

        while ($current <= $to) {
            if (in_array($current->dayOfWeekIso, $this->selected_weekdays)
                && $current->format('Y-m-d') !== $originalDate) {
                $newReservation = $reservation->replicate();
                $newReservation->from_date = $current->clone()->setTimeFromTimeString($fromTime);
                $newReservation->to_date = $current->clone()->setTimeFromTimeString($toTime);
                $newReservation->expiration_date = Carbon::now()->addHour();
                $newReservation->origin_reservations_id = $originId;
                $newReservation->billing_code = '';

                $result = $newReservation->save([
                    'groups_id' => $group->id,
                    'amount' => 0,
                ]);

                if ($result > 0) {
                    $generated++;
                }
            }
            $current->addDay();
        }

        Flux::toast(
            variant: $generated > 0 ? 'success' : 'danger',
            text: trans_choice('sports.reservations_generated', $generated, ['reservations_count' => $generated])
        );

        if ($generated > 0) {
            $this->dispatch('reservation-repeated');
        }
    }
}; ?>

<div class="space-y-6">
    <div>
        <flux:heading size="lg">{{ __('sports.repeat_reservation') }}</flux:heading>
        <flux:text class="mt-2">
            {{ $this->reservation?->name }} · {{ $this->reservation?->from_date->format('d/m/Y H:i') }} - {{ $this->reservation?->to_date->format('H:i') }}
        </flux:text>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <flux:date-picker
            wire:model="repeat_from_date"
            :label="__('sports.repeat_from_date')"
            :locale="app()->getLocale()"
            selectable-header
            start-day="1"
        />
        <flux:date-picker
            wire:model="repeat_to_date"
            :label="__('sports.repeat_to_date')"
            :locale="app()->getLocale()"
            selectable-header
            start-day="1"
        />
    </div>

    <flux:checkbox.group wire:model="selected_weekdays" :label="__('sports.repeat_weekdays')">
        <div class="grid grid-cols-2 gap-2 md:grid-cols-4">
            @foreach ($this->weekdayOptions as $day => $label)
                <flux:checkbox value="{{ $day }}" :label="$label" />
            @endforeach
        </div>
    </flux:checkbox.group>

    <div class="flex gap-2">
        <flux:spacer />
        <flux:button variant="ghost" wire:click="$dispatch('close-repeat-modal')">
            {{ __('generic.button_cancel') }}
        </flux:button>
        <flux:button variant="primary" icon="arrow-path" wire:click="repeatReservation">
            {{ __('sports.button_repeat') }}
        </flux:button>
    </div>
</div>
