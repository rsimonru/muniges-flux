<?php

use App\Models\SocialServicesFile;
use Flux\Flux;
use Livewire\Component;

new class extends Component {
    public ?int $file_id = null;
    public bool $isEditing = false;
    public ?SocialServicesFile $file = null;
    public bool $showDeleteModal = false;

    public ?string $file_number = null;
    public ?string $name = null;
    public ?string $surname = null;
    public ?string $ubication = null;
    public ?string $observations = null;

    protected function rules(): array
    {
        return [
            'file_number' => ['required', 'string', 'min:4'],
            'name' => ['required', 'string', 'min:3'],
            'surname' => ['required', 'string', 'min:4'],
            'ubication' => ['required', 'string', 'min:3'],
            'observations' => ['nullable', 'string'],
        ];
    }

    public function mount(?int $id = null): void
    {
        $this->file_id = $id;

        if ($this->file_id) {
            $this->isEditing = true;
            $this->file = SocialServicesFile::emtGet(model_id: $this->file_id);
            $this->fillFormFromModel();
        } else {
            $this->file = new SocialServicesFile();
        }
    }

    private function fillFormFromModel(): void
    {
        $this->file_number = $this->file->file_number;
        $this->name = $this->file->name;
        $this->surname = $this->file->surname;
        $this->ubication = $this->file->ubication;
        $this->observations = $this->file->observations;
    }

    public function with(): array
    {
        return [
            'pageTitle' => $this->file_id ? ($this->file?->file_number ?? __('generic.new')) : __('generic.new'),
            'breadcrumbs' => [
                ['label' => __('social-services.social-services'), 'url' => null],
                ['label' => trans_choice('social-services.files', 2), 'url' => route('social-services.files.index')],
                ['label' => $this->file_id ? ($this->file?->file_number ?? $this->file_id) : __('generic.new'), 'url' => null],
            ],
        ];
    }

    public function saveFile(): void
    {
        $this->validate();

        if ($this->isEditing) {
            $this->file = $this->file ?: SocialServicesFile::find($this->file_id);
        } else {
            $this->file = new SocialServicesFile();
            $this->file->townhalls_id = session('townhall_id');
        }

        $this->file->file_number = $this->file_number;
        $this->file->name = $this->name;
        $this->file->surname = $this->surname;
        $this->file->ubication = $this->ubication;
        $this->file->observations = $this->observations;

        // Generate file_order for sorting: prefix + zero-padded suffix
        $parts = explode('/', $this->file_number, 2);
        if (count($parts) === 2) {
            $this->file->file_order = $parts[0].'/'.str_pad($parts[1], 5, '0', STR_PAD_LEFT);
        } else {
            $this->file->file_order = $this->file_number;
        }

        $this->file->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));

        if (! $this->isEditing) {
            $this->redirect(route('social-services.files.edit', $this->file->id), navigate: true);
        } else {
            $this->dispatch('$refresh');
        }
    }

    public function deleteFile(): void
    {
        $this->file?->delete();
        Flux::toast(variant: 'danger', text: __('social-services.file_deleted'));
        $this->redirect(route('social-services.files.index'), navigate: true);
    }
}; ?>

<section class="flex flex-col w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
            <flux:button size="sm" variant="filled" :href="route('social-services.files.index')" wire:navigate>
                {{ __('generic.button_cancel') }}
            </flux:button>
            @if ($file_id)
                <flux:button size="sm" variant="danger" icon="trash" x-on:click="$wire.showDeleteModal = true" tooltip="{{ __('generic.button_delete') }}" />
            @endif
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveFile">
                {{ __('generic.button_save') }}
            </flux:button>
        </x-slot:buttons>

        <form class="grid w-full content-start gap-4 md:grid-cols-12" wire:submit="saveFile">
            <div class="md:col-span-4">
                <flux:input wire:model="file_number" :label="trans_choice('social-services.files', 1)" />
                <flux:error name="file_number" />
            </div>
            <div class="md:col-span-8">
                <flux:input wire:model="ubication" :label="__('social-services.ubication')" />
                <flux:error name="ubication" />
            </div>

            <div class="md:col-span-6">
                <flux:input wire:model="name" :label="__('generic.name')" />
                <flux:error name="name" />
            </div>
            <div class="md:col-span-6">
                <flux:input wire:model="surname" :label="__('generic.surname')" />
                <flux:error name="surname" />
            </div>

            <div class="md:col-span-12">
                <flux:textarea wire:model="observations" :label="__('generic.observations')" rows="3" />
                <flux:error name="observations" />
            </div>
        </form>
    </x-document.layout>

    <flux:modal class="md:w-96" wire:model.self="showDeleteModal">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('social-services.delete_file') }}</flux:heading>
                <flux:text class="mt-2">{{ __('social-services.delete_file_warning') }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteFile">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</section>
