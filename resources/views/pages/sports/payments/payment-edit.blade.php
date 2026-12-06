<?php

use App\Models\Select;
use App\Models\SportsEventsRegistrationsPayment;
use App\Models\TreasuryBillingCode;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public ?int $payment_id = null;
    public ?int $state_id = null;
    public ?string $payment_date = null;
    public ?float $amount = null;
    public ?string $expiration_date = null;
    public ?string $payment_data = null;
    public ?string $observations = null;
    public ?string $thirdparty = null;
    public ?string $code = null;
    public ?string $vat = null;
    public bool $is_readonly = false;

    protected function rules(): array
    {
        return [
            'amount' => ['required', 'numeric'],
            'state_id' => ['required', 'integer'],
            'payment_date' => ['nullable', 'date'],
            'expiration_date' => ['nullable', 'date'],
            'payment_data' => ['nullable'],
            'observations' => ['nullable'],
            'thirdparty' => ['nullable'],
            'code' => ['nullable'],
            'vat' => ['nullable'],
        ];
    }

    public function with(): array
    {
        return [
            'states' => Select::emtGet('states', SportsEventsRegistrationsPayment::class),
        ];
    }

    #[On('show-payment-edit', 'showPaymentEditModal')]
    public function showPaymentEditModal(int $payment_id)
    {
        $registration_payment = SportsEventsRegistrationsPayment::emtGet(
            model_id: $payment_id,
            with: ['treasury_billing_code']
        );
        if (!$registration_payment) {
            return;
        }
        $this->payment_id = $registration_payment->id;
        $this->amount = $registration_payment->treasury_billing_code->amount;
        $this->state_id = $registration_payment->treasury_billing_code->states_id;
        $this->payment_date = $registration_payment->treasury_billing_code->payment_date ? $registration_payment->treasury_billing_code->payment_date->format('Y-m-d') : null;
        $this->expiration_date = $registration_payment->treasury_billing_code->expiration_date ? $registration_payment->treasury_billing_code->expiration_date->format('Y-m-d') : null;
        $this->payment_data = $registration_payment->treasury_billing_code->payment_data;
        $this->observations = $registration_payment->treasury_billing_code->observations;
        $this->thirdparty = $registration_payment->treasury_billing_code->thirdparty;
        $this->code = $registration_payment->treasury_billing_code->code;
        $this->vat = $registration_payment->treasury_billing_code->vat;

        $this->is_readonly = $registration_payment->treasury_billing_code->states_id == config('constants.states.paid');

        $this->modal('payment-edit')->show();
    }

    public function updatePayment()
    {
        $this->validate();

        $registration_payment = SportsEventsRegistrationsPayment::emtGet(
            model_id:$this->payment_id,
            with: ['treasury_billing_code']
        );

        $registration_payment->treasury_billing_code->amount = $this->amount;
        $registration_payment->treasury_billing_code->states_id = $this->state_id;
        $registration_payment->treasury_billing_code->payment_date = $this->payment_date;
        $registration_payment->treasury_billing_code->expiration_date = $this->expiration_date;
        $registration_payment->treasury_billing_code->payment_data = $this->payment_data;
        $registration_payment->treasury_billing_code->observations = $this->observations;
        $registration_payment->treasury_billing_code->save();

        $this->dispatch('payment-updated');
        $this->modal('payment-edit')->close();
    }

}; ?>

<flux:modal name="payment-edit" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('sports.edit_payment') }}</flux:heading>
        </div>
        <div class="grid md:grid-cols-4 gap-2">
            <flux:field class="md:col-span-2">
                <flux:input wire:model="thirdparty" label="{{ __('generic.thirdparty') }}" readonly />
            </flux:field>
            <flux:field class="md:col-span-1">
                <flux:input wire:model="code" label="{{ trans_choice('treasury.payment_codes', 1) }}" readonly />
            </flux:field>
            <flux:field class="md:col-span-1">
                <flux:input wire:model="vat" label="{{ __('treasury.vat') }}" readonly />
            </flux:field>
        </div>
        <div class="grid md:grid-cols-3 gap-2">
            <flux:field class="md:col-span-1">
                <flux:label>{{ __('generic.amount') }}</flux:label>
                <flux:input.group>
                    <flux:input wire:model="amount" mask:dynamic="$money($input, ',')" class:input="text-right" error="amount" :readonly="$this->is_readonly" />
                    <flux:input.group.suffix>€</flux:input.group.suffix>
                </flux:input.group>
            </flux:field>
            <flux:select wire:model="state_id" variant="listbox" label="{{ trans_choice('generic.states', 1) }}"
                :disabled="$this->is_readonly"
                placeholder="{{ __('generic.choose') }}">
                @foreach ($states as $option)
                    <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:date-picker label="{{ __('treasury.payment_date') }}" :disabled="$this->is_readonly"
                wire:model="payment_date" locale="es-ES" clearable start-day="1" error="payment_date" placeholder="{{ __('generic.choose') }}" />
        </div>
        <div class="grid md:grid-cols-3 gap-2">
            <flux:date-picker label="{{ __('treasury.expiration_date') }}" :disabled="$this->is_readonly"
                wire:model="expiration_date" locale="es-ES" clearable start-day="1" error="expiration_date" placeholder="{{ __('generic.choose') }}" />
            <flux:field class="md:col-span-2">
                <flux:input label="{{ __('treasury.payment_data') }}" wire:model="payment_data" error="payment_data" :readonly="$this->is_readonly" />
            </flux:field>
        </div>
        <div class="grid grid-cols-1 gap-2">
            <flux:input wire:model="observations" label="{{ __('generic.observations') }}" />
        </div>

        <div class="flex gap-2">
            <flux:spacer />
            <flux:button icon="save" size="sm" variant="primary" wire:click="updatePayment()">
                {{ __('generic.button_save') }}
            </flux:button>
        </div>
    </div>
</flux:modal>
