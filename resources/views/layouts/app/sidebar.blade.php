<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="flex flex-col min-h-dvh bg-zinc-50 dark:bg-zinc-900">
        <flux:sidebar sticky collapsible="mobile" class="bg-zinc-50 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            @php
                $menus = session('menus');
            @endphp
            <flux:navlist variant="outline" class="flex-1 overflow-y-auto overflow-x-hidden">
            @foreach ($menus as $menu)
                @php
                    $menu_desc = json_decode($menu['description'],true);
                    $menu_desc = $menu_desc[app()->getLocale()] ?? $menu_desc[config('app.fallback_locale')];
                    $group = '';
                    $last_group = '';
                    $opened_group = false;
                    $submenu = array_first($menu['submenu']);
                    $fragments = explode('/', $submenu['route']);
                    array_shift($fragments);
                    $route = $fragments[0] . '*';
                @endphp
                <flux:navlist.group :heading="$menu_desc" class="grid" expandable :expanded="request()->routeIs($route) && $route != '*'">
                @foreach ($menu['submenu'] as $submenu)
                    @php
                        $group_description = ($submenu['group_description']) ? json_decode($submenu['group_description'],true) : json_decode($menu['description'],true);
                        $group_description = $group_description[app()->getLocale()] ?? $group_description[config('app.fallback_locale')];
                    @endphp

                    @if (!empty($submenu['group']) && $submenu['group'] != $menu_desc && ($loop->first || (!empty($submenu['group']) && $submenu['group'] != $group)))
                        @php
                            $last_group = $group;
                            $group = $submenu['group'];
                            $opened_group = true;
                        @endphp
                        <flux:navlist.item icon:trailing="bars-2">
                            {{ $group_description }}
                        </flux:navlist.item>
                    @endif

                    @php
                        $submenu_desc = json_decode($submenu['description'],true);
                        $submenu_desc = $submenu_desc[app()->getLocale()] ?? $submenu_desc[config('app.fallback_locale')];
                        $icon = ($submenu['hero_icon']) ? $submenu['hero_icon'] : $menu['hero_icon'];
                        $icon = str_replace('heroicon-o-', '', $icon);
                        $fragments = explode('/', $submenu['route']);
                        array_shift($fragments);
                        $subroute = $fragments[0].'.'.$fragments[1] . '*';
                    @endphp
                    <flux:navlist.item :icon="$icon" :href="$submenu['route']" :current="request()->routeIs($subroute) && !empty($subroute)" wire:navigate>
                        {{ $submenu_desc }}
                    </flux:navlist.item>

                    @if ($opened_group && $last_group != $group)
                        @php
                            $opened_group = false;
                        @endphp
                    @endif
                @endforeach
                </flux:navlist.group>
            @endforeach
            </flux:navlist>

            @if (session('user_level_id') > 1)
            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
            @else
                <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                    <flux:radio value="light" icon="sun"></flux:radio>
                    <flux:radio value="dark" icon="moon"></flux:radio>
                    <flux:radio value="system" icon="computer-desktop"></flux:radio>
                </flux:radio.group>
            @endif
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header container class="lg:hidden sticky top-0 bg-zinc-50 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:button variant="ghost" size="sm" href="/">
                <img src="/storage/townhalls/{{ session('townhall_id') }}/logo_peq.png" />
            </flux:button>

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                @if(session('user_level_id') > 1)
                    <flux:profile
                        :initials="auth()->user()->initials()"
                        icon-trailing="chevron-down"
                    />
                @else
                    <flux:button size="sm">
                        <flux:icon name="sun" />
                    </flux:button>
                @endif

                <flux:menu>
                    @if (session('user_level_id') > 1)
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />
                    @endif
                    <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                        <flux:radio value="light" icon="sun"></flux:radio>
                        <flux:radio value="dark" icon="moon"></flux:radio>
                        <flux:radio value="system" icon="computer-desktop"></flux:radio>
                    </flux:radio.group>
                    @if (session('user_level_id') > 1)
                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                    @endif
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group position="top end" class="pt-24">
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
