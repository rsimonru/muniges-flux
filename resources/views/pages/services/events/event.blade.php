<?php

use App\Models\Select;
use App\Models\ServicesEvent;
use App\Models\ServicesEventsNote;
use Flux\Flux;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Spatie\Image\Image as SpatieImage;

new class extends Component {
    use WithFileUploads;

    public ?int $event_id = null;
    public bool $isEditing = false;
    public ?ServicesEvent $event = null;
    public bool $showDeleteModal = false;
    public bool $showNoteModal = false;
    public bool $showAssignModal = false;
    public bool $showPhotoModal = false;
    public ?int $photoNoteId = null;

    // Form fields
    public ?int $categories_id = null;
    public ?string $description = null;
    public ?string $address = null;
    public ?string $name = null;
    public ?string $phone = null;
    public ?string $email = null;

    // Initial note fields (only on create)
    public ?string $observations = null;
    public ?UploadedFile $photo = null;
    public ?string $photo_data = null;
    public ?string $photo_type = null;

    protected function rules(): array
    {
        return [
            'categories_id' => ['required', 'integer'],
            'description' => ['required', 'string', 'min:4'],
            'address' => ['required', 'string', 'min:4'],
            'name' => ['required', 'string', 'min:4'],
            'phone' => ['required', 'string', 'min:9'],
            'email' => ['required', 'email:dns'],
            'observations' => ['nullable', 'string', 'min:4'],
            'photo' => ['nullable', 'image', 'max:12288'],
        ];
    }

    public function mount(?int $id = null): void
    {
        $this->event_id = $id;

        if ($this->event_id) {
            $this->isEditing = true;
            $this->event = ServicesEvent::emtGet(model_id: $this->event_id);
            $this->fillFormFromModel();
        } else {
            $this->event = new ServicesEvent();
            if (session('url_type') == 'intranet') {
                $user = Auth::user();
                $this->name = $user->name.' '.($user->surname ?? '');
                $this->email = $user->email;
            } else {
                $this->name = '';
                $this->email = '';
            }
        }
    }

    private function fillFormFromModel(): void
    {
        $this->categories_id = $this->event->categories_id;
        $this->description = $this->event->description;
        $this->address = $this->event->address;
        $this->name = $this->event->name;
        $this->phone = $this->event->phone;
        $this->email = $this->event->email;
        $this->observations = $this->event->services_events_notes?->sortBy('created_at')->first()?->observations;
        if (session('url_type') !== 'intranet') {
            $photo_url = $this->event->services_events_notes?->sortBy('created_at')->first()?->photo;
            if ($photo_url) {
                $this->photo_data = base64_encode(Storage::get($photo_url));
                $this->photo_type = pathinfo($photo_url)['extension'];
            }
        }
    }

    public function with(): array
    {
        return [
            'pageTitle' => $this->event_id ? ($this->event?->description ?? __('generic.new')) : __('generic.new'),
            'breadcrumbs' => [
                ['label' => trans_choice('services.services', 2), 'url' => null],
                ['label' => trans_choice('services.events', 2), 'url' => session('url_type') == 'intranet' ? route('services.events.index') : null],
                ['label' => $this->event_id ? ($this->event?->id ?? $this->event_id) : __('generic.new'), 'url' => null],
            ],
            'categories' => Select::emtGet('services_categories'),
            'notes' => $this->event_id ? $this->event?->services_events_notes : [],
        ];
    }

    public function saveEvent(): void
    {
        $this->validate();
        $validator = Validator::make($this->all(), $this->rules());
        if ($validator->fails()) {
            Flux::toast(variant: 'danger', text: __('generic.form_with_errors'));
            $validator->validate();
        }

        if ($this->isEditing) {
            $this->event = $this->event ?: ServicesEvent::find($this->event_id);
        } else {
            $this->event = new ServicesEvent();
            $this->event->townhalls_id = session('townhall_id');
            $this->event->created_user = Auth::id();
            $this->event->states_id = config('constants.states.open');
        }

        $this->event->categories_id = $this->categories_id;
        $this->event->description = $this->description;
        $this->event->address = $this->address;
        $this->event->name = $this->name;
        $this->event->phone = $this->phone ?? '';
        $this->event->email = $this->email ?? '';
        $this->event->save();

        // Create initial note with observations and photo (only on create)
        if (! $this->isEditing) {
            $note = new ServicesEventsNote();
            $note->created_user = Auth::id();
            $note->events_id = $this->event->id;
            $note->observations = $this->observations ?? '';
            $note->states_id = $this->event->states_id;
            $note->save();

            if ($this->photo) {
                $path = 'aytos/'.$this->event->townhalls_id.'/services/events';
                if (! Storage::exists($path)) {
                    Storage::makeDirectory($path);
                }
                $path = $this->photo->storeAs($path, $this->event->id.'_'.$note->id.'.'.$this->photo->getClientOriginalExtension());
                SpatieImage::load(storage_path('app/private/'.$path))->width(1000)->height(1000)->save();
                $note->photo = $path;
                $note->save();
            }
            $this->dispatch('event-contact-validated', contact: [
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
            ])->self();
        }

        Flux::toast(variant: 'success', text: __('generic.data_saved_successfully'));

        if (! $this->isEditing) {
            $this->redirect(route('services.events.edit', $this->event->id), navigate: true);
        } else {
            $this->dispatch('$refresh');
        }
    }

    public function updatedPhoto(): void
    {
        $this->photo_data = base64_encode($this->photo->getContent());
        $this->photo_type = $this->photo->getClientOriginalExtension();
    }

    public function deleteEvent(): void
    {
        $this->event?->delete();
        Flux::toast(variant: 'danger', text: __('services.event_deleted'));
        $this->redirect(route('services.events.index'), navigate: true);
    }

    #[On('event-modified')]
    public function onEventModified(): void
    {
        $this->event = ServicesEvent::emtGet(model_id: $this->event_id);
        $this->showNoteModal = false;
        $this->showAssignModal = false;
    }

    public function deleteNote(int $noteId): void
    {
        $note = ServicesEventsNote::find($noteId);
        if ($note) {
            $assigned_user_id = $note->assigned_user_id;
            $note->delete();

            if ($assigned_user_id && $assigned_user_id == $this->event->assigned_user_id) {
                $this->event->assigned_user_id = 0;
                $this->event->save();
            }

            $this->event = ServicesEvent::emtGet(model_id: $this->event_id);
            Flux::toast(variant: 'danger', text: __('generic.data_deleted_successfully'));
        }
    }
}; ?>

