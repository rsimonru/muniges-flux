<?php

use App\Models\Select;
use App\Models\StaffArea;
use App\Models\StaffEmployee;
use App\Models\StaffEmployeesArea;
use App\Models\StaffEmployeesFreeday;
use App\Models\StaffSigning;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public ?int $employee_id = null;
    public bool $isEditing = false;
    public ?StaffEmployee $employee = null;
    public string $activeTab = 'general-tab';
    public bool $showDeleteModal = false;

    // Form fields
    public ?string $name = null;
    public ?string $surname = null;
    public ?string $vat = null;
    public ?string $ss_number = null;
    public ?string $address = null;
    public ?string $town = null;
    public ?string $province = null;
    public ?string $zip = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $mobile = null;
    public ?string $birthday = null;
    public ?string $sex = null;
    public ?string $position = null;
    public ?string $contract_start = null;
    public ?string $contract_end = null;
    public ?int $holidays = null;
    public ?int $freedays = null;
    public ?int $antiquity = null;
    public ?string $journey_hours = null;
    public ?int $journey_start = null;
    public ?int $journey_end = null;
    public ?string $signing_provider_code = null;
    public ?string $observations = null;
    public bool $employee_active = true;

    // Tab data
    public array $employee_areas = [];
    public ?int $freedays_year = null;
    public ?int $signings_year = null;
    public ?int $summaries_year = null;

    protected function rules(): array
    {
        $dateFormat = config('locale.languages.'.app()->getLocale().'.5');

        return [
            'name' => ['required', 'string', 'min:3'],
            'surname' => ['required', 'string', 'min:4'],
            'vat' => ['required', 'string', 'spanish_personal_id'],
            'ss_number' => ['required', 'string'],
            'address' => ['required', 'string', 'min:4'],
            'town' => ['required', 'string', 'min:4'],
            'province' => ['required', 'string', 'min:4'],
            'zip' => ['required', 'string', 'spanish_postal_code'],
            'sex' => ['required', 'string'],
            'email' => ['required_without_all:phone,mobile', 'nullable', 'email'],
            'phone' => ['required_without_all:email,mobile', 'nullable', 'string', 'min:9'],
            'mobile' => ['required_without_all:phone,email', 'nullable', 'string', 'min:9'],
            'birthday' => ['required', 'date_format:'.$dateFormat],
            'contract_start' => ['required', 'date_format:'.$dateFormat],
            'contract_end' => ['nullable', 'date_format:'.$dateFormat],
            'position' => ['required', 'string', 'min:2'],
            'holidays' => ['required', 'integer', 'gte:0'],
            'freedays' => ['required', 'integer', 'gte:0'],
            'antiquity' => ['required', 'integer', 'gte:0'],
            'journey_hours' => ['required', 'regex:/^\d+(\,\d{1,2})?$/'],
            'journey_start' => ['required', 'integer'],
            'journey_end' => ['required', 'integer'],
            'signing_provider_code' => ['nullable', 'string'],
            'observations' => ['nullable', 'string'],
        ];
    }

    public function mount(?int $id = null): void
    {
        $this->employee_id = $id;
        $this->signings_year = now()->year;
        $this->summaries_year = now()->year;
        $this->freedays_year = now()->year;

        if ($this->employee_id) {
            $this->isEditing = true;
            $this->employee = StaffEmployee::emtGet(
                model_id: $this->employee_id,
                filters: ['townhalls_id' => session('townhall_id')],
                with: ['areas', 'state', 'user']
            );
            $this->fillFormFromModel();
        } else {
            $this->employee = new StaffEmployee();
            $this->employee_active = true;
        }
    }

    private function fillFormFromModel(): void
    {
        $dateFormat = config('locale.languages.'.app()->getLocale().'.5');
        $e = $this->employee;

        $this->name = $e->name;
        $this->surname = $e->surname;
        $this->vat = $e->vat;
        $this->ss_number = $e->ss_number;
        $this->address = $e->address;
        $this->town = $e->town;
        $this->province = $e->province;
        $this->zip = $e->zip;
        $this->email = $e->email;
        $this->phone = $e->phone;
        $this->mobile = $e->mobile;
        $this->birthday = $e->birthday?->format($dateFormat);
        $this->sex = $e->sex;
        $this->position = $e->position;
        $this->contract_start = $e->contract_start?->format($dateFormat);
        $this->contract_end = $e->contract_end?->format($dateFormat);
        $this->holidays = $e->holidays;
        $this->freedays = $e->freedays;
        $this->antiquity = $e->antiquity;
        $this->journey_hours = $e->journey_hours ? str_replace('.', ',', (string) $e->journey_hours) : null;
        $this->journey_start = $e->journey_start;
        $this->journey_end = $e->journey_end;
        $this->signing_provider_code = $e->signing_provider_code;
        $this->observations = $e->observations;
        $this->employee_active = ($e->states_id == config('constants.states.active'));

        // Load employee areas
        $this->employee_areas = $e->staff_employees_areas->keyBy('areas_id')->toArray();
    }

    public function with(): array
    {
        $areas = StaffArea::emtGet(0, 0, ['description->'.app()->getLocale() => 'asc'], [
            'townhalls_id' => session('townhall_id'),
        ]);

        $freedays = collect();
        $signings = collect();
        $freedays_summaries = collect();
        $signings_summaries = collect();

        if ($this->employee_id) {
            // Freedays
            $freedays_filters = ['employees_id' => $this->employee_id];
            if ($this->freedays_year) {
                $freedays_filters['date'] = [
                    Carbon::createFromFormat('Y-m-d', $this->freedays_year.'-01-01'),
                    Carbon::createFromFormat('Y-m-d', $this->freedays_year.'-12-31'),
                ];
            }
            $freedays = StaffEmployeesFreeday::emtGet(0, -1, ['from_date' => 'desc'], $freedays_filters);

            // Signings
            $signings_filters = [
                'townhalls_id' => session('townhall_id'),
                'employees_id' => $this->employee_id,
            ];
            if ($this->signings_year) {
                $signings_filters['date'] = ['sign_at',
                    Carbon::createFromFormat('Y-m-d', $this->signings_year.'-01-01'),
                    Carbon::createFromFormat('Y-m-d', $this->signings_year.'-12-31')];
            }
            $signings = StaffSigning::emtGet(0, 0, ['staff_signings.date' => 'desc'], $signings_filters);

            // Freedays summaries
            $summaries_filters = [
                'townhalls_id' => session('townhall_id'),
                'employees_id' => $this->employee_id,
            ];
            if ($this->summaries_year) {
                $summaries_filters['date'] = [
                    Carbon::createFromFormat('Y-m-d', $this->summaries_year.'-01-01'),
                    Carbon::createFromFormat('Y-m-d', $this->summaries_year.'-12-31'),
                ];
            }
            $freedays_summaries = StaffEmployeesFreeday::emtGetSummary($summaries_filters, -1, ['reasons_id']);

            // Signings summaries
            if ($this->summaries_year) {
                $summaries_filters['date'] = ['sign_at',
                    Carbon::createFromFormat('Y-m-d', $this->summaries_year.'-01-01'),
                    Carbon::createFromFormat('Y-m-d', $this->summaries_year.'-12-31')];
            }
            $signings_summaries = StaffSigning::emtGetSummary($summaries_filters, -1, ['month']);
        }

        return [
            'pageTitle' => $this->employee_id ? ($this->employee?->surname.', '.$this->employee?->name ?? __('generic.new')) : __('generic.new'),
            'breadcrumbs' => [
                ['label' => __('staff.staff'), 'url' => null],
                ['label' => trans_choice('staff.employees', 2), 'url' => route('staff.employees.index')],
                ['label' => $this->employee_id ? ($this->employee?->surname ?? $this->employee_id) : __('generic.new'), 'url' => null],
            ],
            'areas' => $areas,
            'weekdays' => Select::emtGet('weekdays'),
            'years' => Select::emtGet('years', 10, 1),
            'freedays' => $freedays,
            'signings' => $signings,
            'freedays_summaries' => $freedays_summaries,
            'signings_summaries' => $signings_summaries,
        ];
    }

    public function updatedEmployeeAreas($value, $key): void
    {
        $area_id = (int) $key;
        $existing = StaffEmployeesArea::where('areas_id', $area_id)
            ->where('employees_id', $this->employee_id)
            ->first();

        if ($value === false && $existing) {
            $existing->delete();
        } elseif ($value !== false && ! $existing) {
            $earea = new StaffEmployeesArea();
            $earea->areas_id = $area_id;
            $earea->employees_id = $this->employee_id;
            $earea->save();
        }

        $this->employee = StaffEmployee::emtGet(
            model_id: $this->employee_id,
            filters: ['townhalls_id' => session('townhall_id')],
            with: ['areas', 'state', 'user']
        );
        $this->employee_areas = $this->employee->staff_employees_areas->keyBy('areas_id')->toArray();
    }

    public function saveEmployee(): void
    {
        $this->validate();

        $dateFormat = config('locale.languages.'.app()->getLocale().'.5');

        if ($this->isEditing) {
            $this->employee = $this->employee ?: StaffEmployee::find($this->employee_id);
        } else {
            $this->employee = new StaffEmployee();
            $this->employee->townhalls_id = session('townhall_id');
        }

        $this->employee->states_id = $this->employee_active ? config('constants.states.active') : config('constants.states.inactive');
        $this->employee->name = $this->name ?? '';
        $this->employee->surname = $this->surname ?? '';
        $this->employee->vat = $this->vat ?? '';
        $this->employee->ss_number = $this->ss_number ?? '';
        $this->employee->address = $this->address ?? '';
        $this->employee->town = $this->town ?? '';
        $this->employee->province = $this->province ?? '';
        $this->employee->zip = $this->zip ?? '';
        $this->employee->email = $this->email ?? '';
        $this->employee->phone = $this->phone ?? '';
        $this->employee->mobile = $this->mobile ?? '';
        $this->employee->birthday = $this->birthday ? Carbon::createFromFormat($dateFormat, $this->birthday) : null;
        $this->employee->sex = $this->sex;
        $this->employee->position = $this->position ?? '';
        $this->employee->contract_start = $this->contract_start ? Carbon::createFromFormat($dateFormat, $this->contract_start) : null;
        $this->employee->contract_end = $this->contract_end ? Carbon::createFromFormat($dateFormat, $this->contract_end) : null;
        $this->employee->holidays = $this->holidays;
        $this->employee->freedays = $this->freedays;
        $this->employee->antiquity = $this->antiquity;
        $this->employee->journey_hours = str_replace(',', '.', $this->journey_hours ?? '0');
        $this->employee->journey_start = $this->journey_start;
        $this->employee->journey_end = $this->journey_end;
        $this->employee->signing_provider_code = $this->signing_provider_code;
        $this->employee->observations = $this->observations;
        $this->employee->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));

        if (! $this->isEditing) {
            $this->redirect(route('staff.employees.edit', $this->employee->id), navigate: true);
        } else {
            $this->dispatch('$refresh');
        }
    }

    public function deleteEmployee(): void
    {
        $this->employee?->delete();
        Flux::toast(variant: 'danger', text: __('staff.employee_deleted'));
        $this->redirect(route('staff.employees.index'), navigate: true);
    }
}; ?>

