<?php

use App\Classes\UserSession;
use App\Models\Menu;
use App\Models\TownHall;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{

    public function mount(): void
    {
        UserSession::user_session_update();

        // $townhall_id = session('townhall_id', -1);
        // $townhall = TownHall::find($townhall_id);
    }
    public function with(): array
    {
        $townhall_id = session('townhall_id', -1);
        $favorites = Menu::emtGetUser(Auth::user()->id, 1, $townhall_id);
        // $favorites = length($favorites) > 0 ? $favorites->all() : [];
        return [
            'pageTitle' => __('generic.home'),
            'breadcrumbs' => [
                ['label' => __('generic.home'), 'url' => null],
            ],
            'favorites' => $favorites, //$favorites,

        ];
    }

}; ?>

<section class="flex h-full w-full flex-col">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
        </x-slot:buttons>
        <div class="flex h-full min-h-0 flex-col gap-6 overflow-y-auto lg:flex-row">
            <div class="grid gap-4 grid-cols-2 md:grid-cols-4 w-full md:place-content-start place-content-center md:auto-rows-auto auto-rows-fr">
                @forelse ($favorites as $favorite)
                    @php
                        $vcDescFav = json_decode($favorite['description'], true);
                        $vcDescFav = $vcDescFav[app()->getLocale()]??$vcDescFav[config('app.fallback_locale')];
                    @endphp
                    @foreach ($favorite['submenu'] as $submenu)
                        @php
                            $vcDescSubmenu = json_decode($submenu['description'],true);
                            $vcDescSubmenu = $vcDescSubmenu[app()->getLocale()]??$vcDescSubmenu[config('app.fallback_locale')];
                            $vcURL = ($submenu['type']=='url') ? $submenu['route'] : emt_signedURL($submenu['route']);
                            $icon = ($submenu['hero_icon']) ? $submenu['hero_icon'] : $favorite['hero_icon'];
                            $icon = str_replace('heroicon-o-', '', $icon);
                        @endphp
                        <a href="{{ $vcURL }}"
                            class="relative flex flex-col rounded-xl border border-neutral-200 dark:border-neutral-700 p-4 bg-accent-foreground">
                            <flux:heading class="text-center" size="lg">{{ $vcDescFav }}</flux:heading>
                            <div class="flex flex-1 items-center justify-center my-2">
                                <flux:icon name="{{ $icon }}" class="size-12" />
                            </div>

                            <flux:text class="text-center">
                                {{ $vcDescSubmenu ?? '' }}
                            </flux:text>
                        </a>
                    @endforeach
                @empty
                    <flux:card class="md:col-span-4 col-span-2 p-4" data-flux-card="bg-white dark:bg-neutral-900">
                        <h3 class="text-lg font-bold text-center">{{ __('generic.no_favorites') }}</h3>
                    </flux:card>
                @endforelse
            </div>
        </div>
    </x-document.layout>
</section>
