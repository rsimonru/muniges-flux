<?php

use App\Models\Show;
use App\Models\ShowsEventsSession;
use App\Models\SportsInstallation;
use App\Models\Select;
use App\Models\SportsInstallationsResourcesGroup;
use App\Models\TicketsUsersPermission;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Computed;

new class extends Component
{
    public string $activeTab = '';
    public ?int $groups_id = null;
    public ?int $installations_id = null;
    public ?int $shows_id = null;
    public ?int $events_id = null;
    public ?int $sessions_id = null;

    public function mount()
    {

    }

    public function with(): array
    {
        return [
            'pageTitle' => __('generic.home'),
            'breadcrumbs' => [
                ['label' => __('generic.home'), 'url' => null],
            ],

        ];
    }

    #[Computed]
    public function installationResourcesGroups()
    {
        return Select::emtGet('sports_installations_resources_groups', empty($this->installations_id) ? -1 : $this->installations_id);
    }
    #[Computed]
    public function showsEvents()
    {
        return Select::emtGet('shows_events', empty($this->shows_id) ? -1 : $this->shows_id);
    }
    #[Computed]
    public function eventsSessions()
    {
        return Select::emtGet('events_sessions', empty($this->events_id) ? -1 : $this->events_id);
    }

    public function updated(string $name, $value)
    {
        // dd($name, $value);
        if ($name == 'shows_id') {
            $this->events_id = null;
            $this->sessions_id = null;
        }
        if ($name == 'events_id') {
            $this->sessions_id = null;
        }
        if ($name == 'installations_id') {
            $this->groups_id = null;
        }
    }
    public function render()
    {
        $shows = TicketsUsersPermission::emtGet(0, -1, [], [
            'model' => Show::class,
            'users_id' => Auth::user()->id,
            'townhalls_id' => session('townhall_id'),
            // 'active' => true,
        ], ['show']);
        $installations = TicketsUsersPermission::emtGet(0, -1, [], [
            'model' => SportsInstallation::class,
            'users_id' => Auth::user()->id,
            'townhalls_id' => session('townhall_id'),
            'active' => true,
        ], ['sports_installation']);

        $this->activeTab = ($this->activeTab) ? $this->activeTab : ((length($installations)>0) ? 'installations' : 'shows');
        return $this->view([
            'installations' => $installations,
            'shows' => $shows,
        ]);
    }

    public function selectType($type)
    {
        if ($type == 'group') {
            $this->validate([
                'groups_id' => 'required',
                'installations_id' => 'required',
            ]);
            $this->redirect(route('sports.ticket-chop.scan', ['id' => $this->groups_id, 'type' => $type]), navigate: true);
        }
        if ($type == 'session') {
            $this->validate([
                'events_id' => 'required',
                'sessions_id' => 'required',
                'shows_id' => 'required',
            ]);
            $this->redirect(route('tickets.ticket-chop.scan', ['id' => $this->sessions_id, 'type' => $type]), navigate: true);
        }
    }
}; ?>
<section class="flex h-full w-full flex-col">
    <x-document.layout :title="$pageTitle" :breadcrumbs="$breadcrumbs">
        <x-slot:buttons>
        </x-slot:buttons>
        <div class="flex flex-col gap-4">
            <flux:tab.group class="space-y-6">
                <flux:tabs wire:model="activeTab">
                    @if(count($shows) > 0)
                    <flux:tab name="shows" icon="chat-bubble-left-right">{{ trans_choice('tickets.shows', 2) }}</flux:tab>
                    @endif
                    @if(count($installations) > 0)
                    <flux:tab name="installations" icon="squares-2x2">{{ trans_choice('sports.installations', 2) }}</flux:tab>
                    @endif
                </flux:tabs>
                <flux:tab.panel name="installations" class="pt-1!">
                    <div class="grid gap-3 md:grid-cols-7">
                        <div class="md:col-span-3">
                            <flux:select wire:model.live="installations_id" variant="listbox"
                                :label="trans_choice('sports.resources', 1)" placeholder="{{ __('generic.choose') }}">
                                @foreach ($installations as $installation)
                                    <flux:select.option :value="$installation->sports_installation->id">{{ $installation->sports_installation->name }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="md:col-span-3">
                            <flux:select wire:model.live="groups_id" variant="listbox"
                                :label="trans_choice('sports.resources', 1)" placeholder="{{ __('generic.choose') }}">
                                @foreach ($this->installationResourcesGroups as $group)
                                    <flux:select.option :value="$group['value']">{{ $group['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:field>
                            <flux:label>{{ __('generic.choose') }}</flux:label>
                            <flux:button wire:click="selectType('group')" variant="primary">{{ __('generic.choose') }}</flux:button>
                        </flux:field>
                    </div>
                </flux:tab.panel>
                <flux:tab.panel name="shows" class="pt-1!">
                    <div class="grid gap-3 md:grid-cols-7">
                        <div class="md:col-span-2">
                            <flux:select wire:model.live="shows_id" variant="listbox"
                                :label="trans_choice('tickets.shows', 1)" placeholder="{{ __('generic.choose') }}">
                                @foreach ($shows as $show)
                                    <flux:select.option :value="$show->show->id">{{ $show->show->description }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="md:col-span-2">
                            <flux:select wire:model.live="events_id" variant="listbox"
                                :label="trans_choice('tickets.events', 1)" placeholder="{{ __('generic.choose') }}">
                                @foreach ($this->shows_events as $event)
                                    <flux:select.option :value="$event['value']">{{ $event['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="md:col-span-2">
                            <flux:select wire:model.live="sessions_id" variant="listbox"
                                :label="trans_choice('tickets.sessions', 1)" placeholder="{{ __('generic.choose') }}">
                                @foreach ($this->events_sessions as $session)
                                    <flux:select.option :value="$session['value']">{{ $session['option'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <flux:field>
                            <flux:label>{{ __('generic.choose') }}</flux:label>
                            <flux:button wire:click="selectType('session')" variant="primary">{{ __('generic.choose') }}</flux:button>
                        </flux:field>
                    </div>
                </flux:tab.panel>
            </flux:tab.group>
        </div>
    </x-document.layout>
</section>
