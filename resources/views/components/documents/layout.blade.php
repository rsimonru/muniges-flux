@props([
    'title' => '',
    'search' => '',
    'summary' => null,
    'filter_labels' => null,
    'searchPlaceholder' => '',
    'breadcrumbs' => [],
])
@php
    $hasFilterRecordsModal = isset($modals)
        && ! $modals->isEmpty()
        && str_contains($modals->toHtml(), 'data-modal="filter-records"');
@endphp
{{-- <div class="h-[calc(100vh-6rem)] md:h-[calc(100vh-3rem)] flex flex-col"> --}}
<div class="flex-1 flex flex-col min-h-0">
    <div class="relative mb-1 w-full">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between border-b border-(--color-accent-content) pb-2 mb-1">
            <flux:breadcrumbs>
                <flux:breadcrumbs.item href="{{ route('dashboard') }}" icon="home" />
                @foreach ($breadcrumbs as $breadcrumb)
                    @if (isset($breadcrumb['url']) && $breadcrumb['url'])
                        <flux:breadcrumbs.item :href="$breadcrumb['url']">{{ $breadcrumb['label'] }}</flux:breadcrumbs.item>
                    @else
                        <flux:breadcrumbs.item>{{ $breadcrumb['label'] }}</flux:breadcrumbs.item>
                    @endif
                @endforeach
            </flux:breadcrumbs>

            @if (isset($buttons) && !$buttons->isEmpty())
                <div class="flex items-center justify-end gap-3">
                    {{ $buttons }}
                </div>
            @endif
        </div>
    </div>
    <div class="flex-1 flex items-start max-md:flex-col min-h-0">
        <div class="flex-1 self-stretch h-full min-h-0">
            <div class="mt-2 w-full h-full min-h-0">
                <div class="my-2 w-full max-w-full h-full min-h-0 space-y-6">
                    <!-- Search Bar -->
                    <div class="flex items-center gap-2">
                        <div class="w-full">
                            @if(isset($filter_labels) && $filter_labels['FilterOn'])
                                <div class="hidden md:block">
                                    <flux:button size="sm" icon:trailing="trash"
                                        class="cursor-pointer"
                                        wire:click="deleteFilter()"
                                        tooltip="{{ __('generic.button_delete_filter') }}"
                                    >
                                        {{ __('generic.button_delete_filter') }}
                                    </flux:button>
                                    @foreach ($filter_labels['aValues'] as $key => $filter_label)
                                        @if(length($filter_label['aValues']) > 0)
                                            <flux:button size="sm" variant="primary" color="sky" class="cursor-pointer"
                                                icon:trailing="x-mark"
                                                wire:click="deleteLabelFilter('{{ $key }}')"
                                                tooltip="{{ __('generic.button_delete_filter') . ' ' . $filter_label['label'] }}">
                                                {{ $filter_label['label'] . ' ('.length($filter_label['aValues']).')' }}
                                            </flux:button>
                                        @endif
                                    @endforeach
                                </div>
                                <div class="block md:hidden">
                                    <flux:dropdown>
                                        <flux:button size="sm" icon:trailing="chevron-down">{{ __('generic.button_filter') }}</flux:button>
                                        <flux:menu keep-open>
                                            <flux:menu.item icon="trash" wire:click="deleteFilter()">
                                                {{ __('generic.button_delete_filter') }}
                                            </flux:menu.item>
                                            <flux:menu.separator />
                                            @foreach ($filter_labels['aValues'] as $key => $filter_label)
                                                @if(length($filter_label['aValues']) > 0)
                                                    <flux:menu.item icon="x-mark" wire:click="deleteLabelFilter('{{ $key }}')">
                                                        {{ $filter_label['label'] . ' ('.length($filter_label['aValues']).')' }}
                                                    </flux:menu.item>
                                                @endif
                                            @endforeach
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>
                            @endif
                        </div>
                        @if ($hasFilterRecordsModal)
                            <flux:modal.trigger name="filter-records">
                                <flux:button size="sm" icon="funnel" variant="outline" class="cursor-pointer">
                                    <span class="hidden md:inline">{{ __('generic.button_filter') }}</span>
                                </flux:button>
                            </flux:modal.trigger>
                        @endif
                        <div class="w-full md:w-1/4">
                            <flux:input
                                wire:model.live.debounce.300ms="{{ $search }}"
                                :placeholder="(empty($searchPlaceholder) ? __('generic.search').' ...' : $searchPlaceholder.' ...')"
                                type="text"
                                class="w-full"
                                size="sm"
                            >
                                <x-slot name="iconTrailing">
                                    <flux:icon.magnifying-glass variant="outline" />
                                </x-slot>
                            </flux:input>
                        </div>
                    </div>

                    {{ $slot }}

                </div>
            </div>
        </div>

        @if (isset($modals) && !$modals->isEmpty())
            {{ $modals }}
        @endif
    </div>
</div>
