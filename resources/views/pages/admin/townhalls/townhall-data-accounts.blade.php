<?php

use App\Exports\BankAccountsExport;
use App\Models\Select;
use App\Models\TownHall;
use App\Models\TreasuryBanksAccount;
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

    public $account_id;
    public $alias;
    public $bank_id;
    public $ordinal;
    public $iban;
    public $public_visibility;

    public function mount(int $townhall_id): void
    {
        $this->townhall_id = $townhall_id;
        $this->filter_name = 'admin-bank-accounts';
        $this->getFilters();
        $this->sortByField = $this->filter['sort'] ?? 'bank_name';
        $this->sortDirection = $this->filter['order'] ?? 'asc';

    }

    public function with(): array
    {
        return [
            'bank_accounts' => $this->bankAccounts(),
        ];
    }
    public function bankAccounts()
    {
        return TreasuryBanksAccount::emtGet(
            model_id: 0,
            records_in_page: 10,
            sort: [$this->sortByField => $this->sortDirection],
            filters: ['townhalls_id' => $this->townhall_id] + $this->getMergeFilters(),
            with: ['bank'],
            with_aggregates: [['bank', 'name']],
            with_counts: ['treasury_banks_accounts_movements']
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
        $export = new BankAccountsExport($this->getMergeFilters());
        $export->fileName = $file_name;
        return $export->download();
    }
    public function doDelete(): void
    {
        if ($this->deleteId) {
            $bank_account = TreasuryBanksAccount::find($this->deleteId);
            if ($bank_account) {
                $bank_account->delete();
                Flux::toast(variant: 'danger', text: __('admin.bank_account_deleted'));
                $this->dispatch('$refresh'); // Refresh computed property
            }
        }
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }
    public function showEditAccountModal(?int $account_id = null): void
    {
        $this->resetValidation();
        $this->account_id = $account_id;
        if ($account_id) {
            $bank_account = TreasuryBanksAccount::find($account_id);
            if ($bank_account) {
                $this->alias = $bank_account->alias;
                $this->bank_id = $bank_account->banks_id;
                $this->ordinal = $bank_account->ordinal;
                $this->iban = $bank_account->iban;
                $this->public_visibility = $bank_account->public;
            }
        } else {
            $this->alias = '';
            $this->bank_id = null;
            $this->ordinal = '';
            $this->iban = '';
            $this->public_visibility = false;
        }
        $this->modal('account-edit')->show();
    }
    public function saveAccount(): void
    {
        $validatedData = $this->validate([
            'alias' => 'required|string|max:45',
            'bank_id' => 'required|integer|exists:treasury_banks,id',
            'ordinal' => 'nullable|string|max:45',
            'iban' => 'required|string|iban|max:34',
            'public_visibility' => 'boolean',
        ]);

        if (empty($this->account_id)) {
            $account = new TreasuryBanksAccount();
        } else {
            $account = TreasuryBanksAccount::find($this->account_id);
            if (!$account) {
                $account = new TreasuryBanksAccount();
            }
        }

        $account->townhalls_id = $this->townhall_id;
        $account->banks_id = $validatedData['bank_id'];
        $account->alias = $validatedData['alias'];
        $account->ordinal = $validatedData['ordinal'] ?? null;
        $account->iban = $validatedData['iban'];
        $n43_name = $account->iban;
        $n43_name = str_replace(' ','',$n43_name);
        $n43_name = substr($n43_name,4,8).substr($n43_name,14,10);
        $account->n43_name = $n43_name;
        $account->public = $validatedData['public_visibility'] ?? false;
        $account->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->modal('account-edit')->close();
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
        <flux:button size="sm" variant="primary" wire:click="showEditAccountModal()" icon="plus" class="cursor-pointer">
            {{ __('generic.button_new') }}
        </flux:button>
    </div>
    <flux:table container:class="h-[calc(100vh-22rem)] md:h-[calc(100vh-20rem)]" :paginate="$bank_accounts">
        <flux:table.columns sticky class="bg-blue-50 dark:bg-zinc-900 mx-2">
            <flux:table.column align="center" sortable :sorted="$sortByField === 'bank_name'" :direction="$sortDirection" wire:click="sortBy('bank_name')">{{ trans_choice('treasury.banks', 1) }}</flux:table.column>
            <flux:table.column align="center" sortable :sorted="$sortByField === 'alias'" :direction="$sortDirection" wire:click="sortBy('alias')">{{ __('generic.name') }}</flux:table.column>
            <flux:table.column align="center">IBAN</flux:table.column>
            <flux:table.column align="center">{{ __('treasury.ordinal') }}</flux:table.column>
            <flux:table.column align="center">{{ __('admin.public') }}</flux:table.column>
            <flux:table.column align="center"></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($bank_accounts as $bank_account)
                <flux:table.row :key="$bank_account->id">
                    <flux:table.cell class="font-semibold cursor-pointer" wire:click="showEditAccountModal({{ $bank_account->id }})">
                        <div class="flex items-center gap-3">
                                {{ $bank_account->bank->name ?? '' }}
                            </div>
                        </div>
                    </flux:table.cell>

                    <flux:table.cell>
                        {{ $bank_account->alias }}
                    </flux:table.cell>

                    <flux:table.cell class="text-center">
                        {{ $bank_account->iban }}
                    </flux:table.cell>

                    <flux:table.cell class="text-center">
                        {{ $bank_account->ordinal }}
                    </flux:table.cell>

                    <flux:table.cell class="text-center">
                        <flux:badge :color="$bank_account->public ? 'green' : 'red'" size="sm">
                            {{ $bank_account->public ? __('generic.true') : __('generic.false') }}
                        </flux:badge>
                    </flux:table.cell>

                    <flux:table.cell>
                        <div class="flex gap-2 justify-end">
                            @if($bank_account->treasury_banks_accounts_movements_count == 0)
                                <flux:button
                                    size="sm"
                                    variant="danger"
                                    icon="trash"
                                    x-on:click="$wire.showDeleteModal = true; $wire.deleteId={{ $bank_account->id }};"
                                    tooltip="{{ __('generic.button_delete') }}"
                                />
                            @endif
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4">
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

    <flux:modal name="account-edit" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('admin.edit_townhall_account') }}</flux:heading>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <flux:select size="sm" wire:model="bank_id" variant="combobox"
                    label="{{ trans_choice('treasury.banks', 1) }}"
                    placeholder="{{ __('generic.choose') }}">
                    @foreach ($this->banks as $bank)
                        <flux:select.option :value="$bank['value']">{{ $bank['option'] }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input size="sm" wire:model="alias" label="{{ __('generic.name') }}" placeholder="{{ __('generic.name') }}" />
                <flux:input size="sm" wire:model="ordinal" label="{{ __('treasury.ordinal') }}" placeholder="{{ __('treasury.ordinal') }}" />
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div class="col-span-2">
                    <flux:input size="sm" wire:model="iban" label="IBAN" placeholder="IBAN" />
                </div>
                <flux:field>
                    <flux:label>{{ __('admin.public') }}</flux:label>
                    <flux:switch wire:model="public_visibility" />
                    <flux:error name="public_visibility" />
                </flux:field>
            </div>


            <div class="flex gap-2">
                <flux:spacer />
                <flux:button icon="save" size="sm" variant="primary" wire:click="saveAccount()">
                    {{ __('generic.button_save') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
    <x-delete-modal wire:model="showDeleteModal" />
</section>
