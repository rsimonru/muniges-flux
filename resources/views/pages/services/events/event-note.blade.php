<?php

use App\Models\Select;
use App\Models\ServicesEvent;
use App\Models\ServicesEventsNote;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    use WithFileUploads;

    public ?int $event_id = null;
    public ?ServicesEvent $event = null;
    public ?int $states_id = null;
    public ?string $observations = null;
    public $photo = null;

    protected function rules(): array
    {
        return [
            'states_id' => ['required', 'integer'],
            'observations' => ['nullable', 'string', 'min:4'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function mount(?int $event_id = null): void
    {
        $this->event_id = $event_id;
    }

    #[On('show-note', 'showNoteModal')]
    public function showNoteModal(): void
    {
        if ($this->event_id) {
            $this->event = ServicesEvent::emtGet(model_id: $this->event_id);
            $this->states_id = $this->event->states_id;
            $this->observations = null;
            $this->photo = null;
            $this->modal('note-edit')->show();
        }
    }

    public function with(): array
    {
        return [
            'states' => Select::emtGet('states', ServicesEvent::class),
        ];
    }

    public function saveNote(): void
    {
        $this->validate();

        $note = new ServicesEventsNote();
        $note->created_user = Auth::id();
        $note->events_id = $this->event->id;
        $note->observations = $this->observations ?? '';
        $note->states_id = $this->states_id;
        $note->save();

        if ($this->photo) {
            $path = 'aytos/'.$this->event->townhalls_id.'/services/events';
            if (! Storage::exists($path)) {
                Storage::makeDirectory($path);
            }
            $path = $this->photo->storeAs($path, $this->event->id.'_'.$note->id.'.'.$this->photo->getClientOriginalExtension());
            $note->photo = $path;
            $note->save();
        }

        if ($this->event->states_id != $this->states_id) {
            if ($this->states_id == config('constants.states.closed')) {
                $this->event->closed_at = now();
            }
            $this->event->states_id = $this->states_id;
            $this->event->save();
        }

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));
        $this->dispatch('event-modified');
        $this->modal('note-edit')->close();
    }
}; ?>

<flux:modal name="note-edit" class="md:w-lg">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('generic.observations') }}</flux:heading>
        </div>

        <flux:select wire:model="states_id" variant="listbox" :label="trans_choice('generic.states', 1)" placeholder="{{ __('generic.choose') }}">
            @foreach ($states as $option)
                <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:error name="states_id" />

        <flux:textarea wire:model="observations" :label="__('generic.observations')" rows="4" />
        <flux:error name="observations" />

        <flux:input type="file" wire:model="photo" :label="__('services.photo')" accept="image/*" />
        <flux:error name="photo" />

        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
            </flux:modal.close>
            <flux:button variant="primary" wire:click="saveNote">{{ __('generic.button_save') }}</flux:button>
        </div>
    </div>
</flux:modal>
