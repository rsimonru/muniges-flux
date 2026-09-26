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

    public $name;
    public $short_name;
    public $url_prefix;
    public $vat;
    public $address;
    public $zip;
    public $town;
    public $province;
    public $phone;
    public $email;
    public $web_url;
    public $virtual_office;
    public $from_email;
    public $tpv_id;
    public $tpv_secret;
    public $tpv_url;
    public $tpvpc_id;
    public $tpvpc_secret;
    public $app_secret;
    public $tpvpc_config_secret;
    public $cert_secret;

    public function mount($id): void
    {
        $this->townhall = TownHall::find($id);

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
        $this->virtual_office = $this->townhall->virtual_office;
        $this->from_email = $this->townhall->from_email;
        $this->url_prefix = $this->townhall->url_prefix;
        $this->tpv_id = $this->townhall->tpv_id;
        $this->tpv_secret = $this->townhall->tpv_secret;
        $this->tpv_url = $this->townhall->tpv_url;
        $this->tpvpc_id = $this->townhall->tpvpc_id;
        $this->tpvpc_secret = $this->townhall->tpvpc_secret;
        $this->app_secret = $this->townhall->app_secret;
        $this->tpvpc_config_secret = $this->townhall->tpvpc_config_secret;
        $this->cert_secret = $this->townhall->cert_secret;
    }

    public function with(): array
    {
        return [
            'pageTitle' => __('admin.create_townhall'),
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => null],
                ['label' => trans_choice('admin.townhalls', 1), 'url' => route('admin.townhalls.index')],
                ['label' => __('generic.edit'), 'url' => null],
            ],
        ];
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:255',
            'vat' => 'required|string|max:15',
            'address' => 'nullable|string|max:75',
            'zip' => 'nullable|string|max:10',
            'town' => 'nullable|string|max:75',
            'province' => 'nullable|string|max:45',
            'phone' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:75',
            'web_url' => 'nullable|url|max:75',
            'logo' => 'nullable|image|max:4096',
            'virtual_office' => 'nullable|string|max:75',
            'from_email' => 'nullable|email|max:75',
            'url_prefix' => 'nullable|string|max:45',
            'tpv_id' => 'nullable|string|max:75',
            'tpv_secret' => 'nullable|string|max:255',
            'tpv_url' => 'nullable|url|max:150',
            'tpvpc_id' => 'nullable|string|max:75',
            'tpvpc_secret' => 'nullable|string|max:255',
            'app_secret' => 'nullable|string|max:255',
            'tpvpc_config_secret' => 'nullable|string|max:255',
            'cert_secret' => 'nullable|string|max:255',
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
        $this->townhall->virtual_office = $this->virtual_office;
        $this->townhall->from_email = $this->from_email;
        $this->townhall->url_prefix = $this->url_prefix;
        $this->townhall->tpv_id = $this->tpv_id;
        $this->townhall->tpv_secret = $this->tpv_secret;
        $this->townhall->tpv_url = $this->tpv_url;
        $this->townhall->tpvpc_id = $this->tpvpc_id;
        $this->townhall->tpvpc_secret = $this->tpvpc_secret;
        $this->townhall->app_secret = $this->app_secret;
        $this->townhall->tpvpc_config_secret = $this->tpvpc_config_secret;
        $this->townhall->cert_secret = $this->cert_secret;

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
            <flux:button type="button" size="sm" variant="filled" href="{{ route('admin.townhalls.index') }}">
                {{ __('generic.button_cancel') }}
            </flux:button>

            <flux:button type="button" size="sm" variant="primary" wire:click="save">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>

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
                        <flux:input wire:model="url_prefix" label="{{ __('admin.url_prefix') }}" />
                    </div>
                </div>
                <div class="grid gap-4 md:grid-cols-12">
                    <div class="grid md:col-span-4">
                        <flux:input wire:model="web" label="{{ __('admin.web_url') }}" />
                    </div>
                    <div class="grid md:col-span-4">
                        <flux:input wire:model="virtual_office" label="{{ __('admin.voffice_url') }}" />
                    </div>
                    <div class="grid md:col-span-4">
                        <flux:input wire:model="email" label="{{ __('admin.notification_email') }}" type="email" />
                    </div>
                </div>
                <div class="grid gap-4 md:grid-cols-12">
                    <div class="grid md:col-span-3">
                        <flux:input wire:model="tpv_id" label="{{ __('admin.tpvi_id') }}" />
                    </div>
                    <div class="grid md:col-span-3">
                        <flux:input wire:model="tpv_secret" label="{{ __('admin.tpvi_secret') }}" />
                    </div>
                    <div class="grid md:col-span-3">
                        <flux:input wire:model="tpvpc_id" label="{{ __('admin.tpvpc_id') }}" />
                    </div>
                    <div class="grid md:col-span-3">
                        <flux:input wire:model="tpvpc_secret" label="{{ __('admin.tpvpc_secret') }}" />
                    </div>
                </div>
                <div class="grid gap-4 md:grid-cols-12">
                    <div class="grid md:col-span-4">
                        <flux:input wire:model="tpvpc_config_secret" label="{{ __('admin.tpvpc_config_secret') }}" />
                    </div>
                    <div class="grid md:col-span-4">
                        <flux:input wire:model="app_secret" label="{{ __('admin.app_secret') }}" />
                    </div>
                    <div class="grid md:col-span-4">
                        <flux:input wire:model="cert_secret" label="{{ __('admin.cert_secret') }}" />
                    </div>
                </div>
            </form>
    </x-document.layout>
</section>
