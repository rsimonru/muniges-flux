<?php

use App\Classes\PdfFile;
use App\Exports\SportsEventsRegistrationsExport;
use App\Models\Select;
use App\Models\SportsEvent;
use App\Models\SportsEventsPayment;
use App\Models\SportsEventsRegistration;
use App\Models\SportsEventsRegistrationsPayment;
use App\Models\TreasuryBillingCode;
use App\Traits\WithFilters;
use App\Traits\WithSorting;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;

new class extends Component {
    use WithPagination;
    use WithFilters;
    use WithSorting;

    public array $selected = [];
    public bool $filterOpen = false;
    public ?int $payments_id = null;
    public string $expiration_date = '';
    public ?int $event_id = null;

    public function mount(): void
    {
        $this->filter_name = 'sports-registrations';
        $this->getFilters();

        if (session('events_id')) {
            $this->event_id = session('events_id');
            $this->filter['events_id'] = $this->event_id;
        } else {
            $events = Select::emtGet('sports_events');
            $this->filter['events_id'] = $events[0]['value'] ?? null;
            $this->event_id = $this->filter['events_id'];
        }
        $this->sortByField = $this->filter['sort'] ?? 'id';
        $this->sortDirection = $this->filter['order'] ?? 'desc';
    }

    public function with(): array
    {
        $this->getFilters();

        $eventId = $this->event_id;
        $events = Select::emtGet('sports_events');
        $event = $eventId ? SportsEvent::emtGet($eventId) : null;
        return [
            'event' => $event,
            'events' => $events,
            'activities' => $eventId ? Select::emtGet('sports_events_activities', $eventId) : [],
            'states' => Select::emtGet('states', SportsEventsRegistration::class),
            'registrations' => SportsEventsRegistration::emtGet(
                records_in_page: $this->filter['iPerPage'] ?? config('constants.pagination.DEFAULT_PAGE_RECORDS'),
                sort: [$this->sortByField => $this->sortDirection],
                filters: $this->getMergeFilters(),
                with: ['state', 'sports_events_registrations_activities_all.sports_events_activity', 'sports_events_registrations_activities_all.state'],
            ),
            'events_payments' => $eventId ? Select::emtGet('sports_events_payments', $this->filter['events_id']) : [],
        ];
    }

    public function downloadExcel()
    {
        $file_name = 'InscripcionesDeportivas.xlsx';
        $export = new SportsEventsRegistrationsExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

    public function updatedFilterEventsId(?int $value): void
    {
        if (!$value) {
            $events = Select::emtGet('sports_events');
            $this->filter['events_id'] = $events[0]['value'] ?? null;
            $this->event_id = $this->filter['events_id'];
        } else {
            $this->event_id = $value;
            $this->filter['events_id'] = $this->event_id;
        }
        $this->filter['activities_ids'] = [];
        $this->selected = [];
        $this->searchRecords(true);
    }

    public function initValues(): void
    {
        $events = Select::emtGet('sports_events');
        $this->filter['events_id'] = $events[0]['value'] ?? null;
    }

    public function generatePayments(): void
    {
        if ($this->selected) {
            $validatedData = $this->validate([
                'payments_id' => 'required|exists:sports_events_payments,id',
                'expiration_date' => 'required|date',
            ]);
            $generated = SportsEventsRegistrationsPayment::emtGet(0,-1,[],[
                'townhalls_id' => session('townhall_id'),
                'events_id' => $this->filter['events_id'],
                'registrations_ids' => $this->selected,
                'payments_id' => $this->payments_id,
            ]);
            $to_generate = array_diff_key($this->selected, $generated->pluck('registrations_id')->toArray());

            $event_payment = SportsEventsPayment::emtGet($this->payments_id);
            $registrations = SportsEventsRegistration::emtGet(0,-1,[],['registrations_id' => $to_generate]);

            $perioric_payments_id = config('constants.sports_events_payments_types.periodic');
            foreach ($to_generate as $registrations_id) {
                $payment = new SportsEventsRegistrationsPayment();
                $payment->registrations_id = $registrations_id;
                $payment->payments_id = $this->payments_id;

                $bcode = new TreasuryBillingCode();
                $bcode->townhalls_id = session('townhall_id');
                $bcode->vat = ($registrations[$registrations_id]->tutor_vat) ? $registrations[$registrations_id]->tutor_vat : $registrations[$registrations_id]->vat;
                $bcode->passport = 0;
                $bcode->thirdparty = ($registrations[$registrations_id]->tutor_name) ? $registrations[$registrations_id]->tutor_name : ($registrations[$registrations_id]->name.' '.$registrations[$registrations_id]->surname);
                $bcode->procedures_id = $event_payment->sports_event->procedures_id;
                $bcode->model = SportsEventsRegistrationsPayment::class;
                $bcode->models_id = $payment->id;
                $bcode->record = $registrations[$registrations_id]->id;
                $bcode->liquidation = $payment->id;
                $bcode->expiration_date = $this->expiration_date;
                $bcode->observations = $event_payment->sports_event->name.' - '.$event_payment->description.' - '.$registrations[$registrations_id]->name.' '.$registrations[$registrations_id]->surname;
                $bcode->states_id = config('constants.states.pending');
                $bcode->amount = 0;
                $activities = $registrations[$registrations_id]->sports_events_registrations_activities_all;
                foreach ($activities as $activity) {
                    $from_date = ($activity->registration_date<$event_payment->from_date) ? $event_payment->from_date:$activity->registration_date;
                    $from_date = $from_date->startOfMonth();
                    $to_date = ($activity->withdrawl_date>$event_payment->to_date || empty($activity->withdrawl_date)) ? $event_payment->to_date:$activity->withdrawl_date;
                    if ($to_date > $from_date) {
                        $to_date = $to_date->endOfMonth();
                        if ($event_payment->types_id == $perioric_payments_id) {
                            $bcode->amount += ($event_payment->amount - $activity->periodic_discount) * (round($to_date->diffInDays($from_date)/30));
                        } else {
                            if ($event_payment->sports_event->pay_reg_by_id) {
                                $bcode->amount += ($event_payment->amount - $activity->registration_discount);
                            } else {
                                $bcode->amount = ($event_payment->amount - $activity->registration_discount);
                            }
                        }
                    }
                }

                $bcode->save();

                $payment->billing_code = $bcode->code;
                $payment->bcodes_id = $bcode->id;
                $payment->save();

                TreasuryBillingCode::where('id', $bcode->id)
                    ->update([
                        'models_id'=> $payment->id,
                        'model'=> get_class($payment),
                        'liquidation'=> $payment->id,
                    ]);
            }
            $generated_count = length($to_generate);
            Flux::toast(variant: 'info', text: trans_choice('sports.info_generated_payments', ($generated_count==1) ? 1:2, ['payments' => $generated_count]));
        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_registrations_selected'));
        }
        $this->modal('generate-payments')->close();
    }
    public function generatePdf()
    {
        if ($this->selected) {
            $pdf = new PdfFile();
            $registrations = SportsEventsRegistration::emtGet(
                records_in_page: -1,
                filters:['registrations_ids' => $this->selected],
                with:[
                    'sports_event.townhall',
                    'sports_events_registrations_activities.sports_events_activity',
                    'sports_events_registrations_payments.sports_events_payment'
                ]
            );
            $pdf->documents = $registrations->all();
            $pdf->data = [
                'townhall' => $registrations->first()->sports_event->townhall,
            ];
            $data = $pdf->generateFromTemplate('pdfs.sport_event_registration');

            return response()->streamDownload(
                fn () => print($data),
                'Inscripciones.pdf',
                ['Content-Type' => 'application/pdf']
            );
        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_registrations_selected'));
        }
        $this->modal('export-registrations')->close();
    }
    public function generateZip()
    {
        if ($this->selected) {
            $registrations = SportsEventsRegistration::emtGet(
                records_in_page: -1,
                filters:['registrations_ids' => $this->selected],
                with:[
                    'sports_event.townhall',
                    'sports_events_registrations_activities.sports_events_activity',
                    'sports_events_registrations_payments.sports_events_payment'
                ]
            );
            $pdf = new PdfFile();
            $pdf->zip = true;
            $pdf->file_name = 'Inscripcion';
            $pdf->documents = $registrations->all();
            $pdf->data = [
                'townhall' => $registrations->first()->sports_event->townhall,
            ];
            $data = $pdf->generateFromTemplate('pdfs.sport_event_registration');

            return response()->streamDownload(
                fn () => print($data),
                'Inscripciones.zip',
                ['Content-Type' => 'application/zip']
            );
        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_registrations_selected'));
        }
        $this->modal('export-registrations')->close();
    }

    #[On('activity-updated', 'activityUpdated')]
    public function activityUpdated()
    {
        $this->searchRecords(true);
    }

}; ?>

<section class="flex flex-col w-full h-full">
    <x-documents.layout
        :title="trans_choice('sports.registrations', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name').' | '.trans_choice('generic.groups', 1)"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => trans_choice('sports.sports', 2), 'url' => null],
            ['label' => trans_choice('sports.registrations', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button size="sm" variant="primary"
                @click="$wire.selected.length ? $flux.modal('export-registrations').show() : $flux.toast({ variant: 'danger', text: '{{ __('sports.no_registrations_selected') }}' })"
                icon="file-pdf" class="cursor-pointer">
                {{ __('generic.button_print') }}
            </flux:button>
            <flux:button size="sm" variant="primary"
                @click="$wire.selected.length ? $flux.modal('generate-payments').show() : $flux.toast({ variant: 'danger', text: '{{ __('sports.no_registrations_selected') }}' })"
                icon="plus" class="cursor-pointer">
                {{ trans_choice('sports.payments', 2) }}
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="file-plus" href="{{ route('sports.registrations.create', ['events_id' => $event_id]) }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>

        @if ($event)
            <flux:heading size="lg" class="mb-4 text-center">{{ $event->name }}</flux:heading>
        @endif

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-19rem)] md:h-[calc(100vh-13rem)]" :paginate="$registrations">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center"><flux:checkbox.all /></flux:table.column>
                    <flux:table.column sortable :sorted="$sortByField === 'sports_events_registrations.sequential'" :direction="$sortDirection" wire:click="sortBy('sports_events_registrations.sequential')">{{ __('generic.sequential') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortByField === 'sports_events_registrations.surname'" :direction="$sortDirection" wire:click="sortBy('sports_events_registrations.surname')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortByField === 'sports_events_registrations.vat'" :direction="$sortDirection" wire:click="sortBy('sports_events_registrations.vat')">{{ __('sports.vat') }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortByField === 'sports_events_registrations.birthday'" :direction="$sortDirection" wire:click="sortBy('sports_events_registrations.birthday')">{{ __('sports.birthday') }}</flux:table.column>
                    <flux:table.column>{{ trans_choice('generic.states', 1) }}</flux:table.column>
                    <flux:table.column>{{ trans_choice('sports.activities', 2) }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortByField === 'sports_events_registrations.created_at'" :direction="$sortDirection" wire:click="sortBy('sports_events_registrations.created_at')">{{ __('generic.created') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($registrations as $registration)
                        <flux:table.row :key="$registration->id">
                            <flux:table.cell align="center">
                                @if ($registration->states_id == config('constants.states.active'))
                                    <flux:checkbox wire:model="selected" value="{{ $registration->id }}" />
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ $registration->sequential }}</flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer" :href="route('sports.registrations.edit', $registration->id)" wire:navigate>
                                {{ $registration->surname }}, {{ $registration->name }}
                            </flux:table.cell>
                            <flux:table.cell>{{ $registration->vat }}</flux:table.cell>
                            <flux:table.cell>{{ $registration->birthday?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$registration->states_id == config('constants.states.active') ? 'green' : 'red'">
                                    {{ $registration->state?->description }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex flex-col gap-1">
                                    @foreach ($registration->sports_events_registrations_activities_all as $activity)
                                        <span wire:click="$dispatch('show-activity-edit', { activity_id: {{ $activity->id }} })">{{ $activity->sports_events_activity?->name }}{{ $activity->group_name ? ' ['.$activity->group_name.']' : '' }}</span>
                                        @if ($activity->states_id==config('constants.states.inactive'))
                                            <div class="flex w-full">
                                                <flux:badge :color="$activity->states_id == config('constants.states.active') ? 'green' : 'red'">
                                                    {{ $activity->state?->description }} {{ ($activity->withdrawl_date) ? $activity->withdrawl_date->format('d/m/Y'):'' }}
                                                </flux:badge>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $registration->created_at?->format('d/m/Y') }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="8">{{ __('sports.no_registrations') }}</flux:table.cell></flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:checkbox.group>

        <x-slot:modals>
            <flux:modal name="filter-records" flyout>
                <div class="space-y-6">
                    <flux:heading size="lg">{{ __('generic.filter') }}</flux:heading>
                    <flux:select wire:model.live="filter.events_id" variant="listbox" label="{{ trans_choice('sports.events', 1) }}">
                        @foreach ($events as $option)
                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:pillbox wire:model="filter.activities_ids" variant="combobox" multiple
                        label="{{ trans_choice('sports.activities', 1) }}" placeholder="{{ __('generic.choose') }}">
                        @foreach ($activities as $option)
                            <flux:pillbox.option :value="$option['value']">{{ $option['option'] }}</flux:pillbox.option>
                        @endforeach
                    </flux:pillbox>
                    <flux:select wire:model="filter.states_id" variant="listbox" label="{{ trans_choice('generic.states', 1) }}"
                        clearable placeholder="{{ __('generic.choose') }}">
                        @foreach ($states as $option)
                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:modal.close>
                            <flux:button size="sm" variant="ghost" wire:click="deleteFilter">{{ __('generic.button_delete_filter') }}</flux:button>
                        </flux:modal.close>
                        <flux:button size="sm" variant="primary" wire:click="searchRecords(true)">
                            {{ __('generic.filter') }}
                        </flux:button>
                    </div>
                </div>
            </flux:modal>
            <flux:modal name="generate-payments" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('sports.generate_payments') }}</flux:heading>
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <flux:select wire:model="payments_id" variant="listbox" label="{{ trans_choice('sports.payments', 1) }}" error="payments_id">
                            @foreach ($events_payments as $option)
                                <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:date-picker label="{{ __('sports.expiration_date') }}"
                            wire:model="expiration_date" locale="es-ES" start-day="1" error="expiration_date" />
                    </div>

                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:button icon="file-pdf" size="sm" variant="primary" wire:click="generatePayments()">
                            {{ __('generic.button_generate') }}
                        </flux:button>
                    </div>
                </div>
            </flux:modal>
            <flux:modal name="export-registrations" class="w-[95%]! md:w-auto! ">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('generic.export_file') }}</flux:heading>
                    </div>

                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:button icon="file-pdf" size="sm" variant="primary" wire:click="generatePdf()">
                            {{ __('generic.button_generate') }} PDF
                        </flux:button>
                        <flux:button icon="folder-archive" size="sm" variant="primary" wire:click="generateZip()">
                            {{ __('generic.button_generate') }} ZIP
                        </flux:button>
                    </div>
                </div>
            </flux:modal>
            <livewire:pages::sports.registrations.registration-activity-edit />
        </x-slot:modals>
    </x-documents.layout>
</section>
