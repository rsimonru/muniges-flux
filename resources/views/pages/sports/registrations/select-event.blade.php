<?php

use App\Models\SportsEvent;
use Livewire\Component;

new class extends Component
{

    public function with(): array
    {
        return [
            'pageTitle' => trans_choice('sports.registrations', 2),
            'breadcrumbs' => [
                ['label' => trans_choice('sports.sports', 2), 'url' => null],
                ['label' => trans_choice('sports.registrations', 2), 'url' => null],
            ],
            'events' => $this->getEvents(),
        ];
    }
    /**
     * Get filtered and sorted groups
     */
    public function getEvents()
    {
        $events = SportsEvent::emtGet(
            records_in_page: 20,
            filters: [
                'townhall_id' => session('townhall_id'),
                // 'inscriptions_active' => true,
            ],
            sort: ['id' => 'desc'],
        );

        return $events;
    }

}; ?>

<section class="flex flex-col w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
        </x-slot:buttons>
        <div class="flex flex-col gap-6 lg:flex-row">
            <div class="grid gap-4 grid-cols-2 md:grid-cols-4 w-full place-content-center ">
                @forelse ($events as $event)
                    <div class="relative aspect-video rounded-xl border border-neutral-200 dark:border-neutral-700 p-4 bg-accent-foreground">
                        <h3 class="md:text-lg font-bold text-center">{{ $event->name }}</h3>
                        <p class="text-center text-xs ">{{ $event->inscription_from->format('d/m/Y') }} - {{ $event->inscription_to->format('d/m/Y') }}</p>
                        <a href="{{ route('sports.registrations.create', ['events_id' => $event->id]) }}" class="absolute inset-0"></a>
                    </div>
                @empty
                    <flux:card class="col-span-2 p-4 bg-white!" data-flux-card="bg-white dark:bg-neutral-900">
                        <h3 class="text-lg font-bold text-center">{{ __('sports.no_active_registrations') }}</h3>
                    </flux:card>
                @endforelse
            </div>
        </div>
    </x-document.layout>
</section>
