<?php

use App\Classes\PdfFile;
use App\Models\Province;
use App\Models\SportsEvent;
use App\Models\SportsEventsActivity;
use App\Models\SportsEventsPayment;
use App\Models\SportsEventsRegistration;
use App\Models\SportsEventsRegistrationsActivity;
use App\Models\SportsEventsRegistrationsPayment;
use App\Models\TownHall;
use App\Models\TreasuryBillingCode;
use App\Notifications\SendDocument;
use App\Notifications\SendSportsEventsRegistration;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component {
    public ?SportsEventsRegistration $registration = null;
    public ?SportsEvent $event = null;
    public ?int $registrations_id = null;
    public ?SportsEventsRegistrationsPayment $payment = null;
    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $name = '';
    public string $surname = '';
    public string $vat = '';
    public string $address = '';
    public string $town = '';
    public string $zip = '';
    public string $email = '';
    public string $phone = '';
    public string $tutor_name = '';
    public bool $is_tutor_passport = false;
    public string $tutor_vat = '';
    public ?string $birthday = null;
    public ?string $observations = null;
    public ?int $registration_discount = 0;
    public ?int $periodic_discount = 0;
    public ?string $billing_code = null;
    public bool $active = true;
    public ?string $internal_note = null;
    public ?string $iban = null;
    public ?string $size = null;
    public ?string $more_info = null;
    public array $activities_ids = [];

    protected function rules(): array
    {
        return [
            'name' => ['required', 'min:4'],
            'surname' => ['required', 'min:4'],
            'vat' => ['required_without_all:tutor_vat', 'nullable'],
            'address' => ['required', 'min:4'],
            'town' => ['required', 'min:4'],
            'zip' => ['required', 'digits:5'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'min:9'],
            'tutor_name' => ['required', 'min:4'],
            'is_tutor_passport' => ['boolean'],
            'tutor_vat' => ['required_without_all:vat', 'nullable'],
            'birthday' => ['required', 'date', 'before:today'],
            'observations' => ['nullable'],
            'registration_discount' => ['nullable', 'numeric', 'min:0'],
            'periodic_discount' => ['nullable', 'numeric', 'min:0'],
            'billing_code' => ['nullable'],
            'active' => ['required', 'boolean'],
            'internal_note' => ['nullable'],
            'iban' => [$this->event?->request_iban ? 'required' : 'nullable', 'iban'],
            'size' => ['nullable'],
            'more_info' => ['nullable'],
        ];
    }

    public function mount(?int $id = null, ?int $events_id = null): void
    {
        $this->registrations_id = $id;

        if ($id) {
            $this->registration = SportsEventsRegistration::emtGet(
                model_id: $id,
                with: ['sports_event', 'sports_events_registrations_activities', 'sports_events_registrations_payments.sports_events_payment']
            );

            if (! empty($this->registration)) {
                $this->event = $this->registration->sports_event;
                $this->name = $this->registration->name;
                $this->surname = $this->registration->surname;
                $this->vat = $this->registration->vat;
                $this->address = $this->registration->address;
                $this->town = $this->registration->town;
                $this->zip = $this->registration->zip;
                $this->email = $this->registration->email;
                $this->phone = $this->registration->phone;
                $this->tutor_name = $this->registration->tutor_name;
                $this->is_tutor_passport = $this->registration->is_tutor_passport;
                $this->tutor_vat = $this->registration->tutor_vat;
                $this->observations = $this->registration->observations;
                $this->registration_discount = $this->registration->registration_discount;
                $this->periodic_discount = $this->registration->periodic_discount;
                $this->internal_note = $this->registration->internal_note;
                $this->iban = $this->registration->iban;
                $this->size = $this->registration->size;
                $this->more_info = $this->registration->more_info;
                $this->birthday = $this->registration->birthday?->format('Y-m-d');
                $this->active = $this->registration->states_id == config('constants.states.active');
                $this->activities_ids = $this->registration->sports_events_registrations_activities
                    ->pluck('activities_id')->toArray();

                foreach ($this->registration->sports_events_registrations_payments as $payment) {
                    if ($payment->sports_events_payment?->types_id === config('constants.sports_events_payments_types.inscription')) {
                        $this->payment = $payment;
                        $this->billing_code = $payment->billing_code;
                        break;
                    }
                }
            }
        } else {
            $this->event = $events_id ? SportsEvent::emtGet($events_id) : null;
            abort_unless($this->event, 404);
        }
    }

    public function with(): array
    {
        $townhall = TownHall::find(session('townhall_id'));

        return [
            'activities' => SportsEventsActivity::emtGet(
                records_in_page: -1,
                sort: ['sports_events_activities.name->'.app()->getLocale() => 'asc'],
                filters: ['events_id' => $this->event->id],
            ),
            'townhall' => $townhall,
        ];
    }

    public function saveRegistration(): void
    {
        $validator = Validator::make($this->all(), $this->rules());
        if ($validator->fails()) {
            Flux::toast(variant: 'danger', text: __('generic.form_with_errors'));
            $validator->validate();
        }

        if ($this->activities_ids === []) {
            $this->addError('activities_ids', __('generic.no_option_selected'));
            return;
        }

        $birthday = Carbon::parse($this->birthday)->startOfDay();
        $activities = SportsEventsActivity::emtGet(records_in_page: -1, filters: ['events_id' => $this->event->id]);

        foreach (array_values($this->activities_ids) as $activityId) {
            $activity = $activities->firstWhere('id', $activityId);
            if ($activity?->birthday_from && $activity?->birthday_to && ! $birthday->between($activity->birthday_from, $activity->birthday_to)) {
                $this->addError('birthday', __('sports.bithday_outofrange'));
                return;
            }
        }

        $duplicates = SportsEventsRegistration::emtGet(filters: [
            'events_id' => $this->event->id,
            'duplicates' => ['name' => $this->registration->name, 'surname' => $this->registration->surname],
        ]);

        if ($duplicates->isNotEmpty() && ! $this->registrations_id) {
            $this->addError('registration.name', __('sports.duplicate_registration'));
            return;
        }

        $this->registration->events_id = $this->event->id;
        $this->registration->birthday = $birthday;
        $this->registration->province = Province::find(substr($this->registration->zip, 0, 2))?->province ?? '';
        $this->registration->vat ??= '';
        $this->registration->states_id = $this->registrations_id && ! $this->active
            ? config('constants.states.inactive')
            : config('constants.states.active');
        $this->registration->save();

        if (! $this->registrations_id) {
            $this->registration->sequential = $this->registration->sports_event->getSequential();
            $this->registration->save();
        }

        $this->syncActivities();

        if (! $this->registrations_id && $this->event->price > 0) {
            $this->createInitialPayment();
        }

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->redirect(route('sports.registrations.edit', $this->registration->id), navigate: true);
    }
    public function doDelete(): void
    {
        if ($this->deleteId) {
            $this->registration?->delete();
            $this->redirect(route('sports.registrations.index'), navigate: true);
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    private function syncActivities(): void
    {
        $selected = array_values($this->activities_ids);
        $existing = $this->registration->sports_events_registrations_activities_all()->get()->keyBy('activities_id');

        foreach ($existing as $activityId => $registrationActivity) {
            if (! in_array($activityId, $selected)) {
                $registrationActivity->states_id = config('constants.states.inactive');
                $registrationActivity->withdrawl_date = today();
                $registrationActivity->save();
            }
        }

        foreach ($selected as $activityId) {
            $registrationActivity = $existing->get($activityId) ?? new SportsEventsRegistrationsActivity();
            $registrationActivity->registrations_id = $this->registration->id;
            $registrationActivity->activities_id = $activityId;
            $registrationActivity->states_id = config('constants.states.active');
            $registrationActivity->group_name ??= '';
            $registrationActivity->sequential ??= 0;
            $registrationActivity->registration_date ??= today();
            $registrationActivity->registration_discount = $this->registration_discount ?: 0;
            $registrationActivity->periodic_discount = $this->periodic_discount ?: 0;
            $registrationActivity->withdrawl_date = null;
            $registrationActivity->save();
        }
    }

    private function createInitialPayment(): void
    {
        $eventPayment = SportsEventsPayment::emtGet(filters: [
            'events_id' => $this->event->id,
            'types_id' => config('constants.sports_events_payments_types.inscription'),
        ])->first();

        if (! $eventPayment) {
            return;
        }

        $billingCode = new TreasuryBillingCode();
        $billingCode->townhalls_id = session('townhall_id');
        $billingCode->vat = $this->registration->tutor_vat ?: $this->registration->vat;
        $billingCode->thirdparty = $this->registration->tutor_name ?: trim($this->registration->name.' '.$this->registration->surname);
        $billingCode->procedures_id = $this->event->procedures_id;
        $billingCode->record = $this->registration->id;
        $billingCode->observations = $this->event->name.' - '.$eventPayment->description;
        $billingCode->states_id = config('constants.states.pending');
        $billingCode->amount = max(0, $eventPayment->amount - (float) str_replace(',', '.', $this->registration_discount ?: 0));
        $billingCode->save();

        $payment = new SportsEventsRegistrationsPayment();
        $payment->registrations_id = $this->registration->id;
        $payment->payments_id = $eventPayment->id;
        $payment->billing_code = $billingCode->code;
        $payment->bcodes_id = $billingCode->id;
        $payment->save();

        $billingCode->update([
            'models_id' => $payment->id,
            'model' => SportsEventsRegistrationsPayment::class,
            'liquidation' => $payment->id,
        ]);
    }
    public function downloadPDF()
    {
        $pdf = new PdfFile();
        $pdf->documents = $this->registration;
        $pdf->data = [
            'townhall' => $this->registration->sports_event->townhall,
        ];
        $data = $pdf->generateFromTemplate('pdfs.sport_event_registration');

        return response()->streamDownload(
            fn () => print($data),
            'Inscripción-'.$this->registration->id.'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }
    public function sendEmail()
    {
        $pdf = new PdfFile();
        $pdf->documents = $this->registration;
        $pdf->data = [
            'townhall' => $this->registration->sports_event->townhall,
        ];
        $data = $pdf->generateFromTemplate('pdfs.sport_event_registration');

        Notification::route('mail', $this->registration->email)
            ->notify(new SendSportsEventsRegistration(
                registration: $this->registration,
                files: [$data]
            ));

        Flux::toast(variant: 'success', text: __('sports.registration_sent_successfully'));
    }

    #[On('activity-updated', 'activityUpdated')]
    public function activityUpdated()
    {
        $this->redirect(route('sports.registrations.edit', $this->registration->id), navigate: true);
    }
}; ?>

<section class="flex flex-col w-full h-full">
    <x-document.layout
        :title="$registrations_id ? __('generic.edit') : __('generic.new')"
        :breadcrumbs="[
            ['label' => trans_choice('sports.sports', 2), 'url' => null],
            ['label' => trans_choice('sports.registrations', 2), 'url' => session('url_type') == 'intranet' ? route('sports.registrations.index') : null],
            ['label' => $registrations_id ? $registration->id : __('generic.new'), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            @if(session('url_type') == 'intranet')
            <flux:button size="sm" variant="filled" :href="route('sports.registrations.index')" wire:navigate>{{ __('generic.button_cancel') }}</flux:button>
            @endif
            @if ($registrations_id)
                <flux:button size="sm" variant="primary" icon="file-pdf" wire:click="downloadPDF"><span class="hidden md:inline">PDF</span></flux:button>
                <flux:button size="sm" variant="primary" icon="envelope" wire:click="sendEmail"><span class="hidden md:inline">{{ __('generic.button_send') }}</span></flux:button>
            @endif
            @if ($registrations_id && $registration->sports_events_registrations_payments()->doesntExist())
                <flux:button size="sm" variant="danger" icon="trash" wire:click="$set('showDeleteModal', true)"><span class="hidden md:inline">{{ __('generic.button_delete') }}</span></flux:button>
            @endif
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveRegistration"><span class="hidden md:inline">{{ __('generic.button_save') }}</span></flux:button>
        </x-slot:buttons>

        <div class="space-y-6 flex flex-1 flex-col">
            <flux:heading size="lg" class="text-center">{{ $event->name }}</flux:heading>
            <div class="grid gap-4 md:grid-cols-12">
                <flux:field class="md:col-span-3">
                    <flux:input wire:model="name" label="{{ __('generic.name') }}" error="name" />
                </flux:field>

                <flux:field class="md:col-span-3">
                    <flux:input wire:model="surname" label="{{ __('generic.surname') }}" error="surname" />
                </flux:field>

                <flux:field class="md:col-span-2">
                    <flux:date-picker wire:model="birthday" label="{{ __('sports.birthday') }}"
                        locale="es-ES" start-day="1" error="birthday" selectable-header placeholder="{{ __('generic.choose') }}" />
                </flux:field>
                <flux:field class="md:col-span-2">
                    <flux:input wire:model="vat" label="{{ __('sports.vat') }}" error="vat" />
                </flux:field>
                <flux:field class="md:col-span-2">
                    <flux:input wire:model="size" label="{{ __('sports.size') }}" />
                </flux:field>

                <flux:field class="md:col-span-4">
                    <flux:input wire:model="tutor_name" label="{{ __('sports.tutor_name') }}" error="tutor_name" />
                </flux:field>
                <flux:field class="md:col-span-2">
                    <flux:label>{{ __('sports.tutor_vat') }} &nbsp;<flux:checkbox wire:model="is_tutor_passport" label="{{ __('treasury.passport') }}" /></flux:label>
                    <flux:input wire:model="tutor_vat"/>
                    <flux:error for="tutor_vat" />
                </flux:field>
                <flux:field class="md:col-span-2">
                    <flux:input wire:model="phone" label="{{ __('generic.phone') }}" error="phone" />
                </flux:field>
                <flux:field class="md:col-span-3">
                    <flux:input wire:model="email" label="{{ __('generic.email') }}" type="email" error="email" />
                </flux:field>

                <flux:field class="md:col-span-4">
                    <flux:input wire:model="address" label="{{ __('generic.address') }}" error="address" />
                </flux:field>
                <flux:field class="md:col-span-3">
                    <flux:input wire:model="town" label="{{ __('generic.town') }}" error="town" />
                </flux:field>
                <flux:field class="md:col-span-1">
                    <flux:input wire:model="zip" label="{{ __('generic.zip') }}" mask:dynamic="$input.replace(/[^0-9]/g, '')" error="zip" />
                </flux:field>
                @if ($event->request_iban)
                    <flux:field class="md:col-span-4">
                        <flux:input wire:model="iban" label="{{ __('sports.iban') }}" error="iban" />
                    </flux:field>
                @endif

                <flux:field class="md:col-span-6">
                    <flux:textarea wire:model="observations" label="{{ __('generic.observations') }}" />
                </flux:field>
                <flux:field class="md:col-span-6">
                    <flux:textarea wire:model="internal_note" label="{{ __('generic.internal_note') }}" />
                </flux:field>
            </div>

            @if(empty($registrations_id) || session('url_type') == 'intranet')
            <flux:separator />
            <flux:heading size="md">{{ trans_choice('sports.activities', 2) }}</flux:heading>
            <flux:checkbox.group wire:model="activities_ids" class="grid gap-2 md:grid-cols-2">
                @foreach ($activities as $activity)
                    <flux:checkbox value="{{ $activity->id }}" label="{{ $activity->name }} ({{ $activity->registered }}/{{ $activity->quota }})"
                        :disabled="$activity->registered >= $activity->quota && ! array_key_exists($activity->id, $activities_ids)" />
                @endforeach
            </flux:checkbox.group>
            <flux:error name="activities_ids" />
            @endif

            @if($registrations_id)
                <flux:separator />
                <flux:heading size="md">{{ trans_choice('sports.activities', 2) }}</flux:heading>
                <ul class="grid gap-4 md:grid-cols-2">
                    @foreach ($registration->sports_events_registrations_activities_all as $activity)
                        <li class="text-sm cursor-pointer" wire:click="$dispatch('show-activity-edit', { activity_id: {{ $activity->id }} })">
                            {{ $activity->sports_events_activity->name }} {{ ' ('.__('sports.registration_date').': '.$activity->registration_date->format(config('locale.languages.'.app()->getLocale().'.5')).
                                (($activity->withdrawl_date) ? (', '.__('sports.withdrawl_date').': '.$activity->withdrawl_date->format(config('locale.languages.'.app()->getLocale().'.5'))):'' ).')' }}
                                {{ ($activity->registration_discount>0 || $activity->periodic_discount>0) ?
                                    ' ('.trans_choice('sports.discounts',2).': ' .trans_choice('sports.registrations',1).' '.
                                        decimal2string($activity->registration_discount).'€; '.__('sports.montly_price').' '.decimal2string($activity->periodic_discount).'€)'
                                    :'' }}
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($registrations_id)
                <div class="grid gap-4 md:grid-cols-12">
                    <flux:field class="md:col-span-2">
                        <flux:label>{{ __('admin.active') }}</flux:label>
                        <flux:switch wire:model="active" />
                    </flux:field>
                    <flux:field class="md:col-span-5">
                        <flux:input wire:model="more_info" label="{{ __('sports.more_info') }}" />
                    </flux:field>
                    <flux:field class="md:col-span-3">
                        <flux:input wire:model="billing_code" label="{{ __('generic.billing_code') }}" readonly />
                    </flux:field>
                </div>
            @endif
            @if(session('url_type') == 'intranet')
                <div class="grid gap-4 md:grid-cols-3">
                    <flux:field class="md:col-span-1">
                        <flux:label>{{ __('sports.registration_discount') }}</flux:label>
                        <flux:input.group>
                            <flux:input wire:model="registration_discount" mask:dynamic="$money($input, ',')" class:input="text-right" />
                            <flux:input.group.suffix>€</flux:input.group.suffix>
                        </flux:input.group>
                    </flux:field>
                    <flux:field class="md:col-span-1">
                        <flux:label>{{ __('sports.periodic_discount') }}</flux:label>
                        <flux:input.group>
                            <flux:input wire:model="periodic_discount" mask:dynamic="$money($input, ',')" class:input="text-right"/>
                            <flux:input.group.suffix>€</flux:input.group.suffix>
                        </flux:input.group>
                    </flux:field>
                    <flux:field class="md:col-span-1">
                        <flux:input wire:model="billing_code" label="{{ __('generic.billing_code') }}" />
                    </flux:field>
                </div>
            @endif

            @if ($event->information)
                <flux:separator />
                <flux:heading size="lg" class="text-center">{{ __('sports.information') }}</flux:heading>
                <article class="text-sm">{!! $event->information !!}</article>
            @endif
            @if ($townhall?->lopd_text)
                <flux:separator />
                <flux:heading size="lg" class="text-center">{{ __('generic.lopd_info') }}</flux:heading>
                <article class="text-sm">{!! $townhall->lopd_text !!}</article>
            @endif
        </div>
    </x-document.layout>

    <x-delete-modal wire:model="showDeleteModal" />
    <livewire:pages::sports.registrations.registration-activity-edit />
</section>
