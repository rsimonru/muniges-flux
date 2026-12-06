<?php

use App\Models\Select;
use App\Models\SportsEvent;
use App\Models\SportsEventsPayment;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public $activeTab = 'general-tab';
    public ?int $events_id = null;
    public bool $isEditing = false;
    public ?SportsEvent $event = null;
    public ?string $from_date = null;
    public ?string $to_date = null;
    public ?string $inscription_from = null;
    public ?string $inscription_to = null;
    public ?string $information = null;
    public bool $showDeleteModal = false;
    public ?string $name = null;
    public ?float $price = null;
    public ?int $inscr_templates_id = null;
    public ?int $bonus_templates_id = null;
    public ?int $third_templates_id = null;
    public ?int $payme_templates_id = null;
    public ?int $dorsal_templates_id = null;
    public ?int $procedures_id = null;
    public ?int $request_iban = null;
    public ?int $allow_pay = null;
    public ?int $pay_reg_by_activity = null;

    protected function rules(): array
    {
        $dateFormat = config('locale.languages.'.app()->getLocale().'.5');

        return [
            'name' => ['required', 'min:4'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'after_or_equal:from_date', 'date'],
            'inscription_from' => ['required', 'date'],
            'inscription_to' => ['required', 'after_or_equal:inscription_from', 'date'],
            'information' => ['nullable'],
            'price' => ['required', 'numeric'],
            'inscr_templates_id' => ['required'],
            'bonus_templates_id' => ['nullable'],
            'third_templates_id' => ['nullable'],
            'payme_templates_id' => ['nullable'],
            'dorsal_templates_id' => ['nullable'],
            'procedures_id' => ['nullable'],
            'allow_pay' => ['nullable'],
            'request_iban' => ['nullable'],
            'pay_reg_by_activity' => ['nullable'],
        ];
    }

    public function mount(?int $id = null): void
    {
        $this->events_id = $id ?? null;

        if ($this->events_id) {
            $this->isEditing = true;
            $this->event = SportsEvent::emtGet($this->events_id);
            $this->name = $this->event?->name;
            $this->from_date = $this->event?->from_date->format('Y-m-d');
            $this->to_date = $this->event?->to_date->format('Y-m-d');
            $this->inscription_from = $this->event?->inscription_from->format('Y-m-d');
            $this->inscription_to = $this->event?->inscription_to->format('Y-m-d');
            $this->information = $this->event?->information;
            $this->price = $this->event?->price;
            $this->inscr_templates_id = $this->event?->inscr_templates_id;
            $this->bonus_templates_id = $this->event?->bonus_templates_id;
            $this->third_templates_id = $this->event?->third_templates_id;
            $this->payme_templates_id = $this->event?->payme_templates_id;
            $this->dorsal_templates_id = $this->event?->dorsal_templates_id;
            $this->procedures_id = $this->event?->procedures_id;
            $this->allow_pay = $this->event?->allow_pay;
            $this->request_iban = $this->event?->request_iban;
            $this->pay_reg_by_activity = $this->event?->pay_reg_by_activity;
        }
    }

    public function with(): array
    {
        return [
            'pageTitle' => $this->events_id ? $this->event?->name : __('generic.new'),
            'breadcrumbs' => [
                ['label' => trans_choice('sports.sports', 2), 'url' => null],
                ['label' => trans_choice('sports.events', 2), 'url' => route('sports.events.index')],
                ['label' => $this->events_id ? $this->event?->name : __('generic.new'), 'url' => null],
            ],
            'procedures' => Select::emtGet('treasury_procedures', 1),
            'inscriptionTemplates' => $this->templates(config('constants.templates_objects.inscription')),
            'bonusTemplates' => $this->templates(config('constants.templates_objects.bonus_request')),
            'thirdTemplates' => $this->templates(config('constants.templates_objects.thirdparty_info')),
            'paymentTemplates' => $this->templates(config('constants.templates_objects.payment')),
            'dorsalTemplates' => $this->templates(config('constants.templates_objects.bib')),
        ];
    }

    public function saveEvent(): void
    {
        $this->validate();

        $this->isEditing = $this->events_id ? true : false;

        if ($this->isEditing) {
            $this->event = $this->event ?: SportsEvent::find($this->events_id);
        } else {
            $this->event = new SportsEvent();
            $this->event->townhalls_id = session('townhall_id');
        }

        $this->event->name = $this->name;
        $this->event->from_date = $this->from_date;
        $this->event->to_date = $this->to_date;
        $this->event->inscription_from = $this->inscription_from;
        $this->event->inscription_to = $this->inscription_to;
        $this->event->procedures_id = $this->procedures_id ?: null;
        $this->event->information = $this->information;
        $this->event->request_iban = $this->request_iban ?: 0;
        $this->event->allow_pay = $this->allow_pay ?: 0;
        $this->event->pay_reg_by_activity = $this->pay_reg_by_activity ?: 0;
        $this->event->price = $this->price ?: 0;
        $this->event->inscr_templates_id = $this->inscr_templates_id ?: null;
        $this->event->bonus_templates_id = $this->bonus_templates_id ?: null;
        $this->event->third_templates_id = $this->third_templates_id ?: null;
        $this->event->payme_templates_id = $this->payme_templates_id ?: null;
        $this->event->dorsal_templates_id = $this->dorsal_templates_id ?: null;

        if (! $this->events_id) {
            $this->event->sequential = 0;
        }

        $this->event->save();

        if (! $this->events_id && $this->event->price > 0) {
            $payment = new SportsEventsPayment();
            $payment->description = trans_choice('sports.registrations',1);
            $payment->events_id = $this->event->id;
            $payment->types_id = config('constants.sports_events_payments_types.inscription');
            $payment->from_date = $this->event->from_date;
            $payment->to_date = $this->event->from_date;
            $payment->amount = $this->event->price;
            $payment->save();
        }

        if ($this->isEditing) {
            Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
            $this->dispatch('$refresh');
        } else {
            Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
            $this->redirect(route('sports.events.edit', $this->event->id), navigate: true);
        }
    }

    public function deleteEvent(): void
    {
        $this->event?->delete();
        $this->redirect(route('sports.events.index'), navigate: true);
    }

    private function templates(int $object): array
    {
        return Select::emtGet(
            'templates',
            config('constants.templates_sections.sports'),
            $object,
            config('constants.templates_types.document'),
        );
    }
}; ?>

