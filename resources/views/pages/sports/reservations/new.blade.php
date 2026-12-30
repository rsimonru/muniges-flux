<?php

use App\Classes\emtSign;
use App\Models\SportsInstallation;
use App\Models\SportsInstallationsReservation;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $installation_id = null;
    public ?int $reservation_id = null;

    public string $selectedDate = '';

    public function mount(?int $installation_id = null, ?int $reservation_id = null, ?string $token = null): void
    {
        $this->installation_id = $installation_id;
        $this->selectedDate = today()->format('Y-m-d');
        $this->reservation_id = $reservation_id;

        if ($reservation_id &&!emtSign::hasValidSignature($reservation_id, $token)) {
            redirect()->to('/');
        };

        if ($installation_id &&!emtSign::hasValidSignature($installation_id, $token)) {
            redirect()->to('/');
        };

        if (empty($this->installation_id) && !empty($this->reservation_id)) {
            $reservation = SportsInstallationsReservation::emtGet(
                model_id: $this->reservation_id,
                with: ['sports_installations_resource.sports_installations_resources_group.sports_installation'],
            );
            if (!$reservation) {
                abort(404);
            }
            $this->selectedDate = $reservation->from_date->format('Y-m-d');
            $this->installation_id = $reservation->sports_installations_resource->sports_installations_resources_group->sports_installation->id;
        }
    }

    public function with(): array
    {
        return [
            'pageTitle' => trans_choice('sports.installations', 2),
            'breadcrumbs' => [
                ['label' => trans_choice('sports.sports', 2), 'url' => null],
                ['label' => trans_choice('sports.installations', 2), 'url' => null],
            ],
        ];
    }

}; ?>

<section class="flex w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
        </x-slot:buttons>
        <div class="flex h-full min-h-0 flex-col gap-6 overflow-y-auto lg:flex-row">
            <livewire:sports.reservation-new
                :installation_id="$installation_id"
                :reservation_id="$reservation_id"
                :form_date="$selectedDate"
                :allow_reservation="false"
                :key="'reservation-new-'.$selectedDate.$installation_id.'-'.$reservation_id"
            />
        </div>
    </x-document.layout>
</section>
