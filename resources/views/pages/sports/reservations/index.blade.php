<?php

use App\Classes\PdfFile;
use App\Models\SportsInstallation;
use App\Models\SportsInstallationsReservation;
use App\Models\TownHall;
use App\Notifications\SendSportsIntallationsReservation;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public ?int $installationId = null;
    public bool $showDetailModal = false;
    public bool $showNewReservationModal = false;
    public bool $showReservationsDetailModal = false;
    public bool $showDeleteModal = false;
    public bool $showRepeatModal = false;
    public bool $deleteRelated = false;
    public ?int $detailReservationId = null;
    public string $selectedDate = '';
    public ?Carbon $date = null;

    public function mount(): void
    {
        $this->installationId = SportsInstallation::query()->orderBy('name->'.app()->getLocale())->value('id');
        $this->date = Carbon::today();
    }

    #[Computed]
    public function installations()
    {
        return SportsInstallation::query()->orderBy('name->'.app()->getLocale())->get(['id', 'name']);
    }

    /**
     * Reservations of the selected installation; SportsInstallation applies the town hall scope.
     */
    private function reservationsQuery()
    {
        $installation = $this->installationId
            ? SportsInstallation::query()->find($this->installationId)
            : null;

        return SportsInstallationsReservation::query()
            ->with(['sports_installations_resource.sports_installations_resources_group.sports_installation', 'state'])
            ->whereIn('states_id', $this->visibleStates())
            ->whereHas('sports_installations_resource.sports_installations_resources_group', function ($query) use ($installation) {
                $query->where('installations_id', $installation?->id ?? 0);
            });
    }

    private function visibleStates(): array
    {
        return [
            config('constants.states.pending'),
            config('constants.states.rented'),
            config('constants.states.reserved'),
        ];
    }

    /**
     * @return array<int, array{id: int, title: string, date: string, time: string, color: string, background: string}>
     */
    #[Computed]
    #[On('updated-date', 'date: $date')]
    public function events(string $date = ''): array
    {
        if (empty($date) && empty($this->date)) {
            $date = Carbon::today();
        } elseif (empty($date)) {
            $date = $this->date;
        } else {
            $date = Carbon::parse($date);
        }
        $this->date = $date;
        $reservations = $this->reservationsQuery()
            ->whereBetween('from_date', [$date->clone()->subMonth()->startOfMonth(), $date->clone()->addMonth()->endOfMonth()])
            ->orderBy('from_date')
            ->limit(2000)
            ->get();

        $events = $reservations->map(function (SportsInstallationsReservation $reservation) {
            $color = $this->stateColors((int) $reservation->states_id);
            $resource = $reservation->sports_installations_resource?->name;

            return [
                'id' => $reservation->id,
                'title' => $reservation->name,
                'date' => Carbon::parse($reservation->from_date)->format('Y-m-d'),
                'time' => Carbon::parse($reservation->from_date)->format('H:i').' - '.Carbon::parse($reservation->to_date)->format('H:i'),
                'subtitle' => trim(Carbon::parse($reservation->from_date)->format('H:i').' - '.Carbon::parse($reservation->to_date)->format('H:i').($resource ? ' · '.$resource : '')),
                'color' => $color,
            ];
        })->all();

        $this->dispatch('updated-events', events: $events);
        return $events;
    }

    #[Computed]
    public function detailReservation(): ?SportsInstallationsReservation
    {
        if (! $this->detailReservationId) {
            return null;
        }

        return $this->reservationsQuery()->find($this->detailReservationId);
    }

    /**
     * Reservations linked to the given one through origin_reservations_id
     * (repeats generated from it or sharing its origin reservation).
     */
    private function relatedReservationsQuery(SportsInstallationsReservation $reservation)
    {
        return SportsInstallationsReservation::query()
            ->where('id', '!=', $reservation->id)
            ->where('from_date', '>', $reservation->from_date)
            ->where(function ($query) use ($reservation) {
                $query->where('origin_reservations_id', $reservation->id);
                if ($reservation->origin_reservations_id > 0) {
                    $query->orWhere('origin_reservations_id', $reservation->origin_reservations_id);
                }
            });
    }

    #[Computed]
    public function relatedReservationsCount(): int
    {
        $reservation = $this->detailReservation;

        return $reservation ? $this->relatedReservationsQuery($reservation)->count() : 0;
    }

    #[On('calendar-event-click')]
    public function showReservation(array $selectedEvent): void
    {
        $event_id = $selectedEvent['id'] ?? 0;
        $this->detailReservationId = $event_id;
        unset($this->detailReservation);

        if ($this->detailReservation) {
            $this->showDetailModal = true;
        } else {
            $this->detailReservationId = null;
        }
    }

    #[On('calendar-day-events-click')]
    public function showDayReservations(string $selectedDate): void
    {
        $this->detailReservationId = null;
        unset($this->detailReservation);

        $this->selectedDate = $selectedDate;
        $this->showReservationsDetailModal = true;
    }

    #[On('calendar-day-click')]
    public function showNewReservation(string $selectedDate): void
    {
        $this->detailReservationId = null;
        unset($this->detailReservation);

        $this->selectedDate = $selectedDate;

        $date = Carbon::parse($selectedDate);
        if ($date->isPast()) {
            Flux::toast(variant: 'danger', text: __('sports.no_reservations_available'));
            return;
        }
        $this->showNewReservationModal = true;
    }

    public function updatedInstallationId(): void
    {
        $this->showDetailModal = false;
        $this->detailReservationId = null;
        $this->dispatch('updated-events', events: $this->events($this->date->format('Y-m-d')));
    }

    public function confirmDelete(): void
    {
        $this->deleteRelated = false;
        $this->showDetailModal = false;
        $this->showDeleteModal = true;
    }

    public function confirmRepeat(): void
    {
        $this->showDetailModal = false;
        $this->showRepeatModal = true;
    }

    #[On('close-repeat-modal')]
    public function closeRepeatModal(): void
    {
        $this->showRepeatModal = false;
        $this->showDetailModal = true;
    }

    #[On('reservation-repeated')]
    public function onReservationRepeated(): void
    {
        $this->showRepeatModal = false;
        $this->dispatch('updated-events', events: $this->events($this->date->format('Y-m-d')));
    }

    #[On('reservation-updated')]
    public function onReservationUpdated(): void
    {
        unset($this->detailReservation);
        $this->dispatch('updated-events', events: $this->events($this->date->format('Y-m-d')));
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->showDetailModal = true;
    }

    public function doDelete(): void
    {
        unset($this->detailReservation);

        if ($reservation = $this->detailReservation) {
            if ($this->deleteRelated) {
                SportsInstallationsReservation::emtDelete(
                    $this->relatedReservationsQuery($reservation)->pluck('id')->all()
                );
            }
            $reservation->delete();

            Flux::toast(variant: 'danger', text: __('sports.reservation_deleted'));
            $this->dispatch('updated-events', events: $this->events($this->date->format('Y-m-d')));
        }

        $this->showDeleteModal = false;
        $this->showDetailModal = false;
        $this->detailReservationId = null;
        $this->deleteRelated = false;
        unset($this->detailReservation);
    }

    public function downloadPDF()
    {
        unset($this->detailReservation);

        if ($this->detailReservation) {
            $reservation = $this->detailReservation;
            $townhall = TownHall::find(session('townhall_id'));

            $pdf = new PdfFile();
            $pdf->documents = $reservation;
            $pdf->data = [
                'townhall' => $townhall,
            ];
            $data = $pdf->generateFromTemplate('pdfs.sport_installation_reservation');

            return response()->streamDownload(
                fn () => print($data),
                'Reserva-'.$reservation->id.'.pdf',
                ['Content-Type' => 'application/pdf']
            );
        }
    }
    public function sendEmail()
    {
        unset($this->detailReservation);

        if ($this->detailReservation) {
            $reservation = $this->detailReservation;
            $townhall = TownHall::find(session('townhall_id'));

            $pdf = new PdfFile();
            $pdf->documents = $reservation;
            $pdf->data = [
                'townhall' => $townhall,
            ];
            $data = $pdf->generateFromTemplate('pdfs.sport_installation_reservation');

            Notification::route('mail', $reservation->email)
            ->notify(new SendSportsIntallationsReservation(
                reservation: $reservation,
                townhall: $townhall,
                files: [$data]
            ));

            Flux::toast(variant: 'success', text: __('sports.registration_sent_successfully'));
        }
    }

    /**
     * @return string
     */
    private function stateColors(int $stateId): string
    {
        return match ($stateId) {
            (int) config('constants.states.pending') => 'amber',
            (int) config('constants.states.rented') => 'green',
            default => 'blue',
        };
    }

    public function stateLegend(): array
    {
        return [
            ['label' => __('sports.reservation_state_pending'), 'color' => $this->stateColors((int) config('constants.states.pending'))],
            ['label' => __('sports.reservation_state_rented'), 'color' => $this->stateColors((int) config('constants.states.rented'))],
            ['label' => __('sports.reservation_state_reserved'), 'color' => $this->stateColors((int) config('constants.states.reserved'))],
        ];
    }
}; ?>

