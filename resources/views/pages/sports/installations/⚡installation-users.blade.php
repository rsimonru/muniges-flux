<?php

use App\Models\Select;
use App\Models\SportsInstallation;
use App\Models\TicketsUsersPermission;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public int $installationId;

    #[Locked]
    public ?int $permissionId = null;

    public string $searchUser = '';
    public array $userIds = [];
    public bool $showUsersModal = false;
    public bool $showUserDeleteModal = false;

    public function mount(int $id): void
    {
        $this->installation($id)->firstOrFail();
        $this->installationId = $id;
    }

    private function installation(int $id): Builder
    {
        return SportsInstallation::where('townhalls_id', session('townhall_id'))->whereKey($id);
    }

    private function permissions(): Builder
    {
        $this->installation($this->installationId)->firstOrFail();

        return TicketsUsersPermission::where('model_id', $this->installationId)
            ->where('model', SportsInstallation::class);
    }

    private function availableUsers(): array
    {
        return Select::emtGet('users', $this->permissions()->pluck('users_id')->all());
    }

    public function openUsers(): void
    {
        $this->installation($this->installationId)->firstOrFail();
        abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);

        $this->resetValidation();
        $this->userIds = [];
        $this->showUsersModal = true;
    }

    public function saveUsers(): void
    {
        abort_unless(app()->getLocale() === config('app.fallback_locale'), 403);

        DB::transaction(function (): void {
            $this->installation($this->installationId)->lockForUpdate()->firstOrFail();

            $this->validate([
                'userIds' => ['required', 'array', 'min:1'],
                'userIds.*' => ['required', 'integer', 'distinct', Rule::in(array_column($this->availableUsers(), 'value'))],
            ], [], ['userIds' => trans_choice('generic.users', 2), 'userIds.*' => trans_choice('generic.users', 1)]);

            foreach ($this->userIds as $userId) {
                $permission = new TicketsUsersPermission();
                $permission->model_id = $this->installationId;
                $permission->model = SportsInstallation::class;
                $permission->users_id = $userId;
                $permission->save();
            }
        });

        $this->userIds = [];
        $this->showUsersModal = false;
        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
    }

    public function confirmUserDelete(int $id): void
    {
        $this->permissions()->findOrFail($id);
        $this->permissionId = $id;
        $this->showUserDeleteModal = true;
    }

    public function deleteUser(): void
    {
        abort_if($this->permissionId === null, 404);
        $this->permissions()->findOrFail($this->permissionId)->delete();
        $this->permissionId = null;
        $this->showUserDeleteModal = false;
    }

    public function with(): array
    {
        return [
            'permissions' => $this->permissions()
                ->select('tickets_users_permissions.*', 'u.name as user_name')
                ->join('users as u', 'u.id', '=', 'tickets_users_permissions.users_id')
                ->when($this->searchUser !== '', fn (Builder $query) => $query->where('u.name', 'like', '%'.$this->searchUser.'%'))
                ->orderBy('u.name')
                ->get(),
            'availableUsers' => $this->showUsersModal ? $this->availableUsers() : [],
        ];
    }
}; ?>

<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <flux:input class="w-full! lg:w-1/3!" icon="magnifying-glass" wire:model.live.debounce.500ms="searchUser"
            placeholder="{{ __('generic.name') }}" />
        @if (app()->getLocale() === config('app.fallback_locale'))
            <flux:button size="sm" icon="plus" variant="primary" wire:click="openUsers">
                {{ trans_choice('generic.users', 1) }}
            </flux:button>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-2 lg:grid-cols-3">
        @forelse ($permissions as $permission)
            <div class="flex items-center justify-between gap-2 rounded-lg border p-2" wire:key="permission-{{ $permission->id }}">
                <flux:text>{{ $permission->user_name }}</flux:text>
                <flux:button variant="danger" size="sm" icon="trash" wire:click="confirmUserDelete({{ $permission->id }})"
                    tooltip="{{ __('generic.button_delete') }}" />
            </div>
        @empty
            <flux:badge color="red">{{ __('admin.no_users') }}</flux:badge>
        @endforelse
    </div>

    <flux:modal wire:model.self="showUsersModal" class="w-[95%]! md:w-96!">
        <form wire:submit="saveUsers" class="space-y-6">
            <flux:heading size="lg">{{ trans_choice('generic.users', 2) }}</flux:heading>
            <flux:select wire:model="userIds" variant="listbox" multiple searchable
                label="{{ trans_choice('generic.users', 2) }}" placeholder="{{ __('generic.choose') }}">
                @foreach ($availableUsers as $user)
                    <flux:select.option :value="$user['value']" wire:key="available-user-{{ $user['value'] }}">{{ $user['option'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="userIds" />
            @if ($errors->has('userIds.*'))
                <flux:text class="text-red-600 dark:text-red-400">{{ $errors->first('userIds.*') }}</flux:text>
            @endif
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled">{{ __('generic.button_save') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model.self="showUserDeleteModal">
        <div class="space-y-6">
            <flux:heading size="lg">{{ __('generic.button_delete') }}</flux:heading>
            <flux:text>{{ __('generic.confirm_delete') }}</flux:text>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close><flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button></flux:modal.close>
                <flux:button variant="danger" wire:click="deleteUser">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
