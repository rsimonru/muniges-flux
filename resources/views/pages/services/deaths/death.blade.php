<?php

use App\Classes\VatNumber;
use App\Models\CementeryDeath;
use App\Models\Select;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public ?int $death_id = null;
    public bool $isEditing = false;
    public ?CementeryDeath $death = null;
    public string $activeTab = 'cementery';
    public bool $showDeleteModal = false;

    // Deceased data
    public ?string $register_number = null;
    public ?string $deceased_name = null;
    public ?string $deceased_vat = null;
    public ?string $deceased_sex = null;
    public ?int $deceased_age = null;
    public ?string $deceased_address = null;
    public ?string $deceased_town = null;
    public ?string $deceased_province = null;
    public ?string $deceased_zip = null;

    // Death info
    public ?string $death_date = null;
    public ?string $death_address = null;
    public ?string $death_town = null;
    public ?string $death_province = null;
    public ?string $death_zip = null;
    public ?string $doctor_name = null;
    public ?string $doctor_number = null;
    public ?string $death_observations = null;

    // Relative data
    public ?string $relative_name = null;
    public ?string $relative_vat = null;
    public ?string $relative_address = null;
    public ?string $relative_town = null;
    public ?string $relative_province = null;
    public ?string $relative_zip = null;

    // Cementery data
    public ?string $service_date = null;
    public ?int $types_id = null;
    public ?string $funeral_home = null;
    public ?string $cementery_sector = null;
    public ?string $cementery_row = null;
    public ?string $cementery_number = null;
    public ?string $cementery_section = null;
    public ?string $cementery_section_num = null;
    public ?string $cementery_class = null;
    public ?string $cementery_out_destination = null;
    public ?string $cementery_observations = null;

    // Mortuary data
    public ?string $delivery_funeral_home = null;
    public ?string $mortuary_entry_date = null;
    public ?string $mortuary_exit_date = null;
    public ?string $mortuary_treatment = null;
    public ?string $mortuary_treatment_operator = null;
    public ?string $mortuary_treatment_responsable = null;
    public ?string $receives_funeral_home = null;
    public ?string $mortuary_receives_destination = null;
    public ?string $mortuary_observations = null;

    protected function rules(): array
    {
        return [
            'register_number' => ['nullable', 'string', 'max:45'],
            'deceased_name' => ['required', 'string', 'min:4', 'max:75'],
            'deceased_vat' => ['nullable', 'string', 'spanish_personal_id'],
            'deceased_sex' => ['nullable', 'string', 'max:15'],
            'deceased_age' => ['nullable', 'integer'],
            'deceased_address' => ['nullable', 'string', 'max:75'],
            'deceased_town' => ['nullable', 'string', 'max:75'],
            'deceased_province' => ['nullable', 'string', 'max:45'],
            'deceased_zip' => ['nullable', 'string', 'max:5'],
            'death_date' => ['nullable', 'string'],
            'death_address' => ['nullable', 'string', 'max:75'],
            'death_town' => ['nullable', 'string', 'max:75'],
            'death_province' => ['nullable', 'string', 'max:45'],
            'death_zip' => ['nullable', 'string', 'max:5'],
            'doctor_name' => ['nullable', 'string', 'max:75'],
            'doctor_number' => ['nullable', 'string', 'max:45'],
            'death_observations' => ['nullable', 'string'],
            'relative_name' => ['nullable', 'string', 'max:75'],
            'relative_vat' => ['nullable', 'string', 'spanish_personal_id'],
            'relative_address' => ['nullable', 'string', 'max:75'],
            'relative_town' => ['nullable', 'string', 'max:75'],
            'relative_province' => ['nullable', 'string', 'max:45'],
            'relative_zip' => ['nullable', 'string', 'max:5'],
            'service_date' => ['nullable', 'string'],
            'types_id' => ['nullable', 'integer'],
            'funeral_home' => ['nullable', 'string', 'max:75'],
            'cementery_sector' => ['nullable', 'string', 'max:15'],
            'cementery_row' => ['nullable', 'string', 'max:15'],
            'cementery_number' => ['nullable', 'string', 'max:15'],
            'cementery_section' => ['nullable', 'string', 'max:15'],
            'cementery_section_num' => ['nullable', 'string', 'max:15'],
            'cementery_class' => ['nullable', 'string', 'max:25'],
            'cementery_out_destination' => ['nullable', 'string', 'max:75'],
            'cementery_observations' => ['nullable', 'string'],
            'delivery_funeral_home' => ['nullable', 'string', 'max:75'],
            'mortuary_entry_date' => ['nullable', 'string'],
            'mortuary_exit_date' => ['nullable', 'string'],
            'mortuary_treatment' => ['nullable', 'string', 'max:45'],
            'mortuary_treatment_operator' => ['nullable', 'string', 'max:75'],
            'mortuary_treatment_responsable' => ['nullable', 'string', 'max:75'],
            'receives_funeral_home' => ['nullable', 'string', 'max:75'],
            'mortuary_receives_destination' => ['nullable', 'string', 'max:75'],
            'mortuary_observations' => ['nullable', 'string'],
        ];
    }

    public function mount(?int $id = null): void
    {
        $this->death_id = $id;

        if ($this->death_id) {
            $this->isEditing = true;
            $this->death = CementeryDeath::emtGet(model_id: $this->death_id);
            $this->fillFormFromModel();
        } else {
            $this->death = new CementeryDeath();
            $this->deceased_zip = '45516';
            $this->death_zip = '45516';
            $this->relative_zip = '45516';
        }
    }

    private function fillFormFromModel(): void
    {
        $d = $this->death;
        $this->register_number = $d->register_number;
        $this->deceased_name = $d->deceased_name;
        $this->deceased_vat = $d->deceased_vat;
        $this->deceased_sex = $d->deceased_sex;
        $this->deceased_age = $d->deceased_age;
        $this->deceased_address = $d->deceased_address;
        $this->deceased_town = $d->deceased_town;
        $this->deceased_province = $d->deceased_province;
        $this->deceased_zip = $d->deceased_zip;
        $this->death_date = $d->death_date?->format('Y-m-d\TH:i');
        $this->death_address = $d->death_address;
        $this->death_town = $d->death_town;
        $this->death_province = $d->death_province;
        $this->death_zip = $d->death_zip;
        $this->doctor_name = $d->doctor_name;
        $this->doctor_number = $d->doctor_number;
        $this->death_observations = $d->death_observations;
        $this->relative_name = $d->relative_name;
        $this->relative_vat = $d->relative_vat;
        $this->relative_address = $d->relative_address;
        $this->relative_town = $d->relative_town;
        $this->relative_province = $d->relative_province;
        $this->relative_zip = $d->relative_zip;
        $this->service_date = $d->service_date?->format('Y-m-d\TH:i');
        $this->types_id = $d->types_id;
        $this->funeral_home = $d->funeral_home;
        $this->cementery_sector = $d->cementery_sector;
        $this->cementery_row = $d->cementery_row;
        $this->cementery_number = $d->cementery_number;
        $this->cementery_section = $d->cementery_section;
        $this->cementery_section_num = $d->cementery_section_num;
        $this->cementery_class = $d->cementery_class;
        $this->cementery_out_destination = $d->cementery_out_destination;
        $this->cementery_observations = $d->cementery_observations;
        $this->delivery_funeral_home = $d->delivery_funeral_home;
        $this->mortuary_entry_date = $d->mortuary_entry_date?->format('Y-m-d\TH:i');
        $this->mortuary_exit_date = $d->mortuary_exit_date?->format('Y-m-d\TH:i');
        $this->mortuary_treatment = $d->mortuary_treatment;
        $this->mortuary_treatment_operator = $d->mortuary_treatment_operator;
        $this->mortuary_treatment_responsable = $d->mortuary_treatment_responsable;
        $this->receives_funeral_home = $d->receives_funeral_home;
        $this->mortuary_receives_destination = $d->mortuary_receives_destination;
        $this->mortuary_observations = $d->mortuary_observations;
    }

    public function with(): array
    {
        return [
            'pageTitle' => $this->death_id ? ($this->death?->deceased_name ?? __('generic.new')) : __('generic.new'),
            'breadcrumbs' => [
                ['label' => trans_choice('services.services', 2), 'url' => null],
                ['label' => trans_choice('services.deaths', 2), 'url' => route('cementery.deaths.index')],
                ['label' => $this->death_id ? ($this->death?->deceased_name ?? $this->death_id) : __('generic.new'), 'url' => null],
            ],
            'types' => Select::emtGet('cementery_services_types'),
        ];
    }
    public function generateVatChar(string $field)
    {
        $original_vat = data_get($this, $field);
        data_set($this, $field, VatNumber::calculateNIF($original_vat));
    }

    public function saveDeath(): void
    {
        $this->validate();

        if ($this->isEditing) {
            $this->death = $this->death ?: CementeryDeath::find($this->death_id);
        } else {
            $this->death = new CementeryDeath();
            $this->death->townhalls_id = session('townhall_id');
        }

        $this->death->register_number = $this->register_number;
        $this->death->deceased_name = $this->deceased_name;
        $this->death->deceased_vat = $this->deceased_vat;
        $this->death->deceased_sex = $this->deceased_sex;
        $this->death->deceased_age = $this->deceased_age;
        $this->death->deceased_address = $this->deceased_address;
        $this->death->deceased_town = $this->deceased_town;
        $this->death->deceased_province = $this->deceased_province;
        $this->death->deceased_zip = $this->deceased_zip;
        $this->death->death_date = $this->death_date ? Carbon::parse($this->death_date) : null;
        $this->death->death_address = $this->death_address;
        $this->death->death_town = $this->death_town;
        $this->death->death_province = $this->death_province;
        $this->death->death_zip = $this->death_zip;
        $this->death->doctor_name = $this->doctor_name;
        $this->death->doctor_number = $this->doctor_number;
        $this->death->death_observations = $this->death_observations;
        $this->death->relative_name = $this->relative_name;
        $this->death->relative_vat = $this->relative_vat;
        $this->death->relative_address = $this->relative_address;
        $this->death->relative_town = $this->relative_town;
        $this->death->relative_province = $this->relative_province;
        $this->death->relative_zip = $this->relative_zip;
        $this->death->service_date = $this->service_date ? Carbon::parse($this->service_date) : null;
        $this->death->types_id = $this->types_id;
        $this->death->funeral_home = $this->funeral_home;
        $this->death->cementery_sector = $this->cementery_sector;
        $this->death->cementery_row = $this->cementery_row;
        $this->death->cementery_number = $this->cementery_number;
        $this->death->cementery_section = $this->cementery_section;
        $this->death->cementery_section_num = $this->cementery_section_num;
        $this->death->cementery_class = $this->cementery_class;
        $this->death->cementery_out_destination = $this->cementery_out_destination;
        $this->death->cementery_observations = $this->cementery_observations;
        $this->death->delivery_funeral_home = $this->delivery_funeral_home;
        $this->death->mortuary_entry_date = $this->mortuary_entry_date ? Carbon::parse($this->mortuary_entry_date) : null;
        $this->death->mortuary_exit_date = $this->mortuary_exit_date ? Carbon::parse($this->mortuary_exit_date) : null;
        $this->death->mortuary_treatment = $this->mortuary_treatment;
        $this->death->mortuary_treatment_operator = $this->mortuary_treatment_operator;
        $this->death->mortuary_treatment_responsable = $this->mortuary_treatment_responsable;
        $this->death->receives_funeral_home = $this->receives_funeral_home;
        $this->death->mortuary_receives_destination = $this->mortuary_receives_destination;
        $this->death->mortuary_observations = $this->mortuary_observations;
        $this->death->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));

        if (! $this->isEditing) {
            $this->redirect(route('cementery.deaths.edit', $this->death->id), navigate: true);
        } else {
            $this->dispatch('$refresh');
        }
    }

    public function deleteDeath(): void
    {
        $this->death?->delete();
        Flux::toast(variant: 'danger', text: __('services.death_deleted'));
        $this->redirect(route('cementery.deaths.index'), navigate: true);
    }
}; ?>

