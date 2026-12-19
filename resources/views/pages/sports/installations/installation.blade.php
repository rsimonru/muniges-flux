<?php

use App\Models\Select;
use App\Models\SportsInstallation;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public $activeTab = 'general-tab';
    public ?int $installation_id = null;
    public bool $isEditing = false;
    public ?SportsInstallation $installation = null;
    public ?string $name = null;
    public ?string $address = null;
    public ?string $icon_class = null;
    public ?int $templates_id = null;
    public ?int $procedures_id = null;
    public ?string $notify_to = null;
    public ?string $information = null;
    public bool $showDeleteModal = false;

    protected function rules(): array
    {
        $dateFormat = config('locale.languages.'.app()->getLocale().'.5');

        return [
            'name' => ['required', 'string', 'min:4'],
            'address' => ['required', 'string', 'nullable'],
            'icon_class' => ['required', 'string', 'nullable'],
            'templates_id' => ['required'],
            'procedures_id' => ['nullable', 'integer'],
            'notify_to' => ['nullable', 'string'],
            'information' => ['nullable', 'string'],
        ];
    }

    public function mount(?int $id = null): void
    {
        $this->installation_id = $id ?? null;

        if ($this->installation_id) {
            $this->isEditing = true;
            $this->installation = SportsInstallation::emtGet(
                model_id: $this->installation_id,
                counts: ['sports_installations_resources_groups']
            );
            $this->name = $this->installation?->name;
            $this->address = $this->installation?->address;
            $this->icon_class = $this->installation?->icon_class;
            $this->templates_id = $this->installation?->templates_id;
            $this->procedures_id = $this->installation?->procedures_id;
            $this->notify_to = $this->installation?->notify_to;
            $this->information = $this->installation?->information;
        }
    }

    public function with(): array
    {
        return [
            'pageTitle' => $this->installation_id ? $this->installation?->name : __('generic.new'),
            'breadcrumbs' => [
                ['label' => trans_choice('sports.sports', 2), 'url' => null],
                ['label' => trans_choice('sports.installations', 2), 'url' => route('sports.installations.index')],
                ['label' => $this->installation_id ? $this->installation?->name : __('generic.new'), 'url' => null],
            ],
            'procedures' => Select::emtGet('treasury_procedures', 1),
            'templates' => $this->templates(config('constants.templates_objects.reservation')),
            'installation_icons' => Select::emtGet('sports_installations_icons'),
        ];
    }

    public function saveInstallation(): void
    {
        $this->validate();

        $this->isEditing = $this->installation_id ? true : false;

        if ($this->isEditing) {
            $this->installation = $this->installation ?: SportsInstallation::find($this->installation_id);
        } else {
            $this->installation = new SportsInstallation();
            $this->installation->townhalls_id = session('townhall_id');
        }

        $this->installation->name = $this->name;
        $this->installation->address = $this->address;
        $this->installation->icon_class = $this->icon_class;
        $this->installation->procedures_id = $this->procedures_id;
        $this->installation->templates_id = $this->templates_id;
        $this->installation->notify_to = $this->notify_to;
        $this->installation->information = $this->information;
        $this->installation->save();

        $this->installation = SportsInstallation::emtGet(
            model_id: $this->installation_id,
            counts: ['sports_installations_resources_groups']
        );

        if ($this->isEditing) {
            Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
            $this->dispatch('$refresh');
        } else {
            Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
            $this->redirect(route('sports.installations.edit', $this->installation->id), navigate: true);
        }
    }

    public function deleteInstallation(): void
    {
        $this->installation?->delete();
        $this->redirect(route('sports.installations.index'), navigate: true);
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

<section class="flex flex-col w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
            <flux:button size="sm" variant="filled" :href="route('sports.installations.index')" wire:navigate>
                {{ __('generic.button_cancel') }}
            </flux:button>
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveInstallation">
                {{ __('generic.button_save') }}
            </flux:button>
            @if(empty($installation) || $installation->sports_installations_resources_groups_count == 0)
            <flux:button size="sm" variant="danger" icon="trash"
                x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $installation_id }};"
                tooltip="{{ __('generic.button_delete') }}"
            />
            @endif
        </x-slot:buttons>

        <flux:tab.group class="flex flex-col h-full">
            <flux:tabs wire:model="activeTab" scrollable>
                <flux:tab name="general-tab" icon="file-text">{{ __('sports.general') }}</flux:tab>
                @if ($installation_id)
                    <flux:tab name="resources-tab" icon="squares-2x2">{{ trans_choice('sports.resources', 2) }}</flux:tab>
                    <flux:tab name="passes-tab" icon="banknotes">{{ trans_choice('sports.passes', 2) }}</flux:tab>
                    <flux:tab name="schedules-tab" icon="calendar">{{ trans_choice('sports.schedules', 2) }}</flux:tab>
                    <flux:tab name="holidays-tab" icon="calendar-date-range">{{ __('sports.holidays-closing') }}</flux:tab>
                    <flux:tab name="users-tab" icon="users">{{ trans_choice('generic.users', 2) }}</flux:tab>
                @endif
            </flux:tabs>

            <flux:tab.panel name="general-tab" class="pt-2! flex flex-1 min-h-0 overflow-y-auto">
                <form class="grid w-full content-start gap-4 md:grid-cols-12" wire:submit="saveInstallation">
                    <div class="md:col-span-4">
                        <flux:input wire:model="name" label="{{ __('generic.name') }}" />
                        <flux:error name="name" />
                    </div>
                    <div class="md:col-span-6">
                        <flux:input wire:model="address" label="{{ __('generic.address') }}" />
                    </div>
                    <div class="md:col-span-2">
                        <flux:select wire:model="icon_class" variant="listbox" label="{{ __('sports.icon') }}" placeholder="{{ __('generic.choose') }}">
                            @foreach ($installation_icons as $installation_icon)
                                <flux:select.option :value="$installation_icon['value']" :icon="$installation_icon['option']"></flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>

                    <div class="md:col-span-4 }}">
                        <flux:select wire:model="templates_id" variant="combobox" label="{{ __('sports.reservation_template') }}" placeholder="{{ __('generic.choose') }}">
                            @foreach ($templates as $option)
                                <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="templates_id" />
                    </div>

                    <div class="md:col-span-4">
                        <flux:select wire:model="procedures_id" variant="combobox" label="{{ __('sports.procedure') }}" placeholder="{{ __('generic.choose') }}">
                            @foreach ($procedures as $procedure)
                                <flux:select.option :value="$procedure['value']">{{ $procedure['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>

                    <div class="md:col-span-4">
                        <flux:input wire:model="notify_to" label="{{ __('sports.notify_to') }}" />
                        <flux:error name="notify_to" />
                    </div>

                    <div class="md:col-span-12">
                        <flux:field>
                            <flux:label>{{ __('sports.information') }}</flux:label>
                            <flux:editor wire:model="information" />
                            <flux:error name="information" />
                        </flux:field>
                    </div>
                </form>
            </flux:tab.panel>

            @if ($installation_id)
                <flux:tab.panel name="resources-tab" class="pt-2! flex-1 min-h-0 overflow-y-auto">
                    <livewire:pages::sports.installations.installation-resources :id="$installation_id" />
                </flux:tab.panel>
                <flux:tab.panel name="passes-tab" class="pt-1! flex-1 min-h-0 overflow-y-auto">
                    <livewire:pages::sports.installations.installation-passes :id="$installation_id" />
                </flux:tab.panel>
                <flux:tab.panel name="schedules-tab" class="pt-1! flex-1 min-h-0 overflow-y-auto">
                    <livewire:pages::sports.installations.installation-schedules :id="$installation_id" />
                </flux:tab.panel>
                <flux:tab.panel name="holidays-tab" class="pt-1! flex-1 min-h-0 overflow-y-auto">
                    <livewire:pages::sports.installations.installation-holidays :id="$installation_id" />
                </flux:tab.panel>
                <flux:tab.panel name="users-tab" class="pt-1! flex-1 min-h-0 overflow-y-auto">
                    <livewire:pages::sports.installations.installation-users :id="$installation_id" />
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
                <flux:button variant="danger" wire:click="deleteInstallation">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
