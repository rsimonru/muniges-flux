<?php

use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public array $events = [];

    public string $initialDate = '';

    public string $date = '';

    public string $year = '';

    public string $view = 'month';

    public function mount(): void
    {
        $this->date = $this->parseDate($this->initialDate ?: now()->format('Y-m-d'))->format('Y-m-d');
        $this->year = $this->parseDate($this->date)->format('Y');
        $this->view = in_array($this->view, ['day', 'week', 'month'], true) ? $this->view : 'month';
    }

    public function updatedYear(): void
    {
        $this->validate(['year' => 'required|integer|digits:4|min:1|max:9999']);

        $date = $this->parseDate($this->date);
        $this->date = $date->addYearsNoOverflow((int) $this->year - $date->year)->format('Y-m-d');
        $this->dispatch('updated-date', date: $date);
    }

    public function setView(string $view): void
    {
        if (in_array($view, ['day', 'week', 'month'], true)) {
            $this->view = $view;
        }
    }

    public function previousPeriod(): void
    {
        $date = $this->parseDate($this->date);

        $this->date = (match ($this->view) {
            'day' => $date->subDay(),
            'week' => $date->subWeek(),
            default => $date->subMonth(),
        })->format('Y-m-d');
        $this->year = $this->parseDate($this->date)->format('Y');
        $this->resetValidation('year');
        $this->dispatch('updated-date', date: $date);
    }

    public function nextPeriod(): void
    {
        $date = $this->parseDate($this->date);

        $this->date = (match ($this->view) {
            'day' => $date->addDay(),
            'week' => $date->addWeek(),
            default => $date->addMonth(),
        })->format('Y-m-d');
        $this->year = $this->parseDate($this->date)->format('Y');
        $this->resetValidation('year');
        $this->dispatch('updated-date', date: $date);
    }

    public function today(): void
    {
        $this->date = now()->format('Y-m-d');
        $this->year = $this->parseDate($this->date)->format('Y');
        $this->resetValidation('year');
        $this->dispatch('updated-date', date: $this->parseDate($this->date));
    }

    public function selectDay(string $date): void
    {
        $this->dispatch('calendar-day-click', selectedDate: $date);
    }

    public function selectDayEvents(string $date): void
    {
        $this->dispatch('calendar-day-events-click', selectedDate: $date);
    }

    public function selectEvent(int $index): void
    {
        if (isset($this->events[$index])) {
            $this->dispatch('calendar-event-click', selectedEvent: $this->events[$index]);
        }
    }


    #[On('updated-events', 'events: $events')]
    public function setEvents(array $events): void
    {
        $this->events = $events;
    }

    public function eventsForDate(string $date): array
    {
        $matched = [];
        foreach ($this->events as $index => $event) {
            $eventDate = $event['date'] ?? $event['start'] ?? null;

            if ($eventDate && $this->parseDate((string) $eventDate)->format('Y-m-d') === $date) {
                $event['_index'] = $index;
                $matched[] = $event;
            }
        }

        return $matched;
    }

    public function monthDays(): array
    {
        $month = $this->parseDate($this->date)->startOfMonth();
        $gridStart = $month->copy()->startOfWeek(1);
        $days = [];

        for ($index = 0; $index < 42; $index++) {
            $day = $gridStart->copy()->addDays($index);
            $days[] = [
                'date' => $day->format('Y-m-d'),
                'day' => $day->day,
                'inMonth' => $day->month === $month->month,
                'isToday' => $day->isToday(),
            ];
        }

        return $days;
    }

    public function weekDays(): array
    {
        $weekStart = $this->parseDate($this->date)->startOfWeek(1);
        $days = [];

        for ($index = 0; $index < 7; $index++) {
            $day = $weekStart->copy()->addDays($index);
            $days[] = [
                'date' => $day->format('Y-m-d'),
                'day' => $day->day,
                'name' => $day->locale(app()->getLocale())->isoFormat('ddd'),
                'isToday' => $day->isToday(),
            ];
        }

        return $days;
    }

    public function periodTitle(): string
    {
        $date = $this->parseDate($this->date)->locale(app()->getLocale());

        return match ($this->view) {
            'day' => $date->isoFormat('D MMMM'),
            'week' => $date->copy()->startOfWeek(1)->isoFormat('D MMM')
                .' - '.$date->copy()->endOfWeek(7)->isoFormat('D MMM'),
            default => $date->isoFormat('MMMM'),
        };
    }

    private function parseDate(string $date): Carbon
    {
        try {
            return Carbon::parse($date);
        } catch (Throwable) {
            return Carbon::today();
        }
    }
};
?>