<section class="w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
            <flux:button size="sm" variant="filled" :href="route('sports.events.index')" wire:navigate>
                {{ __('generic.button_cancel') }}
            </flux:button>
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveEvent">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>

        <flux:tab.group class="space-y-6">
            <flux:tabs wire:model="activeTab" scrollable>
                <flux:tab name="general-tab" icon="calendar">{{ __('sports.general') }}</flux:tab>
                @if ($events_id)
                    <flux:tab name="activities-tab" icon="trophy">{{ trans_choice('sports.activities', 2) }}</flux:tab>
                    <flux:tab name="payments-tab" icon="banknotes">{{ trans_choice('sports.payments', 2) }}</flux:tab>
                @endif
            </flux:tabs>

            <flux:tab.panel name="general-tab" class="pt-1! max-h-[calc(100vh-16rem)] overflow-y-auto">
                <form class="grid gap-4 md:grid-cols-12" wire:submit="saveEvent">
                    <div class="md:col-span-4">
                        <flux:input wire:model="name" label="{{ __('generic.name') }}" />
                        <flux:error name="name" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:date-picker label="{{ __('general.from_date') }}"
                            wire:model="from_date" locale="es-ES" start-day="1" error="from_date" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:date-picker label="{{ __('general.to_date') }}"
                            wire:model="to_date" locale="es-ES" start-day="1" error="to_date" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:date-picker label="{{ __('sports.inscription_from') }}"
                            wire:model="inscription_from" locale="es-ES" start-day="1" error="inscription_from" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:date-picker label="{{ __('sports.inscription_to') }}"
                            wire:model="inscription_to" locale="es-ES" start-day="1" error="inscription_to" />
                    </div>

                    <div class="md:col-span-2">
                        <flux:input label="{{ trans_choice('sports.registrations', 1) }}" mask:dynamic="$money($input, ',')"
                            wire:model="price" error="price"
                            class:input="text-right" />
                    </div>
                    <div class="flex items-end md:col-span-2">
                        <flux:field>
                            <flux:label>{{ __('sports.request_iban') }}</flux:label>
                            <flux:switch wire:model="request_iban" />
                            <flux:error name="request_iban" />
                        </flux:field>
                    </div>
                    <div class="flex items-end md:col-span-2">
                        <flux:field>
                            <flux:label>{{ __('sports.allow_pay') }}</flux:label>
                            <flux:switch wire:model="allow_pay" />
                            <flux:error name="allow_pay" />
                        </flux:field>
                    </div>
                    <div class="flex items-end md:col-span-2">
                        <flux:field>
                            <flux:label>{{ __('sports.pay_reg_by_activity') }}</flux:label>
                            <flux:switch wire:model="pay_reg_by_activity" />
                            <flux:error name="pay_reg_by_activity" />
                        </flux:field>
                    </div>
                    <div class="md:col-span-4">
                        <flux:select wire:model="procedures_id" variant="combobox" label="{{ __('sports.procedure') }}" placeholder="{{ __('generic.choose') }}">
                            @foreach ($procedures as $procedure)
                                <flux:select.option :value="$procedure['value']">{{ $procedure['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>

                    @foreach ([
                        'inscr_templates_id' => ['label' => __('sports.inscr_templates'), 'options' => $inscriptionTemplates],
                        'bonus_templates_id' => ['label' => __('sports.bonus_templates'), 'options' => $bonusTemplates],
                        'third_templates_id' => ['label' => __('sports.third_templates'), 'options' => $thirdTemplates],
                        'payme_templates_id' => ['label' => __('sports.payme_templates'), 'options' => $paymentTemplates],
                        'dorsal_templates_id' => ['label' => __('sports.dorsal_templates'), 'options' => $dorsalTemplates],
                    ] as $field => $template)
                        <div class="md:col-span-{{ $field === 'inscr_templates_id' ? 4 : 2 }}">
                            <flux:select wire:model="{{ $field }}" variant="combobox" label="{{ $template['label'] }}" placeholder="{{ __('generic.choose') }}">
                                @foreach ($template['options'] as $option)
                                    <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="{{ $field }}" />
                        </div>
                    @endforeach

                    <div class="md:col-span-12">
                        <flux:field>
                            <flux:label>{{ __('sports.information') }}</flux:label>
                            <flux:editor wire:model="information" />
                            <flux:error name="information" />
                        </flux:field>
                    </div>
                </form>

                @if ($events_id && ! $event->sports_events_activities()->exists() && ! $event->sports_events_payments()->exists())
                    <flux:button variant="danger" icon="trash" x-on:click="$wire.showDeleteModal = true">
                        {{ __('generic.button_delete') }}
                    </flux:button>
                @endif
            </flux:tab.panel>

            @if ($events_id)
                <flux:tab.panel name="activities-tab" class="pt-1! max-h-[calc(100vh-16rem)] overflow-y-auto">
                    <livewire:pages::sports.events.event-activities :id="$events_id" />
                </flux:tab.panel>
                <flux:tab.panel name="payments-tab" class="pt-1! max-h-[calc(100vh-16rem)] overflow-y-auto">
                    <livewire:pages::sports.events.event-payments :id="$events_id" />
                </flux:tab.panel>
            @endif
        </flux:tab.group>
    </x-document.layout>

    <flux:modal class="md:w-96" wire:model.self="showDeleteModal">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('sports.delete_event') }}</flux:heading>
                <flux:text class="mt-2">{{ __('sports.delete_event_warning') }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteEvent">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
