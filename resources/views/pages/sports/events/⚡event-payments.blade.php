<?php

use App\Models\Select;
use App\Models\SportsEvent;
use App\Models\SportsEventsPayment;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public int $eventId;
    public $payments;
    public ?SportsEventsPayment $payment = null;
    public ?int $paymentId = null;
    public ?string $description = null;
    public ?int $types_id = null;
    public ?float $amount = null;
    public ?string $pay_from_date = null;
    public ?string $pay_to_date = null;
    public bool $showModal = false;
    public bool $showDeleteModal = false;
    public string $sortField = 'sports_events_payments.from_date';
    public string $sortDirection = 'asc';

    protected function rules(): array
    {
        return [
            'description' => ['required', 'min:4'],
            'types_id' => ['required'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'pay_from_date' => ['required', 'date'],
            'pay_to_date' => ['required', 'after_or_equal:pay_from_date', 'date'],
        ];
    }

    public function mount(int $id): void
    {
        $this->eventId = $id;
        $this->loadPayments();
    }

    public function with(): array
    {
        $this->loadPayments();

        return [
            'payments' => $this->payments,
            'paymentTypes' => Select::emtGet('sports_events_payments_types'),
        ];
    }

    public function sortByField(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openPayment(?int $id = null): void
    {
        $this->resetValidation();
        $this->paymentId = $id;
        $this->payment = $id ? SportsEventsPayment::emtGet($id) : new SportsEventsPayment();
        $this->description = $this->payment->description;
        $this->types_id = $this->payment->types_id;
        $this->amount = $this->payment->amount;
        $this->pay_from_date = $this->payment->from_date?->format('Y-m-d');
        $this->pay_to_date = $this->payment->to_date?->format('Y-m-d');
        $this->showModal = true;
    }

    public function savePayment(): void
    {
        $this->validate();
        $this->payment->events_id = $this->eventId;
        $this->payment->description = $this->description;
        $this->payment->types_id = $this->types_id;
        $this->payment->amount = $this->amount;
        $this->payment->from_date = Carbon::parse($this->pay_from_date)->startOfDay();
        $this->payment->to_date = Carbon::parse($this->pay_to_date)->startOfDay();
        $this->payment->save();
        $this->showModal = false;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->loadPayments();
    }

    public function deletePayment(): void
    {
        $this->payment?->delete();
        $this->showDeleteModal = false;
        $this->showModal = false;
        $this->loadPayments();
    }

    private function loadPayments(): void
    {
        $this->payments = SportsEventsPayment::emtGet(
            records_in_page: -1,
            sort: [$this->sortField => $this->sortDirection],
            filters: ['events_id' => $this->eventId],
        );
    }
}; ?>

<div class="space-y-4">
    <div class="flex justify-end">
        @if (app()->getLocale() === config('app.fallback_locale'))
            <flux:button size="sm" icon="plus" variant="primary" wire:click="openPayment">
                {{ __('generic.button_new') }}
            </flux:button>
        @endif
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortField === 'sports_events_payments.description->'.app()->getLocale()" :direction="$sortDirection" wire:click="sortByField('sports_events_payments.description->{{ app()->getLocale() }}')">{{ __('generic.description') }}</flux:table.column>
            <flux:table.column>{{ __('generic.type') }}</flux:table.column>
            <flux:table.column>{{ __('sports.from_to') }}</flux:table.column>
            <flux:table.column align="end">{{ __('generic.amount') }}</flux:table.column>
            <flux:table.column align="center"></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($payments as $payment)
                <flux:table.row :key="$payment->id">
                    <flux:table.cell wire:click="openPayment({{ $payment->id }})" class="cursor-pointer">{{ $payment->description }}</flux:table.cell>
                    <flux:table.cell>{{ $payment->type?->description }}</flux:table.cell>
                    <flux:table.cell>{{ $payment->from_date?->format('d/m/Y') }} - {{ $payment->to_date?->format('d/m/Y') }}</flux:table.cell>
                    <flux:table.cell align="end">{{ number_format($payment->amount, 2, ',', '.') }} €</flux:table.cell>
                    <flux:table.cell align="center">
                        @if (! $payment->sports_events_registrations_payments()->exists())
                            <flux:button variant="danger" size="sm" icon="trash" wire:click="$set('showDeleteModal', true)"></flux:button>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row><flux:table.cell colspan="4">{{ __('sports.no_payments') }}</flux:table.cell></flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal wire:model.self="showModal" class="md:w-2xl">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('sports.edit_payment') }}</flux:heading>
            <div class="grid gap-4 md:grid-cols-3">
                <div class="md:col-span-2"><flux:input wire:model="description" label="{{ __('generic.description') }}" /><flux:error name="description" /></div>
                <flux:select wire:model="types_id" variant="combobox" label="{{ __('generic.type') }}" placeholder="{{ __('generic.choose') }}">
                    @foreach ($paymentTypes as $type)
                        <flux:select.option :value="$type['value']">{{ $type['option'] }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:date-picker wire:model="pay_from_date" label="{{ __('general.from_date') }}" locale="es-ES" start-day="1" error="pay_from_date" />
                <flux:date-picker wire:model="pay_to_date" label="{{ __('general.to_date') }}" locale="es-ES" start-day="1" error="pay_to_date" />
                <div><flux:input wire:model="amount" label="{{ __('generic.amount') }}" mask:dynamic="$money($input, ',')" class:input="text-right" /><flux:error name="amount" /></div>
            </div>
            <div class="flex gap-2">

                <flux:spacer /><flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close><flux:button variant="primary" icon="save" wire:click="savePayment">{{ __('generic.button_save') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showDeleteModal" class="md:w-96">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deletePayment">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
