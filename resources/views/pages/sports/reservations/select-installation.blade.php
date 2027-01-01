<?php

use App\Models\SportsInstallation;
use Livewire\Component;

new class extends Component
{

    public function with(): array
    {
        return [
            'pageTitle' => trans_choice('sports.installations', 2),
            'breadcrumbs' => [
                ['label' => trans_choice('sports.sports', 2), 'url' => null],
                ['label' => trans_choice('sports.installations', 2), 'url' => null],
            ],
            'installations' => $this->getInstallations(),
        ];
    }
    /**
     * Get filtered and sorted groups
     */
    public function getInstallations()
    {
        $installations = SportsInstallation::emtGet(
            records_in_page: 20,
            filters: [
                'townhall_id' => session('townhall_id'),
                // 'inscriptions_active' => true,
            ],
            sort: ['id' => 'desc'],
        );

        return $installations;
    }

}; ?>

<section class="flex w-full h-full">

    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
        </x-slot:buttons>
        <div class="flex h-full min-h-0 flex-col gap-6 overflow-y-auto lg:flex-row">
            <div class="grid gap-4 grid-cols-2 md:grid-cols-4 w-full md:place-content-start place-content-center md:auto-rows-auto auto-rows-fr">
                @forelse ($installations as $installation)
                    <a href="{{ route('sports.reservation-new.create', ['installation_id' => $installation->id, 'token' => $installation->token]) }}"
                        class="relative flex flex-col rounded-xl border border-neutral-200 dark:border-neutral-700 p-4 bg-accent-foreground">
                        <flux:heading class="text-center" size="lg">{{ $installation->name }}</flux:heading>
                        <div class="flex flex-1 items-center justify-center my-2">
                            <flux:icon name="{{ $installation->icon_class }}" class="size-12" />
                        </div>

                        <flux:text class="text-center">
                            {{ $installation->address }}
                        </flux:text>
                    </a>
                @empty
                    <flux:card class="col-span-2 p-4 bg-white!" data-flux-card="bg-white dark:bg-neutral-900">
                        <h3 class="text-lg font-bold text-center">{{ __('sports.no_active_installations') }}</h3>
                    </flux:card>
                @endforelse
            </div>
        </div>
    </x-document.layout>
</section>