<section class="flex flex-col w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
            <flux:button size="sm" variant="filled" :href="route('staff.employees.index')" wire:navigate>
                {{ __('generic.button_cancel') }}
            </flux:button>
            @if ($employee_id)
                <flux:button size="sm" variant="danger" icon="trash" x-on:click="$wire.showDeleteModal = true" tooltip="{{ __('generic.button_delete') }}" />
            @endif
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveEmployee">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>

        <flux:tab.group class="flex flex-col h-full">
            <flux:tabs wire:model="activeTab" scrollable>
                <flux:tab name="general-tab" icon="user">{{ __('generic.general') }}</flux:tab>
                @if ($employee_id)
                    <flux:tab name="areas-tab" icon="squares-2x2">{{ trans_choice('staff.areas', 2) }}</flux:tab>
                    <flux:tab name="freedays-tab" icon="calendar"> {{ __('staff.permissions') }}</flux:tab>
                    <flux:tab name="signings-tab" icon="clock">{{ trans_choice('staff.signings', 2) }}</flux:tab>
                    <flux:tab name="summary-tab" icon="chart-bar">{{ __('generic.summary') }}</flux:tab>
                @endif
            </flux:tabs>

            <flux:tab.panel name="general-tab" class="pt-2! flex flex-1 min-h-0 overflow-y-auto">
                <form class="grid w-full content-start gap-4 md:grid-cols-12" wire:submit="saveEmployee">
                    <div class="md:col-span-4">
                        <flux:input wire:model="name" :label="__('generic.name')" />
                        <flux:error name="name" />
                    </div>
                    <div class="md:col-span-5">
                        <flux:input wire:model="surname" :label="__('generic.surname')" />
                        <flux:error name="surname" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:input wire:model="vat" :label="__('staff.vat')" />
                        <flux:error name="vat" />
                    </div>

                    <div class="md:col-span-4">
                        <flux:input wire:model="ss_number" :label="__('staff.ss_number')" />
                        <flux:error name="ss_number" />
                    </div>
                    <div class="md:col-span-8">
                        <flux:input wire:model="address" :label="__('generic.address')" />
                        <flux:error name="address" />
                    </div>

                    <div class="md:col-span-5">
                        <flux:input wire:model="town" :label="__('generic.town')" />
                        <flux:error name="town" />
                    </div>
                    <div class="md:col-span-4">
                        <flux:input wire:model="province" :label="__('generic.province')" />
                        <flux:error name="province" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:input wire:model="zip" :label="__('generic.zip')" class="text-right" />
                        <flux:error name="zip" />
                    </div>

                    <div class="md:col-span-6">
                        <flux:input wire:model="email" :label="__('generic.email')" type="email" />
                        <flux:error name="email" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:input wire:model="phone" :label="__('generic.phone')" />
                        <flux:error name="phone" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:input wire:model="mobile" :label="__('generic.mobile')" />
                        <flux:error name="mobile" />
                    </div>

                    <div class="md:col-span-3">
                        <flux:input type="date" wire:model="birthday" :label="__('staff.birthday')" />
                        <flux:error name="birthday" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:select wire:model="sex" variant="listbox" :label="__('staff.sex')" placeholder="{{ __('staff.choose_sex') }}">
                            <flux:select.option value="H">{{ __('generic.man') }}</flux:select.option>
                            <flux:select.option value="M">{{ __('generic.woman') }}</flux:select.option>
                        </flux:select>
                        <flux:error name="sex" />
                    </div>
                    <div class="md:col-span-6">
                        <flux:input wire:model="position" :label="__('staff.position')" />
                        <flux:error name="position" />
                    </div>

                    <div class="md:col-span-3">
                        <flux:input type="date" wire:model="contract_start" :label="__('staff.contract_start')" />
                        <flux:error name="contract_start" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:input type="date" wire:model="contract_end" :label="__('staff.contract_end')" />
                        <flux:error name="contract_end" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:input type="number" wire:model="holidays" :label="__('staff.holidays')" class="text-right" />
                        <flux:error name="holidays" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:input type="number" wire:model="freedays" :label="__('staff.free_days')" class="text-right" />
                        <flux:error name="freedays" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:input type="number" wire:model="antiquity" :label="__('staff.antiquity')" class="text-right" />
                        <flux:error name="antiquity" />
                    </div>

                    <div class="md:col-span-2">
                        <flux:input wire:model="journey_hours" :label="__('staff.journey_hours')" class="text-right" />
                        <flux:error name="journey_hours" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:select wire:model="journey_start" variant="listbox" :label="__('staff.journey_start')" placeholder="{{ __('staff.choose_day') }}">
                            @foreach ($weekdays as $day)
                                <flux:select.option :value="$day['value']">{{ $day['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="journey_start" />
                    </div>
                    <div class="md:col-span-3">
                        <flux:select wire:model="journey_end" variant="listbox" :label="__('staff.journey_end')" placeholder="{{ __('staff.choose_day') }}">
                            @foreach ($weekdays as $day)
                                <flux:select.option :value="$day['value']">{{ $day['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="journey_end" />
                    </div>
                    <div class="md:col-span-4">
                        <flux:input wire:model="signing_provider_code" :label="__('staff.signing_provider_code')" class="text-right" />
                        <flux:error name="signing_provider_code" />
                    </div>

                    <div class="md:col-span-12">
                        <flux:textarea wire:model="observations" :label="__('generic.observations')" rows="2" />
                        <flux:error name="observations" />
                    </div>

                    <div class="md:col-span-12 flex items-center gap-4">
                        <flux:checkbox wire:model="employee_active" :label="__('generic.active')" />
                        @if($employee?->created_at)
                            <span class="text-sm text-zinc-500">{{ __('generic.created') }}: {{ $employee->created_at->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                </form>
            </flux:tab.panel>

            @if ($employee_id)
                <flux:tab.panel name="areas-tab" class="pt-2! flex-1 min-h-0 overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                        @foreach ($areas as $area)
                            <flux:checkbox
                                wire:model.live="employee_areas.{{ $area->id }}"
                                :label="$area->description"
                                :value="$area->id"
                                :checked="isset($employee_areas[$area->id])"
                            />
                        @endforeach
                    </div>
                </flux:tab.panel>

                <flux:tab.panel name="freedays-tab" class="pt-2! flex-1 min-h-0 overflow-y-auto">
                    <div class="flex flex-col gap-4">
                        <div class="flex gap-2 items-end">
                            <flux:select wire:model.live="freedays_year" variant="listbox" :label="trans_choice('generic.years', 1)" class="w-40" clearable>
                                @foreach ($years as $year)
                                    <flux:select.option :value="$year['value']">{{ $year['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>

                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column>{{ __('generic.date') }}</flux:table.column>
                                <flux:table.column align="center">{{ trans_choice('staff.days', 2) }}</flux:table.column>
                                <flux:table.column align="center">{{ trans_choice('staff.reasons', 1) }}</flux:table.column>
                                <flux:table.column align="center">{{ trans_choice('generic.states', 1) }}</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @forelse($freedays as $freeday)
                                    <flux:table.row :key="$freeday->id">
                                        <flux:table.cell class="text-center">
                                            {{ $freeday->from_date?->format('d/m/Y') }} - {{ $freeday->to_date?->format('d/m/Y') ?? '??' }}
                                        </flux:table.cell>
                                        <flux:table.cell class="text-center">
                                            {{ $freeday->to_date ? ($freeday->to_date->diffInDays($freeday->from_date) + 1) : (today()->diffInDays($freeday->from_date) + 1) }}
                                        </flux:table.cell>
                                        <flux:table.cell class="text-center">
                                            <flux:badge size="sm" :style="'background-color: #'.($freeday->reason?->color?->value ?? 'cccccc')">
                                                {{ $freeday->reason?->description }}
                                            </flux:badge>
                                        </flux:table.cell>
                                        <flux:table.cell class="text-center">
                                            <flux:badge size="sm" :color="$freeday->state?->class ?? 'zinc'">{{ $freeday->state?->description }}</flux:badge>
                                        </flux:table.cell>
                                    </flux:table.row>
                                @empty
                                    <flux:table.row>
                                        <flux:table.cell colspan="4" class="text-center py-4 text-zinc-500">
                                            {{ __('staff.no_freedays') }}
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforelse
                            </flux:table.rows>
                        </flux:table>
                    </div>
                </flux:tab.panel>

                <flux:tab.panel name="signings-tab" class="pt-2! flex-1 min-h-0 overflow-y-auto">
                    <div class="flex flex-col gap-4">
                        <div class="flex gap-2 items-end">
                            <flux:select wire:model.live="signings_year" variant="listbox" :label="trans_choice('generic.years', 1)" class="w-40" clearable>
                                @foreach ($years as $year)
                                    <flux:select.option :value="$year['value']">{{ $year['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>

                        <flux:table>
                            <flux:table.columns>
                                <flux:table.column align="center">{{ __('generic.date') }}</flux:table.column>
                                <flux:table.column align="center">{{ __('staff.ckeck_in') }}</flux:table.column>
                                <flux:table.column align="center">{{ __('staff.ckeck_out') }}</flux:table.column>
                                <flux:table.column align="center">{{ __('staff.signing_time') }}</flux:table.column>
                                <flux:table.column align="center">{{ __('staff.balance_time') }}</flux:table.column>
                                <flux:table.column align="center">{{ trans_choice('staff.periods', 2) }}</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @forelse($signings as $signing)
                                    <flux:table.row :key="$signing->id">
                                        <flux:table.cell class="text-center">{{ $signing->date?->format('d/m/Y') }}</flux:table.cell>
                                        <flux:table.cell class="text-center">{{ $signing->sign_at?->format('H:i:s') }}</flux:table.cell>
                                        <flux:table.cell class="text-center">{{ $signing->clock_out_at?->format('H:i:s') }}</flux:table.cell>
                                        <flux:table.cell class="text-center">{{ emt_stringTime($signing->signing_time) }}</flux:table.cell>
                                        <flux:table.cell class="text-center {{ $signing->signing_balance < 0 ? 'text-red-600' : '' }}">{{ emt_stringTime($signing->signing_balance) }}</flux:table.cell>
                                        <flux:table.cell class="text-center">{{ count($signing->data['periods'] ?? []) ?: 1 }}</flux:table.cell>
                                    </flux:table.row>
                                @empty
                                    <flux:table.row>
                                        <flux:table.cell colspan="6" class="text-center py-4 text-zinc-500">
                                            {{ __('staff.no_signings') }}
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforelse
                            </flux:table.rows>
                        </flux:table>
                    </div>
                </flux:tab.panel>

                <flux:tab.panel name="summary-tab" class="pt-2! flex-1 min-h-0 overflow-y-auto">
                    <div class="flex flex-col gap-4">
                        <div class="flex gap-2 items-end">
                            <flux:select wire:model.live="summaries_year" variant="listbox" :label="trans_choice('generic.years', 1)" class="w-40">
                                @foreach ($years as $year)
                                    <flux:select.option :value="$year['value']">{{ $year['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <flux:card>
                                <flux:heading size="lg" class="mb-4">{{ __('staff.permissions') }}</flux:heading>
                                <flux:table>
                                    <flux:table.columns>
                                        <flux:table.column>{{ trans_choice('staff.reasons', 1) }}</flux:table.column>
                                        <flux:table.column align="center">{{ trans_choice('generic.days', 2) }}</flux:table.column>
                                    </flux:table.columns>
                                    <flux:table.rows>
                                        @forelse($freedays_summaries as $summary)
                                            <flux:table.row :key="$summary->reasons_id">
                                                <flux:table.cell>{{ $summary->reason }}</flux:table.cell>
                                                <flux:table.cell class="text-center">{{ $summary->total }}</flux:table.cell>
                                            </flux:table.row>
                                        @empty
                                            <flux:table.row>
                                                <flux:table.cell colspan="2" class="text-center py-4 text-zinc-500">{{ __('staff.no_freedays') }}</flux:table.cell>
                                            </flux:table.row>
                                        @endforelse
                                    </flux:table.rows>
                                </flux:table>
                            </flux:card>

                            <flux:card>
                                <flux:heading size="lg" class="mb-4">{{ trans_choice('staff.signings', 2) }}</flux:heading>
                                <flux:table>
                                    <flux:table.columns>
                                        <flux:table.column>{{ trans_choice('generic.months', 1) }}</flux:table.column>
                                        <flux:table.column align="center">{{ trans_choice('staff.signings', 2) }}</flux:table.column>
                                        <flux:table.column align="center">{{ __('staff.signing_time') }}</flux:table.column>
                                        <flux:table.column align="center">{{ __('staff.balance_time') }}</flux:table.column>
                                    </flux:table.columns>
                                    <flux:table.rows>
                                        @forelse($signings_summaries as $summary)
                                            <flux:table.row :key="$summary->month">
                                                <flux:table.cell class="text-center">{{ config('constants.months.'.$summary->month) }}</flux:table.cell>
                                                <flux:table.cell class="text-center">{{ $summary->signed_days }}</flux:table.cell>
                                                <flux:table.cell class="text-center">{{ emt_stringTime($summary->signing_time) }}</flux:table.cell>
                                                <flux:table.cell class="text-center {{ $summary->signing_balance < 0 ? 'text-red-600' : '' }}">{{ emt_stringTime($summary->signing_balance) }}</flux:table.cell>
                                            </flux:table.row>
                                        @empty
                                            <flux:table.row>
                                                <flux:table.cell colspan="4" class="text-center py-4 text-zinc-500">{{ __('staff.no_signings') }}</flux:table.cell>
                                            </flux:table.row>
                                        @endforelse
                                    </flux:table.rows>
                                </flux:table>
                            </flux:card>
                        </div>
                    </div>
                </flux:tab.panel>
            @endif
        </flux:tab.group>
    </x-document.layout>

    <flux:modal class="md:w-96" wire:model.self="showDeleteModal">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('staff.delete_employee') }}</flux:heading>
                <flux:text class="mt-2">{{ __('staff.delete_employee_warning') }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteEmployee">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