<section class="flex flex-col w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
            <flux:button size="sm" variant="filled" :href="route('cementery.deaths.index')" wire:navigate>
                {{ __('generic.button_cancel') }}
            </flux:button>
            @if ($death_id)
                <flux:button size="sm" variant="danger" icon="trash" x-on:click="$wire.showDeleteModal = true" tooltip="{{ __('generic.button_delete') }}" />
            @endif
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveDeath">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>

        <div class="flex flex-col lg:flex-row gap-4 w-full">
            {{-- Left column: Deceased, Death info, Relative --}}
            <div class="flex flex-col gap-4 w-full lg:w-7/12">
                {{-- Deceased section --}}
                <flux:card>
                    <flux:heading size="lg" class="mb-4 pb-2 border-b">{{ __('services.deceased') }}</flux:heading>
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-2">
                            <flux:input wire:model="register_number" :label="__('services.register_number')" />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <flux:input wire:model="deceased_name" :label="__('generic.name')" />
                            <flux:error name="deceased_name" />
                        </div>
                        <flux:field class="col-span-12 md:col-span-4">
                            <flux:label>{{ __('general.vat') }}</flux:label>
                            <flux:input.group>
                                <flux:input wire:model="deceased_vat" />
                                <flux:button class="cursor-pointer" wire:click="generateVatChar('deceased_vat')">A</flux:button>
                            </flux:input.group>
                            <flux:error name="deceased_vat" />
                        </flux:field>
                        <div class="col-span-12 md:col-span-6">
                            <flux:input wire:model="deceased_address" :label="__('generic.address')" />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <flux:input wire:model="deceased_town" :label="__('generic.town')" />
                        </div>
                        <div class="col-span-12 md:col-span-8">
                            <flux:input wire:model="deceased_province" :label="__('generic.province')" />
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <flux:input wire:model="deceased_zip" :label="__('generic.zip')" class="text-right" />
                        </div>
                    </div>
                </flux:card>

                {{-- Death info section --}}
                <flux:card>
                    <flux:heading size="lg" class="mb-4 pb-2 border-b">{{ __('services.death_info') }}</flux:heading>
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-4">
                            <flux:input type="datetime-local" wire:model="death_date" :label="__('services.death_date')" />
                        </div>
                        <div class="col-span-12 md:col-span-8">
                            <flux:input wire:model="death_address" :label="__('generic.address')" />
                        </div>
                        <div class="col-span-12 md:col-span-5">
                            <flux:input wire:model="death_town" :label="__('generic.town')" />
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <flux:input wire:model="death_province" :label="__('generic.province')" />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <flux:input wire:model="death_zip" :label="__('generic.zip')" class="text-right" />
                        </div>
                        <div class="col-span-12 md:col-span-8">
                            <flux:input wire:model="doctor_name" :label="__('services.doctor_name')" />
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <flux:input wire:model="doctor_number" :label="__('services.doctor_number')" />
                        </div>
                        <div class="col-span-12">
                            <flux:textarea wire:model="death_observations" :label="__('generic.observations')" rows="3" />
                        </div>
                    </div>
                </flux:card>

                {{-- Relative section --}}
                <flux:card>
                    <flux:heading size="lg" class="mb-4 pb-2 border-b">{{ __('services.relative') }}</flux:heading>
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-5">
                            <flux:input wire:model="relative_name" :label="__('generic.name')" />
                        </div>
                        <flux:field class="col-span-12 md:col-span-4">
                            <flux:label>{{ __('general.vat') }}</flux:label>
                            <flux:input.group>
                                <flux:input wire:model="relative_vat" />
                                <flux:button class="cursor-pointer" wire:click="generateVatChar('relative_vat')">A</flux:button>
                            </flux:input.group>
                            <flux:error name="relative_vat" />
                        </flux:field>
                        <div class="col-span-12 md:col-span-3">
                            <flux:input wire:model="relative_address" :label="__('generic.address')" />
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <flux:input wire:model="relative_town" :label="__('generic.town')" />
                        </div>
                        <div class="col-span-12 md:col-span-5">
                            <flux:input wire:model="relative_province" :label="__('generic.province')" />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <flux:input wire:model="relative_zip" :label="__('generic.zip')" class="text-right" />
                        </div>
                    </div>
                </flux:card>
            </div>

            {{-- Right column: Tabs for Cementery / Mortuary --}}
            <div class="w-full lg:w-5/12">
                <flux:tab.group class="flex flex-col h-full">
                    <flux:tabs wire:model="activeTab">
                        <flux:tab name="cementery" icon="building-library">{{ __('services.cementery') }}</flux:tab>
                        <flux:tab name="mortuary" icon="heart">{{ __('services.mortuary') }}</flux:tab>
                    </flux:tabs>

                    <flux:tab.panel name="cementery" class="pt-4!">
                        <flux:card>
                            <div class="grid grid-cols-12 gap-3">
                                <div class="col-span-12 md:col-span-5">
                                    <flux:input type="datetime-local" wire:model="service_date" :label="__('services.service_date')" />
                                </div>
                                <div class="col-span-12 md:col-span-7">
                                    <flux:select wire:model="types_id" variant="listbox" :label="__('generic.type')" clearable placeholder="{{ __('services.choose_type') }}">
                                        @foreach ($types as $option)
                                            <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                </div>
                                <div class="col-span-12">
                                    <flux:input wire:model="funeral_home" :label="__('services.funeral_home')" />
                                </div>
                                <div class="col-span-4">
                                    <flux:input wire:model="cementery_sector" :label="__('services.sector')" />
                                </div>
                                <div class="col-span-4">
                                    <flux:input wire:model="cementery_row" :label="__('services.row')" />
                                </div>
                                <div class="col-span-4">
                                    <flux:input wire:model="cementery_number" :label="__('services.number')" />
                                </div>
                                <div class="col-span-4">
                                    <flux:input wire:model="cementery_section" :label="__('services.section')" />
                                </div>
                                <div class="col-span-4">
                                    <flux:input wire:model="cementery_section_num" :label="__('services.number')" />
                                </div>
                                <div class="col-span-4">
                                    <flux:input wire:model="cementery_class" :label="__('services.class')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:input wire:model="cementery_out_destination" :label="__('services.mortuary_receives_destination')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:textarea wire:model="cementery_observations" :label="__('generic.observations')" rows="3" />
                                </div>
                            </div>
                        </flux:card>
                    </flux:tab.panel>

                    <flux:tab.panel name="mortuary" class="pt-4!">
                        <flux:card>
                            <div class="grid grid-cols-12 gap-3">
                                <div class="col-span-12">
                                    <flux:input wire:model="delivery_funeral_home" :label="__('services.delivery_funeral_home')" />
                                </div>
                                <div class="col-span-12 md:col-span-6">
                                    <flux:input type="datetime-local" wire:model="mortuary_entry_date" :label="__('services.mortuary_entry_date')" />
                                </div>
                                <div class="col-span-12 md:col-span-6">
                                    <flux:input type="datetime-local" wire:model="mortuary_exit_date" :label="__('services.mortuary_exit_date')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:input wire:model="receives_funeral_home" :label="__('services.receives_funeral_home')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:input wire:model="mortuary_treatment" :label="__('services.mortuary_treatment')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:input wire:model="mortuary_treatment_operator" :label="__('services.mortuary_treatment_operator')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:input wire:model="mortuary_treatment_responsable" :label="__('services.mortuary_treatment_responsable')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:input wire:model="mortuary_receives_destination" :label="__('services.mortuary_receives_destination')" />
                                </div>
                                <div class="col-span-12">
                                    <flux:textarea wire:model="mortuary_observations" :label="__('generic.observations')" rows="3" />
                                </div>
                            </div>
                        </flux:card>
                    </flux:tab.panel>
                </flux:tab.group>
            </div>
        </div>
    </x-document.layout>

    <flux:modal class="md:w-96" wire:model.self="showDeleteModal">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('services.delete_death') }}</flux:heading>
                <flux:text class="mt-2">{{ __('services.delete_death_warning') }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteDeath">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
