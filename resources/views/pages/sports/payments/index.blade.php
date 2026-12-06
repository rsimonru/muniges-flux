<?php

use App\Classes\PdfFile;
use App\Exports\SportsEventsRegistrationsPaymentsExport;
use App\Models\Select;
use App\Models\SportsEvent;
use App\Models\SportsEventsPayment;
use App\Models\SportsEventsRegistration;
use App\Models\SportsEventsRegistrationsPayment;
use App\Models\TownHall;
use App\Models\TreasuryBanksAccount;
use App\Models\TreasuryBillingCode;
use App\Notifications\SendSportsEventsRegistrationsPayment;
use App\Traits\WithFilters;
use App\Traits\WithSorting;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Notification;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;

new class extends Component {
    use WithPagination;
    use WithFilters;
    use WithSorting;

    public array $selected = [];
    public bool $filterOpen = false;
    public string $expiration_date = '';
    public ?int $event_id = null;
    public $showDeleteModal = false;
    public ?int $deleteId = null;

    public function mount(): void
    {
        $this->filter_name = 'sports-registrations-payments';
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
            'states' => Select::emtGet('states', SportsEventsRegistrationsPayment::class),
            'payments' => SportsEventsRegistrationsPayment::emtGet(
                records_in_page: $this->filter['iPerPage'] ?? config('constants.pagination.DEFAULT_PAGE_RECORDS'),
                sort: [$this->sortByField => $this->sortDirection],
                filters: $this->getMergeFilters(),
                with: [
                    'treasury_billing_code.state',
                    'sports_events_payment',
                    'sports_events_registration.sports_events_registrations_activities_all.sports_events_activity',
                    'sports_events_registration.sports_events_registrations_activities_all.state'
                ],
            ),
            'events_payments' => $eventId ? Select::emtGet('sports_events_payments', $this->filter['events_id']) : [],
        ];
    }

    public function downloadExcel()
    {
        $file_name = 'PagosInscripciones.xlsx';
        $export = new SportsEventsRegistrationsPaymentsExport($this->getMergeFilters());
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

    #[On('payment-updated', 'paymentUpdated')]
    public function paymentUpdated()
    {
        $this->searchRecords(true);
    }

    public function updateExpirationDate(): void
    {
        if ($this->selected) {
            TreasuryBillingCode::where('townhalls_id', session('townhall_id'))
                ->where('model', SportsEventsRegistrationsPayment::class)
                ->whereIn('models_id',  $this->selected)
                ->update(['expiration_date' => $this->expiration_date]);

            Flux::toast(variant: 'success', text: __('sports.expiration_date_updated'));
        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_payments_selected'));
        }
        $this->selected = [];
        $this->modal('update-expiration-date')->close();
    }
    public function generatePdf()
    {
        if ($this->selected) {
            $payments = SportsEventsRegistrationsPayment::emtGet(
                records_in_page: -1,
                filters:['payments_ids' => $this->selected],
                with: ['sports_events_registration.sports_event', 'treasury_billing_code']
            );

            $townhall = TownHall::find(session('townhall_id'));
            $html_accounts = view('components.documents.banks_accounts',[
                'css_style' => 'font-size: 10px;',
                'css_classes' => 'tbl-with-border',
                'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                    'townhalls_id' => $townhall->id,
                    'public' => 1,
                ]),
            ])->render();

            $pdf = new PdfFile();
            $pdf->documents = $payments->all();
            $pdf->data = [
                'townhall' => $townhall,
                'sac_url'=> "https://".$townhall->town_halls_urls->where('type', 'sac')->first()->url,
                'bank_accounts_html' => $html_accounts,
            ];
            $data = $pdf->generateFromTemplate('pdfs.sport_event_registration_payment', false);

            return response()->streamDownload(
                fn () => print($data),
                'Pagos_Inscripciones.pdf',
                ['Content-Type' => 'application/pdf']
            );
        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_payments_selected'));
        }
        $this->selected = [];
        $this->modal('export-registrations')->close();
    }
    public function generateZip()
    {
        if ($this->selected) {
            $payments = SportsEventsRegistrationsPayment::emtGet(
                records_in_page: -1,
                filters:['payments_ids' => $this->selected],
                with: ['sports_events_registration.sports_event', 'treasury_billing_code']
            );
            $townhall = TownHall::find(session('townhall_id'));
            $html_accounts = view('components.documents.banks_accounts',[
                'css_style' => 'font-size: 10px;',
                'css_classes' => 'tbl-with-border',
                'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                    'townhalls_id' => $townhall->id,
                    'public' => 1,
                ]),
            ])->render();

            $pdf = new PdfFile();
            $pdf->zip = true;
            $pdf->file_name = 'PagoInscripcion';
            $pdf->documents = $payments->all();
            $pdf->data = [
                'townhall' => $townhall,
                'sac_url'=> "https://".$townhall->town_halls_urls->where('type', 'sac')->first()->url,
                'bank_accounts_html' => $html_accounts,
            ];
            $data = $pdf->generateFromTemplate('pdfs.sport_event_registration_payment', false);

            return response()->streamDownload(
                fn () => print($data),
                'Pagos_Inscripciones.zip',
                ['Content-Type' => 'application/zip']
            );
        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_payments_selected'));
        }
        $this->selected = [];
        $this->modal('export-registrations')->close();
    }
    public function sendRegistrationsPayments()
    {
        if ($this->selected) {
            $payments = SportsEventsRegistrationsPayment::emtGet(
                records_in_page: -1,
                filters:['payments_ids' => $this->selected],
                with: ['sports_events_registration.sports_event', 'treasury_billing_code']
            );

            $townhall = TownHall::find(session('townhall_id'));
            $html_accounts = view('components.documents.banks_accounts',[
                'css_style' => 'font-size: 10px;',
                'css_classes' => 'tbl-with-border',
                'accounts' => TreasuryBanksAccount::emtGet(0,0,['b.name' => 'asc'],[
                    'townhalls_id' => $townhall->id,
                    'public' => 1,
                ]),
            ])->render();
            foreach ($payments as $payment) {
                $pdf = new PdfFile();
                $pdf->documents = $payment;
                $pdf->data = [
                    'townhall' => $townhall,
                    'sac_url'=> "https://".$townhall->town_halls_urls->where('type', 'sac')->first()->url,
                    'bank_accounts_html' => $html_accounts,
                ];
                $data = $pdf->generateFromTemplate('pdfs.sport_event_registration_payment', false);

                Notification::route('mail', $payment->sports_events_registration->email)
                    ->notify(new SendSportsEventsRegistrationsPayment(
                        payment: $payment,
                        files: [$data]
                    ));
            }
        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_payments_selected'));
        }
        $this->selected = [];
        $this->modal('send-registrations-payments')->close();
    }
    public function doDelete(): void
    {
        if ($this->selected) {
            $payments = SportsEventsRegistrationsPayment::emtGet(
                records_in_page: -1,
                filters: [
                    'payments_ids' => $this->selected,
                    'states_id' => config('constants.states.pending')
                ]
            );
            SportsEventsRegistrationsPayment::whereIn('id', $payments->pluck('id')->toArray())->delete();

        } else {
            Flux::toast(variant: 'danger', text: __('sports.no_payments_selected'));
        }
        $this->showDeleteModal = false;
        $this->searchRecords(true);
        $this->selected = [];
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('sports.payments', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name').' | '.trans_choice('generic.groups', 1)"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => trans_choice('sports.sports', 2), 'url' => null],
            ['label' => trans_choice('sports.payments', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button size="sm" variant="danger" icon="trash" wire:click="$set('showDeleteModal', true)">
                <span class="hidden md:inline">{{ __('generic.button_delete') }}</span>
            </flux:button>
            <flux:button size="sm" variant="primary"
                icon="paper-airplane"
                @click="$wire.selected.length ? $flux.modal('send-registrations-payments').show() : $flux.toast({ variant: 'danger', text: '{{ __('sports.no_payments_selected') }}' })"
                class="cursor-pointer">
                <span class="hidden md:inline">{{ __('generic.button_send') }}</span>
            </flux:button>
            <flux:button size="sm" variant="primary"
                icon="file-pdf"
                @click="$wire.selected.length ? $flux.modal('export-registrations').show() : $flux.toast({ variant: 'danger', text: '{{ __('sports.no_payments_selected') }}' })"
                class="cursor-pointer">
                <span class="hidden md:inline">{{ __('generic.button_print') }}</span>
            </flux:button>
            <flux:button size="sm" variant="primary"
                icon="calendar"
                @click="$wire.selected.length ? $flux.modal('update-expiration-date').show() : $flux.toast({ variant: 'danger', text: '{{ __('sports.no_payments_selected') }}' })"
                class="cursor-pointer">
                <span class="hidden md:inline">{{ __('sports.edit_expiration_date') }}</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
        </x-slot:buttons>

        @if ($event)
            <flux:heading size="lg" class="mb-4 text-center">{{ $event->name }}</flux:heading>
        @endif

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-19rem)] md:h-[calc(100vh-13rem)]" :paginate="$payments">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center"><flux:checkbox.all /></flux:table.column>
                    <flux:table.column sortable :sorted="$sortByField === 'sports_events_registrations_payments.surname'" :direction="$sortDirection" wire:click="sortBy('sports_events_registrations.surname')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('treasury.payment_codes', 1) }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('generic.states', 1) }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('sports.payments', 1) }}</flux:table.column>
                    <flux:table.column align="center">{{ trans_choice('sports.activities', 2) }}</flux:table.column>
                    <flux:table.column sortable :sorted="$sortByField === 'sports_events_registrations_payments.created_at'" :direction="$sortDirection" wire:click="sortBy('sports_events_registrations_payments.created_at')">{{ __('generic.created') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($payments as $payment)
                        <flux:table.row :key="$payment->id">
                            <flux:table.cell align="center">
                                <flux:checkbox wire:model="selected" value="{{ $payment->id }}" />
                            </flux:table.cell>
                            <flux:table.cell class="font-semibold cursor-pointer">
                                <span wire:click="$dispatch('show-payment-edit', {payment_id: {{ $payment->id }} })">
                                    {{ $payment->sports_events_registration->surname }}, {{ $payment->sports_events_registration->name }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">
                                {{ $payment->treasury_billing_code?->code }}
                                @if ($payment->treasury_billing_code?->expiration_date)
                                 <p class="text-sm text-zinc-500 dark:text-zinc-400"> {{ __('sports.inscription_to') }} {{ $payment->treasury_billing_code?->expiration_date->format('d/m/Y') }}</p>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="text-center">
                                <flux:badge :color="$payment->treasury_billing_code?->states_id == config('constants.states.paid') ? 'green' : 'red'">
                                    {{ $payment->treasury_billing_code?->state?->description }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">
                                {{ $payment->treasury_billing_code?->amount }}
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $payment->sports_events_payment?->description }}</p>
                            </flux:table.cell>
                            <flux:table.cell class="text-center">
                                <div class="flex flex-col gap-1">
                                    @foreach ($payment->sports_events_registration->sports_events_registrations_activities_all as $activity)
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
                            <flux:table.cell>{{ $payment->created_at?->format('d/m/Y') }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row><flux:table.cell colspan="8">{{ __('treasury.no_payments') }}</flux:table.cell></flux:table.row>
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
                    <flux:select wire:model="filter.payments_id" variant="listbox" label="{{ trans_choice('sports.payments', 1) }}"
                        clearable placeholder="{{ __('generic.choose') }}">
                        @foreach ($events_payments as $option)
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
            <flux:modal name="update-expiration-date" class="w-[95%]! md:w-auto! ">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('sports.expiration_date') }}</flux:heading>
                    </div>

                    <div class="grid md:grid-cols-3 gap-2">
                        <flux:date-picker label="{{ __('treasury.until_date') }}" placeholder="{{ __('generic.choose') }}"
                            wire:model="expiration_date" locale="es-ES" start-day="1" error="expiration_date" />
                    </div>

                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:button icon="save" size="sm" variant="primary" wire:click="updateExpirationDate()">
                            {{ __('generic.button_accept') }}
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
            <flux:modal name="send-registrations-payments" class="w-[95%]! md:w-auto! ">
                <div class="space-y-6">
                    <div>
                        <flux:heading size="lg">{{ __('sports.send_payment') }}</flux:heading>
                    </div>

                    <div class="flex gap-2">
                        <flux:spacer />
                        <flux:button icon="paper-airplane" size="sm" variant="primary" wire:click="sendRegistrationsPayments()">
                            {{ __('generic.button_send') }}
                        </flux:button>
                    </div>
                </div>
            </flux:modal>
            <livewire:pages::sports.payments.payment-edit />
            <x-delete-modal wire:model="showDeleteModal" />
        </x-slot:modals>
    </x-documents.layout>
</section>
