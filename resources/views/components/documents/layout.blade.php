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
        && str_contains($modals->toHtml(), 'name="filter-records"');
@endphp
<div>
    <div class="h-[calc(100vh-9rem)] md:h-[calc(100vh-6rem)] flex flex-col">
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
            <flux:separator variant="subtle" class="my-2"/>
        </div>
        <div class="flex items-start max-md:flex-col">
            <div class="flex-1 self-stretch">
                <div class="mt-2 w-full">
                    <div class="my-2 w-full max-w-full space-y-6">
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
        </div>
        @if (isset($modals) && !$modals->isEmpty())
            {{ $modals }}
        @endif
    </div>
    @if (isset($this->summary) && $this->summary)
    <!-- Summary Bar -->
    <div class="sticky bottom-0 bg-white dark:bg-zinc-900 border-t border-zinc-200 dark:border-zinc-800 shadow-lg mt-auto overflow-x-auto">
        <div class="max-w-7xl mx-auto px-4 py-1 md:py-2">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-6">
                    <div class="text-right">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ trans_choice('general.registers', 2) }}</div>
                        <div class="text-xs md:text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ number_format($this->summary->invitations_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    @if(isset($this->summary->capacity) && $this->summary->capacity > 0)
                    <div class="text-right">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('events.capacity') }}</div>
                        <div class="text-xs md:text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ number_format($this->summary->capacity ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    @endif
                </div>
                <div class="flex items-center gap-2 md:gap-8">
                    <div class="text-right">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('invitations.draft') }}</div>
                        <div class="text-xs md:text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ number_format($this->summary->draft_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('invitations.sent') }}</div>
                        <div class="text-xs md:text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ number_format($this->summary->sent_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-right border-l border-zinc-200 dark:border-zinc-700 pl-4 md:pl-8">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('invitations.without_response') }}</div>
                        <div class="text-xs md:text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ number_format($this->summary->without_response_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('invitations.rejected') }}</div>
                        <div class="text-xs md:text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ number_format($this->summary->rejected_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('invitations.confirmed') }}</div>
                        <div class="text-md md:text-lg font-bold text-zinc-900 dark:text-zinc-100">
                            {{ number_format($this->summary->confirmed_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-right border-l border-zinc-200 dark:border-zinc-700 pl-4 md:pl-8">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('invitations.sent_reconfirmation') }}</div>
                        <div class="text-xs md:text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                            {{ number_format($this->summary->sent_reconfirmation_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('invitations.reconfirmed') }}</div>
                        <div class="text-md md:text-lg font-bold text-zinc-900 dark:text-zinc-100">
                            {{ number_format($this->summary->reconfirmed_count ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