<section class="flex h-full w-full flex-col">
    <x-document.layout
        :title="trans_choice('sports.reservations', 2)"
        :breadcrumbs="[
            ['label' => trans_choice('sports.sports', 2), 'url' => null],
            ['label' => trans_choice('sports.reservations', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
        </x-slot:buttons>
        @if ($this->installations->isEmpty())
            <div class="flex flex-col items-center gap-2 py-8">
                <flux:icon.calendar-days class="size-12" variant="outline" />
                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('sports.no_installations') }}</p>
            </div>
        @else
            <div class="mb-4 flex shrink-0 flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div class="w-full md:w-80">
                    <flux:select size="sm" wire:model.live="installationId" :label="trans_choice('sports.installations', 1)">
                        @foreach ($this->installations as $installation)
                            <flux:select.option :value="$installation->id">{{ $installation->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @foreach ($this->stateLegend() as $state)
                        <flux:badge :color="$state['color']" label="{{ $state['label'] }}" />
                    @endforeach
                </div>
            </div>

            <livewire:sports.calendar :events="$this->events" class="min-h-0 flex-1 overflow-y-auto" />
        @endif

        <x-slot:modals>
            <flux:modal wire:model.self="showDetailModal" class="md:w-lg">
                @if ($this->detailReservation)
                    <livewire:pages::sports.reservations.reservation-detail
                        :installation-id="$installationId"
                        :reservation-id="$detailReservationId"
                        :key="'reservation-detail-'.$detailReservationId"
                    />
                    <div class="flex gap-2 mt-4">
                        <flux:button size="sm" variant="danger" icon="trash" wire:click="confirmDelete"><span class="hidden md:inline">{{ __('generic.button_delete') }}</span></flux:button>
                        @if ($this->detailReservation->origin == 'intranet' && !in_array($this->detailReservation->states_id, [config('constants.states.cancelled'), config('constants.states.rented')]))
                        <flux:button size="sm" variant="primary" icon="arrow-path" wire:click="confirmRepeat"><span class="hidden md:inline">{{ __('sports.button_repeat') }}</span></flux:button>
                        @endif
                        <flux:spacer />
                        <flux:button size="sm" variant="primary" icon="envelope" wire:click="sendEmail">{{ __('generic.button_send') }}</flux:button>
                        <flux:button size="sm" variant="primary" icon="file-pdf" wire:click="downloadPDF">PDF</flux:button>
                    </div>
                @endif
            </flux:modal>
            <flux:modal wire:model.self="showDeleteModal" class="md:w-96">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('sports.delete_reservation') }}</flux:heading>
                        <flux:text class="mt-2">{{ __('generic.confirm_delete') }}</flux:text>
                    </div>
                    @if ($this->relatedReservationsCount > 0)
                        <flux:checkbox wire:model="deleteRelated" :label="__('sports.delete_related')" />
                    @endif
                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:button variant="ghost" wire:click="cancelDelete">{{ __('generic.button_cancel') }}</flux:button>
                        <flux:button variant="danger" wire:click="doDelete">{{ __('generic.button_delete') }}</flux:button>
                    </div>
                </div>
            </flux:modal>
            <flux:modal wire:model.self="showRepeatModal" class="md:w-lg">
                @if ($this->detailReservation)
                    <livewire:pages::sports.reservations.reservation-repeat
                        :installation-id="$installationId"
                        :reservation-id="$detailReservationId"
                        :key="'reservation-repeat-'.$detailReservationId"
                    />
                @endif
            </flux:modal>
            <flux:modal wire:model.self="showReservationsDetailModal" class="md:w-lg">
                @if ($this->date)
                    <livewire:pages::sports.reservations.reservations-detail
                        :installation-id="$installationId"
                        :selected-date="$selectedDate"
                        :key="'reservations-detail-'.$selectedDate.$installationId"
                    />
                @endif
            </flux:modal>
            <flux:modal wire:model.self="showNewReservationModal" class="w-[95%]! md:w-auto! md:max-w-[65vw]! p-4!">
                @if ($this->date)
                    <livewire:sports.reservation-new
                        :installation_id="$installationId"
                        :form_date="$selectedDate"
                        :allow_reservation="true"
                        :key="'reservation-new-'.$selectedDate.$installationId"
                    />
                @endif
            </flux:modal>
        </x-slot:modals>
    </x-document.layout>
</section>
