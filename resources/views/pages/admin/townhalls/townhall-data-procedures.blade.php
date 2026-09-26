<?php

use App\Exports\TreasuryProceduresExport;
use App\Models\Select;
use App\Models\TownHall;
use App\Models\TreasuryProcedure;
use App\Models\TreasuryProceduresYear;
use App\Traits\WithFilters;
use App\Traits\WithSorting;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\WithPagination;
use Livewire\Component;

new class extends Component {
    use WithPagination;
    use WithFilters;
    use WithSorting;

    public ?int $townhall_id = null;
    public $showDeleteModal = false;
    public $deleteId = null;

    public $procedure_id;
    public $description;
    public $code;
    public $public_visibility;

    public function mount(int $townhall_id): void
    {
        $this->townhall_id = $townhall_id;
        $this->filter_name = 'admin-procedures';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'description';
        $this->sortDirection = $this->filter['order'] ?? 'asc';

    }

    public function with(): array
    {
        return [
            'procedures' => $this->procedures(),
        ];
    }
    public function procedures()
    {
        return TreasuryProcedure::emtGet(
            model_id: 0,
            records_in_page: 10,
            sort: [$this->sortByField => $this->sortDirection],
            filters: ['townhalls_id' => $this->townhall_id] + $this->getMergeFilters(),
            with: ['procedure_year'],
            with_aggregates: [['procedure_year', 'code']]
        );
    }
    #[Computed]
    public function banks()
    {
        return Select::emtGet(
            vcSelect: 'treasury_banks',
        );
    }
    public function downloadExcel()
    {
        $file_name = 'CuentasBancarias.xlsx';
        $export = new TreasuryProceduresExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }
    public function doDelete(): void
    {
        if ($this->deleteId) {
            $procedure = TreasuryProcedure::find($this->deleteId);
            if ($procedure) {
                $procedure->delete();
                Flux::toast(variant: 'danger', text: __('admin.procedure_deleted'));
                $this->dispatch('$refresh'); // Refresh computed property
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }
    public function showEditProcedureModal(?int $procedure_id = null): void
    {
        $this->resetValidation();
        $this->procedure_id = $procedure_id;
        if ($procedure_id) {
            $procedure = TreasuryProcedure::find($procedure_id);
            if ($procedure) {
                $this->description = $procedure->description;
                $this->code = $procedure->procedure_year->code;
                $this->public_visibility = $procedure->public;
            }
        } else {
            $this->description = '';
            $this->code = '';
            $this->public_visibility = false;
        }
        $this->modal('procedure-edit')->show();
    }
    public function saveProcedure(): void
    {
        $validatedData = $this->validate([
            'description' => 'required|string|max:45',
            'code' => 'required|string|string|max:45',
            'public_visibility' => 'boolean',
        ]);

        if (empty($this->procedure_id)) {
            $procedure = new TreasuryProcedure();
        } else {
            $procedure = TreasuryProcedure::find($this->procedure_id);
            if (!$procedure) {
                $procedure = new TreasuryProcedure();
            }
        }
        if ($this->procedure_id) {
            $procedure = TreasuryProcedure::find($this->procedure_id);
            $procedure_year = $procedure->procedure_year;
        } else {
            $procedure = new TreasuryProcedure();
            $procedure->townhalls_id = $this->townhall_id;
            $procedure_year = new TreasuryProceduresYear();
            $procedure_year->year = date('Y');
        }


        $procedure->townhalls_id = $this->townhall_id;
        $procedure->description = $validatedData['description'];
        $procedure->public = $validatedData['public_visibility'] ?? false;
        $procedure->save();

        $procedure_year->procedures_id = $procedure->id;
        $procedure_year->code = $validatedData['code'];
        $procedure_year->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->modal('procedure-edit')->close();
        $this->dispatch('$refresh'); // Refresh computed property
    }

}; ?>

<section class="space-y-6">
    <div class="flex justify-end gap-2">
        <div class="w-full md:w-1/4">
            <flux:input
                wire:model.live.debounce.300ms="filter.search"
                :placeholder="__('generic.search')"
                type="text"
                class="w-full"
                size="sm"
            >
                <x-slot name="iconTrailing">
                    <flux:icon.magnifying-glass variant="outline" />
                </x-slot>
            </flux:input>
        </div>
        <flux:button type="button" size="sm" variant="primary" color="green" icon="file-excel" class="cursor-pointer" wire:click="downloadExcel">
                <span class="hidden md:inline">Excel</span>
            </flux:button>
        <flux:button size="sm" variant="primary" wire:click="showEditProcedureModal()" icon="plus" class="cursor-pointer">
            {{ __('generic.button_new') }}
        </flux:button>
    </div>
    <flux:table container:class="h-[calc(100vh-22rem)] md:h-[calc(100vh-20rem)]" :paginate="$procedures">
        <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
            <flux:table.column align="center" sortable :sorted="$sortByField === 'description'" :direction="$sortDirection" wire:click="sortBy('description')">{{ trans_choice('treasury.procedures', 1) }}</flux:table.column>
            <flux:table.column align="center" sortable :sorted="$sortByField === 'procedure_year_code'" :direction="$sortDirection" wire:click="sortBy('procedure_year_code')">{{ __('admin.code') }}</flux:table.column>
            <flux:table.column align="center">{{ __('admin.public') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($procedures as $procedure)
                <flux:table.row :key="$procedure->id">
                    <flux:table.cell class="font-semibold cursor-pointer" wire:click="showEditProcedureModal({{ $procedure->id }})">
                        <div class="flex items-center gap-3">
                                {{ $procedure->description ?? '' }}
                            </div>
                        </div>
                    </flux:table.cell>

                    <flux:table.cell class="text-center">
                        {{ $procedure->procedure_year->code }}
                    </flux:table.cell>

                    <flux:table.cell class="text-center">
                        <flux:badge :color="$procedure->public ? 'green' : 'red'" size="sm">
                            {{ $procedure->public ? __('generic.true') : __('generic.false') }}
                        </flux:badge>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="3">
                        <div class="flex flex-col items-center gap-2 py-8">
                            <flux:icon.users class="size-12" variant="outline" />
                            <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                {{ __('generic.no_records_found') }}
                            </p>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal name="procedure-edit" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('admin.edit_townhall_procedure') }}</flux:heading>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <flux:input size="sm" wire:model="description" label="{{ __('generic.name') }}" placeholder="{{ __('generic.name') }}" error="description" />
                <flux:input size="sm" wire:model="code" label="{{ __('admin.code') }}" placeholder="{{ __('admin.code') }}" error="code" />
                <flux:field>
                    <flux:label>{{ __('admin.public') }}</flux:label>
                    <flux:switch wire:model="public_visibility" />
                    <flux:error name="public_visibility" />
                </flux:field>
            </div>

            <div class="flex gap-2">
                <flux:spacer />
                <flux:button icon="save" size="sm" variant="primary" wire:click="saveProcedure()">
                    {{ __('generic.button_save') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
    <x-delete-modal wire:model="showDeleteModal" />
</section>
