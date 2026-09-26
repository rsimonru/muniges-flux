<?php

use App\Models\Select;
use App\Models\TownHall;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Spatie\Image\Image;

new class extends Component {
    use WithFileUploads;

    public ?TownHall $townhall = null;
    public $logo;
    public $activeTab = 'general-tab';

    public $name;
    public $short_name;
    public $vat;
    public $address;
    public $zip;
    public $town;
    public $province;
    public $phone;
    public $email;
    public $web_url;
    public $payletter_templates_id;
    public $payproof_templates_id;
    public $lopd_text;
    public $payments_text;

    public function mount(): void
    {
        $this->townhall = TownHall::find(session('townhall_id'));

        if (!$this->townhall) {
            abort(404, 'TownHall not found');
        }

        $this->name = $this->townhall->name;
        $this->short_name = $this->townhall->short_name;
        $this->vat = $this->townhall->vat;
        $this->address = $this->townhall->address;
        $this->zip = $this->townhall->zip;
        $this->town = $this->townhall->town;
        $this->province = $this->townhall->province;
        $this->phone = $this->townhall->phone;
        $this->email = $this->townhall->email;
        $this->web_url = $this->townhall->web;
        $this->payletter_templates_id = $this->townhall->payletter_templates_id;
        $this->payproof_templates_id = $this->townhall->payproof_templates_id;
        $this->lopd_text = $this->townhall->lopd_text;
        $this->payments_text = $this->townhall->payments_text;
    }

    public function with(): array
    {
        return [
            'pageTitle' => __('generic.create_user'),
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => null],
                ['label' => trans_choice('admin.townhalls', 1), 'url' => null],
            ],
            'templates' => $this->templates(),
        ];
    }

    public function templates()
    {
        return Select::emtGet(
            'templates',
            config('constants.templates_sections.taxes'),
            config('constants.templates_objects.payment'),
            config('constants.templates_types.document'),
        );
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:255',
            'vat' => 'required|string|max:20',
            'address' => 'nullable|string|max:255',
            'zip' => 'nullable|string|max:10',
            'town' => 'nullable|string|max:255',
            'province' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'web_url' => 'nullable|url|max:255',
            'logo' => 'nullable|image|max:4096',
            'payletter_templates_id' => 'nullable|exists:templates,id',
            'payproof_templates_id' => 'nullable|exists:templates,id',
            'lopd_text' => 'nullable|string',
            'payments_text' => 'nullable|string',
        ]);

        $this->townhall->name = $this->name;
        $this->townhall->short_name = $this->short_name;
        $this->townhall->vat = $this->vat;
        $this->townhall->address = $this->address;
        $this->townhall->zip = $this->zip;
        $this->townhall->town = $this->town;
        $this->townhall->province = $this->province;
        $this->townhall->phone = $this->phone;
        $this->townhall->email = $this->email;
        $this->townhall->web = $this->web_url;
        $this->townhall->payletter_templates_id = $this->payletter_templates_id;
        $this->townhall->payproof_templates_id = $this->payproof_templates_id;
        $this->townhall->lopd_text = $this->lopd_text;
        $this->townhall->payments_text = $this->payments_text;

        if ($this->logo) {
            // dd($this->logo, $this->logo->getRealPath(), $this->logo->getPath());
            $root_path = 'townhalls/' . $this->townhall->id;
            if (!Storage::disk('public')->exists($root_path)) {
                Storage::disk('public')->makeDirectory($root_path);
            }
            Image::load($this->logo->getRealPath())->width(35)->height(45)->save(storage_path('app/public/' . $root_path.'/logo_peq.png'));
            Image::load($this->logo->getRealPath())->width(100)->height(125)->save(storage_path('app/public/' . $root_path.'/logo_med.png'));
            Image::load($this->logo->getRealPath())->width(160)->height(250)->save(storage_path('app/public/' . $root_path.'/logo_gran.png'));
            Image::load($this->logo->getRealPath())->width(70)->height(85)->save(storage_path('app/public/' . $root_path.'/logo_impresos.png'));
            Image::load($this->logo->getRealPath())->width(30)->height(30)->save(storage_path('app/public/' . $root_path.'/favicon.png'));
        }
        $this->townhall->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
    }
}; ?>

