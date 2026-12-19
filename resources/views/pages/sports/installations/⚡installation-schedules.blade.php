<?php

use App\Models\SportsInstallation;
use App\Models\SportsInstallationsReservation;
use App\Models\SportsInstallationsSchedule;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public ?int $scheduleId = null;

    public ?string $fromDate = null;
    public ?string $toDate = null;
    public ?string $fromHour = null;
    public ?string $toHour = null;
    public array $days = [
        'mon' => false, 'tue' => false, 'wed' => false, 'thu' => false,
        'fri' => false, 'sat' => false, 'sun' => false,
    ];
    public bool $sortDescending = true;
    public bool $showScheduleModal = false;
    public bool $showScheduleDeleteModal = false;

    public function mount(int $id): void
    {
        SportsInstallation::findOrFail($id);
        $this->installationId = $id;
    }

    private function getSchedules()
    {
        SportsInstallation::findOrFail($this->installationId);

        $schedules = SportsInstallationsSchedule::emtGet(
            records_in_page: -1,
            sort: ['from_date' => $this->sortDescending ? 'desc' : 'asc'],
            filters: ['installations_id' => $this->installationId],
        );

        return $schedules;
    }

    public function sortByDate(): void
    {
        $this->sortDescending = ! $this->sortDescending;
    }

    public function openSchedule(?int $id = null): void
    {
        $this->resetValidation();
        $this->scheduleId = $id;

        if ($id === null) {
            SportsInstallation::findOrFail($this->installationId);
            abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);
            $this->reset('fromDate', 'toDate', 'fromHour', 'toHour', 'days');
        } else {
            $schedule = SportsInstallationsSchedule::emtGet($id);
            $this->fromDate = $schedule->from_date->format('Y-m-d');
            $this->toDate = $schedule->to_date->format('Y-m-d');
            $this->fromHour = $schedule->from_hour->format('H:i');
            $this->toHour = $schedule->to_hour->format('H:i');
            foreach (array_keys($this->days) as $day) {
                $this->days[$day] = (bool) $schedule->$day;
            }
        }

        $this->showScheduleModal = true;
    }

    public function saveSchedule(): void
    {
        $schedule = $this->scheduleId === null ? new SportsInstallationsSchedule() : SportsInstallationsSchedule::emtGet($this->scheduleId);
        SportsInstallation::findOrFail($this->installationId);

        if ($this->scheduleId === null) {
            abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);
        }

        $this->validate([
            'fromDate' => ['required', 'date_format:Y-m-d'],
            'toDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'fromHour' => ['required', 'date_format:H:i'],
            'toHour' => ['required', 'date_format:H:i', 'after_or_equal:fromHour'],
            'days' => ['required', 'array:mon,tue,wed,thu,fri,sat,sun'],
            'days.mon' => ['required', 'boolean'],
            'days.tue' => ['required', 'boolean'],
            'days.wed' => ['required', 'boolean'],
            'days.thu' => ['required', 'boolean'],
            'days.fri' => ['required', 'boolean'],
            'days.sat' => ['required', 'boolean'],
            'days.sun' => ['required', 'boolean'],
        ], [], [
            'fromDate' => __('general.from_date'),
            'toDate' => __('general.to_date'),
            'fromHour' => __('sports.openning'),
            'toHour' => __('sports.closing'),
        ]);

        $schedule->installations_id = $this->installationId;
        $schedule->from_date = Carbon::parse($this->fromDate)->startOfDay();
        $schedule->to_date = Carbon::parse($this->toDate)->endOfDay();
        $schedule->from_hour = $this->fromHour;
        $schedule->to_hour = $this->toHour;
        foreach ($this->days as $day => $enabled) {
            $schedule->$day = $enabled;
        }

        if (! $schedule->save()) {
            $this->addError('schedule', __('sports.schedule_overlaps'));

            return;
        }

        $this->showScheduleModal = false;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
    }

    public function confirmScheduleDelete(int $id): void
    {
        $this->resetValidation();
        $this->scheduleId = $id;
        $this->showScheduleDeleteModal = true;
    }

    public function deleteSchedule(): void
    {
        abort_if($this->scheduleId === null, 404);
        $schedule = SportsInstallationsSchedule::emtGet($this->scheduleId);

        $schedule->delete();
        $this->showScheduleDeleteModal = false;
        $this->scheduleId = null;
    }
    public function render()
    {
        return $this->view([
            'schedules' => $this->getSchedules(),
            'weekdays' => config('constants.days'),
        ]);
    }
}; ?>

