<?php

use App\Models\ServicesEventsNote;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component {
    public ?int $note_id = null;
    public bool $showModal = false;
    public ?string $photo = null;
    public ?string $type = null;

    public function mount(?int $note_id = null): void
    {
        $this->note_id = $note_id;
    }

    #[On('show-photo', 'showPhotoModal')]
    public function showPhotoModal(int $note_id): void
    {
        $this->note_id = $note_id;
        if ($this->note_id) {
            $note = ServicesEventsNote::find($this->note_id);
            if ($note && $note->photo && Storage::exists($note->photo)) {
                $this->photo = base64_encode(Storage::get($note->photo));
                $this->type = pathinfo($note->photo)['extension'];
            } else {
                $this->photo = null;
                $this->type = null;
            }
            $this->modal('show-photo')->show();
        }
    }
}; ?>

<flux:modal name="show-photo" class="w-[95%]! md:w-auto! md:max-w-[65vw]! p-4!">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('services.photo') }}</flux:heading>
        </div>

        @if ($photo)
            <div class="flex justify-center">
                <img src="data: {{ $type }};base64, {{ $photo }}" class="max-w-full max-h-[80vh] rounded-lg" alt="{{ __('services.photo') }}" />
            </div>
        @else
            <div class="flex flex-col items-center gap-2 py-8">
                <flux:icon.camera class="size-12 text-zinc-400" variant="outline" />
                <p class="text-sm text-zinc-500">{{ __('generic.no_records_found') }}</p>
            </div>
        @endif

        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
            </flux:modal.close>
        </div>
    </div>
</flux:modal>
