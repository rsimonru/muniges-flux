<?php

use App\Models\SportsInstallation;
use App\Models\SportsInstallationsConfigPass;
use App\Models\SportsInstallationsPass;
use App\Models\SportsInstallationsResourcesGroup;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public ?int $passId = null;

    public string $name = '';
    public ?int $groupsId = null;
    public int $sessions = 1;
    public float $price = 0.00;
    public bool $showPassModal = false;
    public bool $showPassDeleteModal = false;

    public function mount(int $id): void
    {
        SportsInstallation::findOrFail($id);
        $this->installationId = $id;
    }

    private function passes(): Builder
    {
        SportsInstallation::findOrFail($this->installationId);

        return SportsInstallationsConfigPass::query()
            ->whereHas('sports_installations_resources_group', fn (Builder $query) => $query->where('installations_id', $this->installationId));
    }

    public function openPass(?int $id = null): void
    {
        $this->resetValidation();
        $this->passId = $id;

        if ($id === null) {
            SportsInstallation::findOrFail($this->installationId);
            abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);
            $this->reset('name', 'groupsId', 'sessions', 'price');
        } else {
            $pass = $this->passes()->findOrFail($id);
            $this->name = $pass->name;
            $this->groupsId = $pass->groups_id;
            $this->sessions = $pass->sessions;
            $this->price = (float) $pass->price;
        }

        $this->showPassModal = true;
    }

    public function savePass(): void
    {
        $pass = $this->passId === null ? new SportsInstallationsConfigPass() : $this->passes()->findOrFail($this->passId);
        SportsInstallation::findOrFail($this->installationId);

        if ($this->passId === null) {
            abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);
        }

        $this->validate([
            'name' => ['required', 'string', 'min:5', 'max:255'],
            'groupsId' => ['required', 'integer', Rule::exists('sports_installations_resources_groups', 'id')->where('installations_id', $this->installationId)],
            'sessions' => ['required', 'integer', 'min:1', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
        ], [], [
            'name' => __('generic.name'),
            'groupsId' => __('sports.resource_group'),
            'sessions' => trans_choice('sports.sessions', 2),
            'price' => __('generic.amount'),
        ]);

        $pass->name = $this->name;
        $pass->groups_id = $this->groupsId;
        $pass->sessions = $this->sessions;
        $pass->price = $this->price;
        $pass->save();

        $this->showPassModal = false;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
    }

    public function confirmPassDelete(int $id): void
    {
        $this->passes()->findOrFail($id);
        $this->resetValidation();
        $this->passId = $id;
        $this->showPassDeleteModal = true;
    }

    public function deletePass(): void
    {
        abort_if($this->passId === null, 404);
        $pass = $this->passes()->findOrFail($this->passId);

        if (SportsInstallationsPass::where('config_id', $pass->id)->exists()) {
            $this->addError('deletePass', __('sports.pass_has_issued_passes'));

            return;
        }

        $pass->delete();
        $this->showPassDeleteModal = false;
        $this->passId = null;
    }

    public function with(): array
    {
        return [
            'passes' => $this->passes()
                ->with('sports_installations_resources_group')
                ->addSelect(['passes_count' => SportsInstallationsPass::selectRaw('count(*)')->whereColumn('config_id', 'sports_installations_config_passes.id')])
                ->orderByDesc('id')
                ->get(),
            'groups' => SportsInstallationsResourcesGroup::where('installations_id', $this->installationId)->get(),
        ];
    }
}; ?>

<div class="space-y-4">
    <div class="flex justify-end">
        @if (app()->getLocale() === config('app.fallback_locale'))
            <flux:button size="sm" icon="plus" variant="primary" wire:click="openPass">
                {{ __('generic.button_new') }}
            </flux:button>
        @endif
    </div>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('generic.name') }}</flux:table.column>
            <flux:table.column align="center">{{ trans_choice('generic.groups', 1) }}</flux:table.column>
            <flux:table.column align="center">{{ __('generic.amount') }}</flux:table.column>
            <flux:table.column align="center">{{ trans_choice('sports.sessions', 2) }}</flux:table.column>
            <flux:table.column align="center"></flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @forelse ($passes as $pass)
                <flux:table.row :key="$pass->id">
                    <flux:table.cell wire:click="openPass({{ $pass->id }})" class="cursor-pointer">
                        {{ $pass->name }}
                    </flux:table.cell>
                    <flux:table.cell align="center">{{ $pass->sports_installations_resources_group->name }}</flux:table.cell>
                    <flux:table.cell align="center">{{ decimal2string($pass->price, 'euro2') }}</flux:table.cell>
                    <flux:table.cell align="center">{{ $pass->sessions }}</flux:table.cell>
                    <flux:table.cell align="center">
                        @if ($pass->passes_count == 0)
                            <flux:button variant="danger" size="sm" icon="trash" wire:click="confirmPassDelete({{ $pass->id }})"
                                tooltip="{{ __('generic.button_delete') }}" />
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="5" align="center">
                        <flux:badge color="red">{{ __('sports.no_passes') }}</flux:badge>
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    <flux:modal wire:model.self="showPassModal" class="w-[95%]! md:w-auto! md:max-w-[50vw]!">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('sports.edit_pass') }}</flux:heading>
            <form wire:submit="savePass" class="space-y-6">
                <div class="grid gap-4 md:grid-cols-4">
                    <div>
                        <flux:input wire:model="name" label="{{ __('generic.name') }}" />
                        <flux:error name="name" />
                    </div>
                    <div>
                        <flux:select wire:model="groupsId" variant="combobox" label="{{ __('sports.resource_group') }}" placeholder="{{ __('generic.choose') }}">
                            @foreach ($groups as $group)
                                <flux:select.option :value="$group->id" wire:key="group-{{ $group->id }}">{{ $group->name }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="groupsId" />
                    </div>
                    <div>
                        <flux:input wire:model="sessions" label="{{ trans_choice('sports.sessions', 2) }}" class:input="text-right"
                            mask:dynamic="$money($input, ',')" decimals="0"/>
                        <flux:error name="sessions" />
                    </div>
                    <div>
                        <flux:input wire:model="price" label="{{ __('generic.amount') }}" class:input="text-right"
                            mask:dynamic="$money($input, ',')" decimals="2" icon:trailing="euro"/>
                        <flux:error name="price" />
                    </div>
                </div>
                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="save">{{ __('generic.button_save') }}</flux:button>
                </div>
            </form>
        </div>
    </flux:modal>

    <flux:modal wire:model.self="showPassDeleteModal">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <flux:error name="deletePass" />
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="deletePass">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