<section class="w-full h-full">
    <x-document.layout
        :title="$pageTitle"
        :breadcrumbs="$breadcrumbs"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="filled" href="{{ route('dashboard') }}">
                {{ __('generic.button_cancel') }}
            </flux:button>

            <flux:button type="button" size="sm" variant="primary" wire:click="save">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>

        <flux:tab.group class="space-y-6">
            <flux:tabs wire:model="activeTab" scrollable>
                <flux:tab name="general-tab" icon="building-library">{{ __('general.general') }}</flux:tab>
                <flux:tab name="accounts-tab" icon="currency-euro">{{ __('admin.accounts') }}</flux:tab>
                <flux:tab name="procedures-tab" icon="clipboard-document-list">{{ __('admin.procedures') }}</flux:tab>
                <flux:tab name="languages-tab" icon="language">{{ trans_choice('admin.languages', 2) }}</flux:tab>
            </flux:tabs>
            <flux:tab.panel name="general-tab" class="!pt-1 max-h-[calc(100vh-16rem)] overflow-y-auto">
                <form class="grid gap-4 px-2">
                    <div class="grid gap-6 md:grid-cols-4">
                        <flux:file-upload wire:model="logo">
                            <div class="
                                relative flex items-center justify-center transition-colors cursor-pointer
                                border border-zinc-200 dark:border-white/10 hover:border-zinc-300 dark:hover:border-white/10
                                bg-zinc-100 hover:bg-zinc-200 dark:bg-white/10 hover:dark:bg-white/15 in-data-dragging:dark:bg-white/15
                            ">
                                @php
                                    $logoPath = public_path('storage/townhalls/' . $this->townhall->id . '/logo_med.png');
                                    $logoUrl = url('storage/townhalls/' . $this->townhall->id . '/logo_med.png');
                                @endphp
                                @if ($logo)
                                    <img src="{{ $this->logo->temporaryUrl() }}" class="w-24 object-cover rounded-full" />
                                @elseif (file_exists($logoPath))
                                    <img src="{{ $logoUrl }}" class="w-24 object-cover rounded-full" />
                                @else
                                    <flux:icon name="building-library" variant="solid" class="text-zinc-500 dark:text-zinc-400" />
                                @endif

                                <div class="absolute bottom-0 right-0 bg-white dark:bg-zinc-800 rounded-full">
                                    <flux:icon name="arrow-up-circle" variant="solid" class="text-zinc-500 dark:text-zinc-400" />
                                </div>
                            </div>
                        </flux:file-upload>
                    </div>
                    <div class="grid gap-4 md:grid-cols-12">
                        <div class="grid md:col-span-5">
                            <flux:input wire:model="name" label="{{ __('generic.name') }}" />
                        </div>
                        <div class="grid md:col-span-5">
                            <flux:input wire:model="short_name" label="{{ __('admin.short_name') }}" />
                        </div>
                        <div class="grid md:col-span-2">
                            <flux:input wire:model="vat" label="{{ __('admin.vat') }}" />
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-12">
                        <div class="grid md:col-span-4">
                            <flux:input wire:model="address" label="{{ __('admin.address') }}" />
                        </div>
                        <div class="grid md:col-span-1">
                            <flux:input wire:model="zip" label="{{ __('admin.zip') }}" />
                        </div>
                        <div class="grid md:col-span-4">
                            <flux:input wire:model="town" label="{{ __('admin.town') }}" />
                        </div>
                        <div class="grid md:col-span-3">
                            <flux:input wire:model="province" label="{{ __('admin.province') }}" />
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-12">
                        <div class="grid md:col-span-5">
                            <flux:input wire:model="email" label="{{ __('admin.email') }}" type="email" />
                        </div>
                        <div class="grid md:col-span-5">
                            <flux:input wire:model="web_url" label="Web" />
                        </div>
                        <div class="grid md:col-span-2">
                            <flux:input wire:model="phone" label="{{ __('admin.phone') }}" />
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-12">
                        <div class="grid md:col-span-6">
                            <flux:select wire:model="payletter_templates_id" variant="combobox"
                                label="{{ __('admin.payletter_template') }}"
                                placeholder="{{ __('generic.choose') }}">
                                @foreach ($templates as $template)
                                    <flux:select.option :value="$template['value']">{{ $template['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="grid md:col-span-6">
                            <flux:select wire:model="payproof_templates_id" variant="combobox"
                                label="{{ __('admin.payproof_template') }}"
                                placeholder="{{ __('generic.choose') }}">
                                @foreach ($templates as $template)
                                    <flux:select.option :value="$template['value']">{{ $template['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-12">
                        <flux:field class="col-span-6">
                            <flux:label>{{ __('admin.lopd_text') }}</flux:label>
                            <flux:editor wire:model="lopd_text"
                                class="**:data-[slot=content]:max-h-[200px]!"
                                placeholder="">
                            </flux:editor>
                            <flux:error name="lopd_text" />
                        </flux:field>
                        <flux:field class="col-span-6">
                            <flux:label>{{ __('admin.payments_text') }}</flux:label>
                            <flux:editor wire:model="payments_text"
                                class="**:data-[slot=content]:max-h-[200px]!"
                                placeholder="">
                            </flux:editor>
                            <flux:error name="payments_text" />
                        </flux:field>
                    </div>

                </form>
            </flux:tab.panel>
            <flux:tab.panel name="accounts-tab" class="!pt-1">
                <livewire:pages::admin.townhalls.townhall-data-accounts :townhall_id="$townhall->id" />
            </flux:tab.panel>
            <flux:tab.panel name="procedures-tab" class="!pt-1">
                <livewire:pages::admin.townhalls.townhall-data-procedures :townhall_id="$townhall->id" />
            </flux:tab.panel>
            <flux:tab.panel name="languages-tab" class="!pt-1 max-h-[calc(100vh-16rem)] overflow-y-auto">
            </flux:tab.panel>
        </flux:tab.group>
    </x-document.layout>
</section>