<div {{ $attributes->merge(['class' => 'flex w-full min-h-0 flex-1 flex-col']) }}>
    <div class="mb-4 flex shrink-0 flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-start">

            <div class="flex items-center gap-1">
                <flux:button size="sm" variant="ghost" icon="chevron-left" square aria-label="Previous" wire:click="previousPeriod" />
                <h2 class="text-lg text-zinc-900 dark:text-white sm:text-xl min-w-32">
                    {{ $this->periodTitle() }}
                </h2>
                <div class="w-20">
                    <flux:input size="sm" type="text" inputmode="numeric" maxlength="4" :aria-label="trans_choice('generic.years', 1)" wire:model.change.live="year" input:class="text-center" />
                    <flux:error name="year" />
                </div>
                <flux:button size="sm" variant="ghost" icon="chevron-right" square aria-label="Next" wire:click="nextPeriod" />
            </div>
        </div>

        <div class="flex items-center gap-2">
            <flux:badge
                as="button"
                color="indigo"
                wire:click="today"
                title="{{ __('generic.today') }}"
                aria-label="{{ __('generic.today') }}"
                class="shrink-0 cursor-pointer"
            >
                {{ now()->day }}
            </flux:badge>

            <div class="grid grid-cols-3 gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-800 sm:flex">
                @foreach (['day' => __('generic.day'), 'week' => __('generic.week'), 'month' => __('generic.month')] as $value => $label)
                    <flux:button
                        size="sm"
                        :variant="$view === $value ? 'primary' : 'ghost'"
                        wire:click="setView('{{ $value }}')"
                        class="justify-center"
                    >
                        {{ __($label) }}
                    </flux:button>
                @endforeach
            </div>
        </div>
    </div>

    @if ($view === 'month')
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-xl border border-indigo-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="grid shrink-0 grid-cols-7 border-b border-indigo-100 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                @foreach ([__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')] as $weekday)
                    <div class="min-w-0 px-1 py-3 text-center text-xs font-semibold text-indigo-600 sm:text-sm dark:text-indigo-400">
                        <span class="sm:hidden">{{ mb_substr($weekday, 0, 3) }}</span>
                        <span class="hidden sm:inline">{{ $weekday }}</span>
                    </div>
                @endforeach
            </div>

            <div class="grid min-h-0 flex-1 grid-cols-7 auto-rows-fr overflow-y-auto">
                @foreach ($this->monthDays() as $day)
                    @php
                        $dayEvents = $this->eventsForDate($day['date']);
                    @endphp
                    <div
                        wire:click="selectDay('{{ $day['date'] }}')"
                        wire:key="month-day-{{ $day['date'] }}"
                        class="relative cursor-pointer border-r border-b border-indigo-100 p-1 text-left transition-colors hover:bg-indigo-50/40 sm:min-h-24 sm:p-2 dark:border-zinc-700 dark:hover:bg-zinc-800"
                    >
                        <div class="mb-1 flex h-6 items-center sm:h-7">
                            @if ($day['isToday'])
                                <span class="flex size-6 items-center justify-center rounded-full bg-indigo-600 text-xs font-semibold text-white sm:size-7">
                                    {{ $day['day'] }}
                                </span>
                            @else
                                <span class="text-xs font-medium {{ $day['inMonth'] ? 'text-zinc-800 dark:text-zinc-200' : 'text-zinc-400 dark:text-zinc-600' }} sm:text-sm">
                                    {{ $day['day'] }}
                                </span>
                            @endif
                        </div>

                        <div class="hidden space-y-1 overflow-y-auto sm:block max-h-36">
                            @foreach ($dayEvents as $event)
                                <flux:button
                                    type="button"
                                    wire:click.stop="selectEvent({{ $event['_index'] }})"
                                    wire:key="month-event-{{ $day['date'] }}-{{ $event['_index'] }}"
                                    class="w-full truncate rounded-md px-2 py-1 text-left text-xs font-medium"
                                    variant="filled"
                                    color="{{ $event['color'] }}"
                                >
                                    <span class="block truncate font-bold ">{{ $event['title'] }}</span>
                                    <span class="block truncate">{{ $event['subtitle'] }}</span>

                                </flux:button>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap gap-1 sm:hidden">
                            @if(count($dayEvents) > 0)
                            <flux:badge
                                color="green"
                                label="{{ count($dayEvents) }}"
                                wire:click.stop="selectDayEvents('{{ $day['date'] }}')"
                                wire:key="mobile-event-{{ $day['date'] }}"
                            />
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($view === 'week')
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-xl border border-indigo-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="overflow-x-auto overflow-y-hidden">
                <div class="grid min-w-175 grid-cols-7">
                    @foreach ($this->weekDays() as $day)
                        @php $dayEvents = $this->eventsForDate($day['date']); @endphp
                        <div wire:click="selectDay('{{ $day['date'] }}')" wire:key="week-day-{{ $day['date'] }}" class="cursor-pointer border-r border-indigo-100 p-2 last:border-r-0 dark:border-zinc-700">
                            <div class="mb-3 flex items-center justify-between border-b border-indigo-100 pb-2 text-sm dark:border-zinc-700">
                                <span class="text-zinc-500">{{ $day['name'] }}</span>
                                @if ($day['isToday'])
                                    <span class="flex size-7 items-center justify-center rounded-full bg-indigo-600 text-xs font-semibold text-white">{{ $day['day'] }}</span>
                                @else
                                    <span class="font-semibold">{{ $day['day'] }}</span>
                                @endif
                            </div>
                            <div class="space-y-2 overflow-y-auto" style="max-height: calc(100vh - 200px);">
                                @foreach ($dayEvents as $event)
                                    <flux:button type="button" wire:click.stop="selectEvent({{ $event['_index'] }})"
                                        wire:key="week-event-{{ $day['date'] }}-{{ $event['_index'] }}"
                                        class="w-full rounded-md px-2 py-2 text-left text-xs"
                                        variant="filled"
                                        color="{{ $event['color'] }}">
                                        <span class="block font-semibold">{{ $event['title'] }}</span>
                                        <span class="block truncate">{{ $event['subtitle'] }}</span>
                                    </flux:button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        @php $dayEvents = $this->eventsForDate($this->parseDate($this->date)->format('Y-m-d')); @endphp
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-xl border border-indigo-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <button type="button" wire:click="selectDay('{{ $this->parseDate($this->date)->format('Y-m-d') }}')" class="w-full shrink-0 cursor-pointer border-b border-indigo-100 p-4 text-left text-sm font-semibold text-indigo-600 dark:border-zinc-700 dark:text-indigo-400">
                {{ $this->parseDate($this->date)->locale(app()->getLocale())->isoFormat('dddd, D MMMM') }}
            </button>
            <div class="min-h-0 flex-1 overflow-y-auto p-4">
                @forelse ($dayEvents as $event)
                    <flux:button type="button"
                        wire:click="selectEvent({{ $event['_index'] }})"
                        wire:key="day-event-{{ $event['_index'] }}"
                        class="mb-3 w-full rounded-lg p-4 text-left"
                        variant="filled"
                        color="{{ $event['color'] }}">
                        <span class="block font-semibold">{{ $event['title'] }}</span>
                        <span class="block truncate">{{ $event['subtitle'] }}</span>
                    </flux:button>
                @empty
                    <p class="text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('No events') }}</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
