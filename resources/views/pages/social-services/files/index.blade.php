<?php

use App\Exports\SocialServicesFilesExport;
use App\Models\SocialServicesFile;
use App\Traits\WithFilters;
use App\Traits\WithSorting;
use Flux\Flux;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;
    use WithFilters;
    use WithSorting;

    public array $selected = [];
    public $showDeleteModal = false;
    public $deleteId = null;

    public function mount() {
        $this->filter_name = 'social-services-files';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'social_services_files.file_order';
        $this->sortDirection = $this->filter['order'] ?? 'desc';
    }

    /**
     * Get the files list
     */
    public function with(): array
    {
        $this->getFilters();

        return [
            'files' => $this->getFiles(),
        ];
    }

    /**
     * Get filtered and sorted files
     */
    public function getFiles()
    {
        $files = SocialServicesFile::emtGet(
            records_in_page: 20,
            filters: $this->getMergeFilters(),
            sort: [$this->sortByField => $this->sortDirection],
        );

        return $files;
    }

    /**
     * Reset search
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function downloadExcel()
    {
        $file_name = 'Expedientes.xlsx';
        $export = new SocialServicesFilesExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }

    public function doDelete(): void
    {
        if ($this->deleteId) {
            $file = SocialServicesFile::find($this->deleteId);
            if ($file) {
                $file->delete();
                Flux::toast(variant: 'danger', text: __('social-services.file_deleted'));
                $this->dispatch('$refresh');
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

}; ?>

<section class="w-full">
    <x-documents.layout
        :title="trans_choice('social-services.files', 2)"
        :search="'filter.search'"
        :search-placeholder="__('generic.name')"
        :filter_labels="$this->filter_labels"
        :breadcrumbs="[
            ['label' => __('social-services.social-services'), 'url' => null],
            ['label' => trans_choice('social-services.files', 2), 'url' => null],
        ]"
    >
        <x-slot:buttons>
            <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
            <flux:button type="button" size="sm" variant="primary" color="blue" icon="plus" href="{{ route('social-services.file-new') }}">
                {{ __('generic.button_new') }}
            </flux:button>
        </x-slot:buttons>

        <flux:checkbox.group>
            <flux:table container:class="h-[calc(100vh-16rem)] md:h-[calc(100vh-12rem)]" :paginate="$files">
                <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
                    <flux:table.column align="center">
                        <flux:checkbox.all />
                    </flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'social_services_files.file_order'" :direction="$sortDirection" wire:click="sortBy('social_services_files.file_order')">{{ trans_choice('social-services.files', 1) }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'social_services_files.name'" :direction="$sortDirection" wire:click="sortBy('social_services_files.name')">{{ __('generic.name') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'social_services_files.surname'" :direction="$sortDirection" wire:click="sortBy('social_services_files.surname')">{{ __('generic.surname') }}</flux:table.column>
                    <flux:table.column align="center">{{ __('social-services.ubication') }}</flux:table.column>
                    <flux:table.column align="center" class="hidden md:table-cell">{{ __('generic.observations') }}</flux:table.column>
                    <flux:table.column align="center" sortable :sorted="$sortByField === 'social_services_files.created_at'" :direction="$sortDirection" wire:click="sortBy('social_services_files.created_at')" class="hidden md:table-cell">{{ __('generic.created') }}</flux:table.column>
                    <flux:table.column align="center"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse($files as $file)
                        <flux:table.row :key="$file->id">
                            <flux:table.cell>
                                <div class="flex items-center justify-center">
                                    <flux:checkbox wire:model="selected" value="{{ $file->id }}" />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell class="text-center font-semibold cursor-pointer" :href="route('social-services.files.edit', $file->id)" wire:navigate>
                                {{ $file->file_number }}
                            </flux:table.cell>
                            <flux:table.cell>{{ $file->name }}</flux:table.cell>
                            <flux:table.cell>{{ $file->surname }}</flux:table.cell>
                            <flux:table.cell>{{ $file->ubication }}</flux:table.cell>
                            <flux:table.cell class="hidden md:table-cell">{{ $file->observations }}</flux:table.cell>
                            <flux:table.cell class="text-center hidden md:table-cell">{{ $file->created_at?->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-2 justify-center">
                                    <flux:button size="sm" variant="filled" icon="pencil" :href="route('social-services.files.edit', $file->id)" wire:navigate />
                                    <flux:button
                                        size="sm"
                                        variant="danger"
                                        icon="trash"
                                        x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $file->id }};"
                                        tooltip="{{ __('generic.button_delete') }}"
                                    />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8">
                                <div class="flex flex-col items-center gap-2 py-8">
                                    <flux:icon.folder class="size-12" variant="outline" />
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ __('social-services.no_files') }}
                                    </p>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:checkbox.group>

        <x-slot:modals>
            <x-delete-modal wire:model="showDeleteModal" />
        </x-slot:modals>
    </x-documents.layout>
</section>
