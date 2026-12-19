<?php

use App\Models\SportsInstallation;
use App\Models\SportsInstallationsHoliday;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public ?int $year = null;

    #[Locked]
    public ?int $holidayId = null;

    public ?string $date = null;
    public bool $showHolidayModal = false;
    public bool $showHolidayDeleteModal = false;

    public function mount(int $id): void
    {
        SportsInstallation::findOrFail($id);
        $this->installationId = $id;
    }

    private function holidays(): Builder
    {
        SportsInstallation::findOrFail($this->installationId);

        return SportsInstallationsHoliday::where('installations_id', $this->installationId);
    }

    public function openHoliday(?int $year = null): void
    {
        SportsInstallation::findOrFail($this->installationId);
        if ($year === null) {
            abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);
        } else {
            abort_unless($year >= 1 && $year <= 9999, 404);
        }

        $this->resetValidation();
        $this->year = $year;
        $this->date = today()->format('Y-m-d');
        $this->showHolidayModal = true;
    }

    public function saveHoliday(): void
    {
        SportsInstallation::findOrFail($this->installationId);
        if ($this->year === null) {
            abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);
        }

        $this->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [], ['date' => __('generic.date')]);

        $holiday = new SportsInstallationsHoliday();
        $holiday->installations_id = $this->installationId;
        $holiday->date = Carbon::parse($this->date)->startOfDay();

        if (! $holiday->save()) {
            $this->addError('date', __('sports.holiday_already_exists'));

            return;
        }

        $this->year = $holiday->date->year;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
    }

    public function confirmHolidayDelete(int $id): void
    {
        $this->holidays()->findOrFail($id);
        $this->resetValidation();
        $this->holidayId = $id;
        $this->showHolidayDeleteModal = true;
    }

    public function deleteHoliday(): void
    {
        abort_if($this->holidayId === null, 404);
        $this->holidays()->findOrFail($this->holidayId)->delete();
        $this->holidayId = null;
        $this->showHolidayDeleteModal = false;
    }

    public function with(): array
    {
        SportsInstallation::findOrFail($this->installationId);

        return [
            'years' => SportsInstallationsHoliday::emtGetYear(
                records_in_page: -1,
                filters: ['installations_id' => $this->installationId],
            ),
            'holidays' => $this->year === null
                ? collect()
                : $this->holidays()->whereYear('date', $this->year)->orderBy('date')->get(),
        ];
    }
}; ?>

<div class="space-y-4">
    <div class="flex justify-end">
        @if (app()->getLocale() === config('app.fallback_locale'))
            <flux:button size="sm" icon="plus" variant="primary" wire:click="openHoliday">
                {{ __('generic.button_new') }}
            </flux:button>
        @endif
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column align="center">{{ trans_choice('generic.years', 1) }}</flux:table.column>
            <flux:table.column align="center">{{ trans_choice('generic.days', 2) }}</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($years as $item)
                <flux:table.row :key="$item->year">
                    <flux:table.cell align="center" wire:click="openHoliday({{ $item->year }})" class="cursor-pointer">
                        {{ $item->year }}
                    </flux:table.cell>
                    <flux:table.cell align="center">{{ $item->holidays }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="2" align="center">
                        <flux:badge color="red">{{ __('sports.no_holidays') }}</flux:badge>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal wire:model.self="showHolidayModal" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('sports.edit_holiday') }} @if ($year) - {{ $year }} @endif</flux:heading>
            <form wire:submit="saveHoliday" class="flex flex-wrap items-end gap-4">
                <flux:date-picker wire:model="date" label="{{ __('generic.date') }}" :locale="app()->getLocale()" start-day="1" error="date" />
                <flux:button type="submit" variant="primary" icon="plus">{{ __('generic.button_add') }}</flux:button>
            </form>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('generic.date') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($holidays as $holiday)
                        <flux:table.row :key="$holiday->id">
                            <flux:table.cell>{{ $holiday->date->format(config('locale.languages.'.app()->getLocale().'.5')) }}</flux:table.cell>
                            <flux:table.cell align="center">
                                <flux:button variant="danger" size="sm" icon="trash" wire:click="confirmHolidayDelete({{ $holiday->id }})"
                                    tooltip="{{ __('generic.button_delete') }}" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="2" align="center">
                                <flux:badge color="red">{{ __('sports.no_holidays') }}</flux:badge>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_close') }}</flux:button></flux:modal.close>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showHolidayDeleteModal">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="deleteHoliday">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
