<?php

use App\Models\Select;
use App\Models\ServicesEvent;
use App\Models\ServicesEventsNote;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component {
    public ?int $event_id = null;
    public ?ServicesEvent $event = null;
    public ?int $assigned_user_id = null;

    protected function rules(): array
    {
        return [
            'assigned_user_id' => ['required', 'integer'],
        ];
    }

    public function mount(?int $event_id = null): void
    {
        $this->event_id = $event_id;
    }

    #[On('show-assign', 'showAssignModal')]
    public function showAssignModal(): void
    {
        if ($this->event_id) {
            $this->event = ServicesEvent::emtGet(model_id: $this->event_id);
            $this->assigned_user_id = $this->event->assigned_user_id ?: null;
            $this->modal('assign-edit')->show();
        }
    }

    public function with(): array
    {
        return [
            'users' => Select::emtGet('users'),
        ];
    }

    public function assignEvent(): void
    {
        $this->validate();

        $this->event->assigned_user_id = $this->assigned_user_id;
        $this->event->save();

        $user = User::find($this->assigned_user_id);

        $note = new ServicesEventsNote();
        $note->events_id = $this->event->id;
        $note->states_id = $this->event->states_id;
        $note->observations = '==>> '.$user?->name;
        $note->photo = '';
        $note->created_user = Auth::id();
        $note->assigned_user_id = $this->assigned_user_id;
        $note->save();

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->dispatch('event-modified');
        $this->modal('assign-edit')->close();
    }
}; ?>

<flux:modal name="assign-edit" class="md:w-lg">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('services.assign_to') }}</flux:heading>
        </div>

        <flux:select wire:model="assigned_user_id" variant="listbox" :label="__('services.assigned_to')" searchable
            placeholder="{{ __('generic.choose') }}">
            @foreach ($users as $option)
                <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:error name="assigned_user_id" />

        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button variant="primary" wire:click="assignEvent">{{ __('generic.button_accept') }}</flux:button>
        </div>
    </div>
</flux:modal>