<div class="space-y-4">
    <div class="flex justify-end">
        @if (app()->getLocale() === config('app.fallback_locale'))
            <flux:button size="sm" icon="plus" variant="primary" wire:click="openSchedule">
                {{ __('generic.button_new') }}
            </flux:button>
        @endif
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column sortable :sorted="true" :direction="$sortDescending ? 'desc' : 'asc'" wire:click="sortByDate">
                {{ __('sports.from_to') }}
            </flux:table.column>
            <flux:table.column align="center">{{ trans_choice('sports.schedules', 1) }}</flux:table.column>
            <flux:table.column align="center">{{ trans_choice('generic.days', 2) }}</flux:table.column>
            <flux:table.column align="center"></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($schedules as $schedule)
                <flux:table.row :key="$schedule->id">
                    <flux:table.cell wire:click="openSchedule({{ $schedule->id }})" class="cursor-pointer">
                        {{ $schedule->from_date->format(config('locale.languages.'.app()->getLocale().'.5')) }} -
                        {{ $schedule->to_date->format(config('locale.languages.'.app()->getLocale().'.5')) }}
                    </flux:table.cell>
                    <flux:table.cell align="center">{{ $schedule->from_hour->format('H:i') }} - {{ $schedule->to_hour->format('H:i') }}</flux:table.cell>
                    <flux:table.cell align="center">
                        @foreach ($weekdays as $day)
                            @if ($schedule->{strtolower(substr($day['en'], 0, 3))})
                                {{ mb_substr($day[app()->getLocale()], 0, 3) }}
                            @endif
                        @endforeach
                    </flux:table.cell>
                    <flux:table.cell align="center">
                        <flux:button variant="danger" size="sm" icon="trash" wire:click="confirmScheduleDelete({{ $schedule->id }})"
                            tooltip="{{ __('generic.button_delete') }}" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" align="center">
                        <flux:badge color="red">{{ __('sports.no_schedules') }}</flux:badge>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal wire:model.self="showScheduleModal" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('sports.edit_schedule') }}</flux:heading>
            <form wire:submit="saveSchedule" class="space-y-6">
                <div class="grid gap-4 md:grid-cols-4">
                    <flux:date-picker wire:model="fromDate" label="{{ __('general.from_date') }}" :locale="app()->getLocale()" start-day="1" error="fromDate" selectable-header />
                    <flux:date-picker wire:model="toDate" label="{{ __('general.to_date') }}" :locale="app()->getLocale()" start-day="1" error="toDate" selectable-header />
                    <flux:input wire:model="fromHour" type="time" label="{{ __('sports.openning') }}" />
                    <flux:input wire:model="toHour" type="time" label="{{ __('sports.closing') }}" />
                </div>
                <div class="flex flex-wrap gap-4">
                    @foreach ($weekdays as $day)
                        <flux:checkbox wire:model="days.{{ strtolower(substr($day['en'], 0, 3)) }}"
                            :label="mb_substr($day[app()->getLocale()], 0, 3)" wire:key="day-{{ $day['en'] }}" />
                    @endforeach
                </div>
                <flux:error name="schedule" />
                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="save">{{ __('generic.button_save') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showScheduleDeleteModal">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <flux:error name="deleteSchedule" />
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="deleteSchedule">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