<section class="flex flex-col w-full h-full">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
            @if(session('url_type') == 'intranet')
            <flux:button size="sm" variant="filled" :href="route('services.events.index')" wire:navigate>
                {{ __('generic.button_cancel') }}
            </flux:button>
            @endif
            @if (session('url_type') == 'intranet' && $event_id)
                <flux:button size="sm" variant="primary" color="sky" icon="user" wire:click="$dispatch('show-assign', {event_id: {{ $event->id }} })">
                    {{ __('services.assign') }}
                </flux:button>
                <flux:button size="sm" variant="danger" icon="trash" x-on:click="$wire.showDeleteModal = true" tooltip="{{ __('generic.button_delete') }}" />
            @endif
            @if (session('url_type') == 'intranet' || empty($event_id))
            <flux:button size="sm" variant="primary" color="blue" icon="save" wire:click="saveEvent">
                {{ __('generic.button_save') }}
            </flux:button>
            @endif
        </x-slot:buttons>

        <div class="flex flex-col gap-4 w-full">
            {{-- Event data card --}}
            <flux:card>
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-2">
                        <flux:select wire:model="categories_id" variant="listbox" :label="trans_choice('services.categories', 1)"
                            placeholder="{{ __('services.choose_category') }}">
                            @foreach ($categories as $option)
                                <flux:select.option :value="$option['value']">{{ $option['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <div class="col-span-12 md:col-span-5">
                        <flux:input wire:model="description" :label="__('generic.description')" />
                    </div>
                    <div class="col-span-12 md:col-span-5">
                        <flux:input wire:model="address" :label="__('generic.address')" />
                    </div>

                    @if (session('url_type') == 'intranet' && $event_id)
                        <div class="col-span-12 md:col-span-3">
                            <flux:input :label="trans_choice('generic.states', 1)" :value="$event?->state?->description" readonly />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <flux:input :label="__('generic.created')" :value="$event?->created_at?->format('d/m/Y H:i')" readonly />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <flux:input :label="__('services.closed_at')" :value="$event?->closed_at?->format('d/m/Y H:i') ?? __('generic.pending')" readonly />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <flux:input :label="__('services.assigned_to')" :value="$event?->assigned_user?->name ?? __('services.unassigned')" readonly />
                        </div>
                    @endif
                </div>


                <div class="grid grid-cols-12 gap-3 mt-4">
                    <div class="col-span-12 md:col-span-6">
                        <flux:textarea wire:model="observations" :label="__('generic.observations')" rows="3" />
                        <flux:error name="observations" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        @if (empty($event_id))
                        <flux:input type="file" wire:model="photo"
                            accept="image/*" :label="__('services.photo')"
                            placeholder="{{ __('services.photo_placeholder') }}" />
                        @endif
                        @if ($photo_data)
                            <div class="mt-2">
                                <img src="data: {{ $photo_type }};base64, {{ $photo_data }}" class="max-w-full h-32 object-cover rounded-lg" />
                            </div>
                        @endif
                    </div>
                </div>

                <flux:heading size="lg" class="mt-4 mb-2 pb-2 border-b text-center">{{ __('generic.contact') }}</flux:heading>
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-4">
                        <flux:input wire:model="name" :label="__('generic.name')" />
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <flux:input wire:model="phone" :label="__('generic.phone')" />
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <flux:input wire:model="email" :label="__('generic.email')" />
                    </div>
                </div>
            </flux:card>

            {{-- Notes table --}}
            @if (session('url_type') == 'intranet' && $event_id)
                <flux:card>
                    <div class="flex items-center justify-between mb-4">
                        <flux:heading size="lg">{{ __('generic.observations') }}</flux:heading>
                        <flux:button size="sm" variant="primary" icon="plus" wire:click="$dispatch('show-note', {event_id: {{ $event->id }} })">
                            {{ __('generic.button_new') }}
                        </flux:button>
                    </div>

                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('generic.date') }}</flux:table.column>
                            <flux:table.column>{{ trans_choice('generic.users', 1) }}</flux:table.column>
                            <flux:table.column>{{ trans_choice('generic.states', 1) }}</flux:table.column>
                            <flux:table.column>{{ __('generic.observations') }}</flux:table.column>
                            <flux:table.column align="center"></flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @forelse ($notes as $note)
                                <flux:table.row :key="$note->id" :class="$note->assigned_user_id ? 'bg-blue-50 dark:bg-blue-950' : ''">
                                    <flux:table.cell class="text-center">{{ $note->created_at?->format('d/m/Y H:i') }}</flux:table.cell>
                                    <flux:table.cell class="text-center">{{ $note->user?->name }}</flux:table.cell>
                                    <flux:table.cell class="text-center">
                                        <flux:badge :color="$note->state?->class === 'success' ? 'green' : ($note->state?->class === 'danger' ? 'red' : 'amber')">
                                            {{ $note->state?->description }}
                                        </flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        @if ($note->assigned_user_id)
                                            <flux:icon.user class="size-4 inline mr-1" />
                                            {{ $note->assigned_user?->name }}
                                        @else
                                            {{ $note->observations }}
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <div class="flex gap-2 justify-center">
                                            @if ($note->photo)
                                                <flux:button size="sm" variant="filled" icon="camera" wire:click="$dispatch('show-photo', {note_id: {{ $note->id }} })" tooltip="{{ __('services.photo') }}" />
                                            @endif
                                            @if ($note->assigned_user_id)
                                                <flux:button size="sm" variant="danger" icon="trash" wire:click="deleteNote({{ $note->id }})" wire:confirm="{{ __('generic.confirm_delete') }}" tooltip="{{ __('generic.button_delete') }}" />
                                            @endif
                                        </div>
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5" class="text-center text-zinc-500">
                                        {{ __('generic.no_records_found') }}
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                </flux:card>
            @endif
        </div>
    </x-document.layout>

    {{-- Delete event modal --}}
    <flux:modal class="md:w-96" wire:model.self="showDeleteModal">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('services.delete_event') }}</flux:heading>
                <flux:text class="mt-2">{{ __('services.delete_event_warning') }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('generic.button_cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="deleteEvent">{{ __('generic.button_accept') }}</flux:button>
            </div>
        </div>
    </flux:modal>

    {{-- Note modal --}}
    @if ($event_id)
        <livewire:pages::services.events.event-note :event_id="$event_id" />
        <livewire:pages::services.events.event-assign :event_id="$event_id" />
        <livewire:pages::services.events.event-photo :note_id="$photoNoteId" />
    @endif
</section>

<x-contact-storage storage-key="services-event-contact"
    event="event-contact-validated"
    payload-key="contact" />
