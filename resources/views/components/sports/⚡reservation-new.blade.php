<?php

use App\Classes\PdfDocument;
use App\Classes\PdfFile;
use App\Classes\Redsys;
use App\Models\Select;
use App\Models\SportsInstallationsReservation;
use App\Models\SportsInstallationsPass;
use App\Models\SportsInstallation;
use App\Models\SportsInstallationsConfigPass;
use App\Models\SportsInstallationsResource;
use App\Models\SportsInstallationsResourcesGroup;
use App\Models\SportsInstallationsSchedule;
use App\Models\TownHall;
use App\Notifications\SendSportsIntallationsReservation;
use App\Rules\Words;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\On;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Computed;

new class extends Component
{
    #[Locked]
    public ?int $installation_id = null;
    public ?int $reservation_id = null;

    public ?SportsInstallationsReservation $reservation = null;
    public ?SportsInstallationsPass $pass = null;
    public ?SportsInstallation $installation = null;
    public ?TownHall $townhall = null;

    public string $form_date = '';
    public ?Carbon $date = null;
    public ?int $resource_group_id = null;

    public ?Carbon $sunset = null;
    public ?Carbon $from_hour = null;
    public ?Carbon $to_hour = null;
    public array$selected_slots = [];
    public array $time_slots = [];
    public ?SportsInstallationsResourcesGroup $resource_group = null;
    public Collection $group_resources;
    public Collection $groups;
    public Collection $schedules;
    public Collection $reservations;
    public ?string $active_tab;

    public bool $allow_reservation = false;
    public string $rent_type = 'rented';
    public bool $rented = false;
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $vat = '';
    public int $tickets = 0;
    public int $tickets2 = 0;
    public ?int $config_id = null;
    public ?Carbon $from_date = null;
    public ?Carbon $to_date = null;
    public string $origin = '';
    public ?int $origin_reservations_id = null;
    public bool $use_price2 = false;


    public function mount(): void
    {
        $this->townhall = TownHall::find(session('townhall_id'));

        $this->form_date = empty($this->form_date) ? Carbon::today()->format('Y-m-d') : $this->form_date;
        $this->date = Carbon::parse($this->form_date);

        $sun_info = date_sun_info($this->date->format('U'), $this->townhall->lat, $this->townhall->lng);
        $this->sunset = Carbon::createFromTimestamp($sun_info['civil_twilight_end'])->startOfHour();
        $this->installation = SportsInstallation::emtGet($this->installation_id);

        if (!empty($this->reservation_id)) {
            $this->reservation = SportsInstallationsReservation::emtGet(
                model_id: $this->reservation_id,
                with: ['sports_installations_resource.sports_installations_resources_group.sports_installation'],
            );
            $this->resource_group_id = $this->reservation->sports_installations_resource->groups_id;
        }
        $this->loadData();

    }

    #[Computed]
    public function installationResourcesGroups()
    {
        return Select::emtGet('sports_installations_resources_groups', empty($this->installation_id) ? -1 : $this->installation_id);
    }
    public function toggleSlot(string $key)
    {
        $updated=false;
        if (empty($this->selected_slots)) {
            $this->selected_slots[$key] = $key;
            $updated=true;
        } elseif (isset($this->selected_slots[$key]) && (array_key_first($this->selected_slots)==$key || array_key_last($this->selected_slots)==$key)) {
            unset($this->selected_slots[$key]);
            $updated=true;
        } elseif (!isset($this->selected_slots[$key])
                && ($this->time_slots[$key]['id'] == $this->time_slots[array_key_first($this->selected_slots)]['id']-1 || $this->time_slots[$key]['id'] == $this->time_slots[array_key_last($this->selected_slots)]['id']+1)
                && length($this->selected_slots)<$this->resource_group->max_slot) {
            $this->selected_slots[$key] = $key;
            $updated=true;
        }
        if ($updated) {
            ksort($this->selected_slots);
            if (length($this->selected_slots)>0) {
                if ($this->time_slots[array_key_first($this->selected_slots)]['from_hour'] instanceof Carbon) {
                    $this->from_hour = $this->time_slots[array_key_first($this->selected_slots)]['from_hour']->clone();
                    $this->to_hour = $this->time_slots[array_key_last($this->selected_slots)]['to_hour']->clone();
                } else {
                    $this->from_hour = Carbon::parse($this->time_slots[array_key_first($this->selected_slots)]['from_hour'])->setTimezone(config('app.timezone'));
                    $this->to_hour = Carbon::parse($this->time_slots[array_key_last($this->selected_slots)]['to_hour'])->setTimezone(config('app.timezone'));
                }
            } else {
                $this->from_hour = null;
                $this->to_hour = null;
            }

            $this->updateSlots();
        }
    }
    public function getScheduleForSlot(Carbon $hour, Collection $schedules)
    {
        $result = false;
        foreach ($schedules as $schedule) {
            $from_hour = $schedule->from_hour->hour*100+$schedule->from_hour->minute;
            $to_hour = $schedule->to_hour->hour*100+$schedule->to_hour->minute;
            $to_hour--;
            $dec_hour = $hour->hour*100+$hour->minute;
            if ($from_hour<=$dec_hour && $dec_hour<=$to_hour) {
                $result=true;
            }
        }
        return $result;
    }
    public function updated(string $name, $value)
    {
        if ($name=='form_date' || $name=='resource_group_id') {
            $this->selected_slots = [];
            $this->date = Carbon::parse($this->form_date);
            $sun_info = date_sun_info($this->date->format('U'), $this->townhall->lat, $this->townhall->lng);
            $this->sunset = Carbon::createFromTimestamp($sun_info['civil_twilight_end'])->startOfHour();
            $this->loadData();
        }
    }
    public function loadData()
    {
        $this->groups = SportsInstallationsResourcesGroup::emtGetAvailable(['sports_installations_resources_groups.name->'.app()->getLocale() => 'asc'],[
            'installations_id' => $this->installation_id,
            'day' => $this->date,
        ]);
        if ($this->resource_group_id) {
            $this->resource_group = SportsInstallationsResourcesGroup::emtGet((($this->resource_group_id) ? $this->resource_group_id : -1),-1,[],[
                'active' => true,
                'rented' => 1,
            ]);
        } else {
            $this->resource_group = null;
        }
        $this->group_resources = SportsInstallationsResource::emtGetAvailable([],[
            'groups_id' => ($this->resource_group_id) ? $this->resource_group_id : -1,
            'rented' => 1,
            'day' => $this->date,
        ]);
        $this->schedules = SportsInstallationsSchedule::emtGetAvailable(['from_hour' => 'asc'],[
            'installations_id' => $this->installation_id,
            'groups_id' => ($this->resource_group) ? $this->resource_group->id:-1,
            'day' => $this->date,
        ]);
        $this->reservations = SportsInstallationsReservation::emtGet(0,-1,['from_date' => 'asc'],[
            'groups_id' => ($this->resource_group) ? $this->resource_group->id:-1,
            'day' => $this->date,
            'states_ids' => [config('constants.states.pending'), config('constants.states.rented'), config('constants.states.reserved')],
        ]);

        $this->time_slots = [];
        $resources = (length($this->group_resources)>0) ? array_keys($this->group_resources->toArray()):[];
        $resources_count = length($this->group_resources);
        if ($this->resource_group && $this->resource_group->slot>0) {
            $date = $this->date->clone()->startOfDay();
            $date_end = $date->clone()->endOfDay();
            $today = Carbon::now();
            $id = 1;
            while ($date < $date_end) {
                $schedule = $this->getScheduleForSlot($date, $this->schedules);
                $slots_key = $date->format('H:i');
                $this->time_slots[$slots_key] = [
                    'id' => $id,
                    'selected' => (in_array($slots_key, $this->selected_slots)) ? true:false,
                    'reservations' => 0,
                    'resources' => $resources,
                    'resources_count' => $resources_count,
                    'from_hour' => $date->clone(),
                    'schedule' => ($date->format("Ymd")==$today->format("Ymd") && $date<$today) ? false : $schedule,
                    'light' => ($date>=$this->sunset) ? true : false,
                ];
                if ($this->resource_group->slot == 30)
                    $date = $date->addMinutes(30);
                else {
                    $date = $date->addHour();
                }
                $this->time_slots[$slots_key]['to_hour'] = $date->clone()->addMinutes(-1);
                $id++;
            }
            // dd($this->time_slots, $this->reservations);
            foreach($this->reservations as $key => $reservation) {
                $res_date = $reservation->from_date->clone();
                while ($res_date < $reservation->to_date) {
                    $this->time_slots[$reservation->from_date->format('H:i')]['reservations']++;
                    if (in_array($reservation->resources_id, $this->time_slots[$res_date->format('H:i')]['resources'])) {
                        $this->time_slots[$res_date->format('H:i')]['resources_count']--;
                        $this->time_slots[$res_date->format('H:i')]['resources_count'] = ($this->time_slots[$res_date->format('H:i')]['resources_count'] < 0) ? 0 : $this->time_slots[$res_date->format('H:i')]['resources_count'];
                    }
                    $res_date = ($this->resource_group->slot == 30) ? $res_date->addMinutes(30) : $res_date->addHour();
                }
            }
            // dd($this->time_slots);
        }
    }
    public function updateSlots()
    {
        foreach($this->time_slots as $key => $slot) {
            $this->time_slots[$key]['selected'] = (in_array($key, $this->selected_slots)) ? true:false;
        }
    }
    protected function rules()
    {
        return [
            'resource_group_id' => 'required',
            'form_date' => 'required|after_or_equal:today|date_format:Y-m-d',
            'vat' => 'required|spanish_tax_number',
            'name' => ['required', 'min:4', new Words],
            'phone' => 'required|min:9',
            'email' => 'required|email:rfc,dns',
            'rent_type' => 'sometimes|in:rented,reserved',
            'tickets' => '',
            'tickets2' => '',
            'config_id' => '',
        ];
    }
    public function saveReservation()
    {
        // dd($this);
        $this->resetErrorBag();
        $this->validate();

        if (length($this->selected_slots)==0 && $this->resource_group->slot > 0) {
            if ($this->resource_group->min_slot==$this->resource_group->max_slot) {
                $this->addError('selected_slots', trans_choice('sports.choose_slots',$this->resource_group->min_slot,['slots' => $this->resource_group->min_slot]));
            } else {
                $this->addError('selected_slots', __('sports.choose_slots_between',['min_slot' => $this->resource_group->min_slot, 'max_slot' => $this->resource_group->max_slot]));
            }
            return false;
        } else {
            if ($this->resource_group->slot < 0 && $this->tickets + $this->tickets2 == 0) {
                $this->addError('tickets', __('sports.choose_tickets'));
                $this->addError('tickets2', __('sports.choose_tickets'));
                return false;
            }
        }
        $this->dispatch('reservation-contact-validated', contact: [
            'name' => $this->name,
            'email' => $this->email,
            'vat' => $this->vat,
            'phone' => $this->phone,
        ])->self();

        $amount = 0;
        $reservation = new SportsInstallationsReservation();

        $reservation->name = $this->name;
        $reservation->phone = $this->phone;
        $reservation->email = $this->email;
        $reservation->vat = $this->vat;
        $reservation->from_date = ($this->from_hour) ? $this->from_hour->clone() : $this->date->clone()->setTimezone(config('app.timezone'));
        $reservation->to_date = ($this->to_hour) ? $this->to_hour->clone() : $this->date->endOfDay()->clone()->setTimezone(config('app.timezone'));
        $reservation->origin = session('url_type');
        $reservation->origin_reservations_id = 0;
        $reservation->rented = $this->rent_type == 'rented' ? true : false;
        if ($this->resource_group->slot < 0) {
            $reservation->tickets = (empty( $this->tickets)) ? 0 : $this->tickets;
            $reservation->tickets2 = (empty( $this->tickets2)) ? 0 : $this->tickets2;
            $amount = $this->resource_group->price * $reservation->tickets + $this->resource_group->price2 * $reservation->tickets2;
            $reservation->use_price2 = 0;
        } else {
            $reservation->tickets = 1;
            $reservation->tickets2 = 0;
            foreach ($this->selected_slots as $slot) {
                $amount += ($this->time_slots[$slot]['light']) ? $this->resource_group->price2 : $this->resource_group->price;
            }
            $reservation->use_price2 = 0;
        }
        if (session('url_type') == 'intranet') {
            $reservation->states_id = ($reservation->rented) ? config('constants.states.pending') : config('constants.states.reserved');
            if ($reservation->states_id == config('constants.states.pending') && $reservation->from_date > Carbon::now()->addHours(2)) {
                $reservation->expiration_date = $reservation->from_date->clone()->subHour();
            } else {
                $reservation->expiration_date = Carbon::now()->addMinutes(30);
            }
        } else {
            $reservation->states_id = ($amount > 0) ? config('constants.states.pending') : config('constants.states.rented');
            $reservation->expiration_date = Carbon::now()->addMinutes(15);
        }
        $reservation_id = $reservation->save([
            'groups_id' => $this->resource_group->id,
            'amount' => $amount,
        ]);
        if ($reservation_id > 0) {
            if ($amount == 0) {
                $pdf = new PdfDocument();
                $data = $pdf->generateSportsInstallationsReservation($reservation_id);

                Notification::route('mail', $reservation->email)
                    ->notify(new SendSportsIntallationsReservation(
                        reservation: $reservation,
                        townhall: $this->townhall,
                        files: [$data]
                    ));
            }
            $this->reservation = $reservation;
            $this->dispatch('updated-date', date: $this->date->format('Y-m-d'));
        } else {
            if ($reservation_id == -1) {
                Flux::toast(variant: 'error', text: __('sports.no_resources'));
            } else if($reservation_id == -2) {
                Flux::toast(variant: 'error', text: __('sports.max_capacity_reached'));
            } else if($reservation_id == -3) {
                Flux::toast(variant: 'error', text: __('sports.max_tickets_reached'));
            }
        }
        //$this->closeModal();
    }
    public function savePass()
    {
        $this->validate();

        if (empty($this->pass->config_id)) {
            $this->addError('pass.config_id', __('sports.choose_pass'));
            return false;
        }

        $amount = 0;
        $this->pass->name = $this->reservation->name;
        $this->pass->vat = $this->reservation->vat;
        $this->pass->phone = $this->reservation->phone;
        $this->pass->email = $this->reservation->email;
        $this->pass->from_date = today()->startOfDay();
        $this->pass->to_date = today()->endOfDay();
        $this->pass->origin = session('url_type');
        $pass_config = SportsInstallationsConfigPass::emtGet($this->pass->config_id);
        $amount = $pass_config->price;
        $this->pass->tickets = $pass_config->sessions;
        $this->pass->states_id = ($amount>0) ? config('states.pending') : config('states.rented');
        $this->pass->expiration_date = Carbon::now()->addMinutes(15);
        $this->pass->save(['amount' => $amount]);
        if ($this->pass->id>0) {
            if ($amount == 0) {
                $pdf = new PdfDocument();
                $result = $pdf->generateSportsInstallationsPass($this->pass->id);
                $tmp_path = tempnam(sys_get_temp_dir(), 'PDF');
                file_put_contents($tmp_path, $result['content']);
                $file = new UploadedFile($tmp_path, $result['filename']);
                // Send the PDF as an attachment via Panel
                unlink($tmp_path);
            }
            $this->emit('reservationsModified', $this->installations_id, $this->date);
        }
    }
    public function confirmPayment()
    {
        if ($this->pass->id>0) {
            $this->pass->states_id = config('states.rented');
            $this->pass->save();
            $pdf = new PdfDocument();
            $result = $pdf->generateSportsInstallationsPass($this->pass->id);
            $tmp_path = tempnam(sys_get_temp_dir(), 'PDF');
            file_put_contents($tmp_path, $result['content']);
            $file = new UploadedFile($tmp_path, $result['filename']);
            // Send the PDF as an attachment via Panel
            unlink($tmp_path);
            return redirect()->to(emt_signedRoute('sports.passes.id', ['passes_id' => $this->pass->id, 'token' => $this->pass->token]));
        }
    }
    public function render()
    {
        $button_payment = null;
        if (session('url_type') != 'intranet') {
            if ($this->reservation && $this->reservation->treasury_billing_code && $this->reservation->treasury_billing_code->states_id==config('constants.states.pending')) {
                $button_payment = Redsys::getForm($this->townhall,
                    $this->reservation->treasury_billing_code->code,
                    $this->reservation->treasury_billing_code->amount,
                    emt_signedRoute('sports.reservation.id', ['reservation_id' => $this->reservation->id, 'token' => $this->reservation->token],),
                    'SportsInstallationsReservation',
                    $this->reservation->id
                );
            } elseif ($this->pass && $this->pass->treasury_billing_code && $this->pass->treasury_billing_code->states_id==config('constants.states.pending')) {
                $button_payment = Redsys::getForm($this->townhall,
                    $this->pass->treasury_billing_code->code,
                    $this->pass->treasury_billing_code->amount,
                    emt_signedRoute('sports.passes.id', ['passes_id' => $this->pass->id, 'token' => $this->pass->token],),
                    'SportsInstallationsPass',
                    $this->pass->id
                );
            }
        }
        return $this->view([
            'button_payment' => $button_payment,
        ]);
    }
};
?>

<div {{ $attributes->merge(['class' => 'flex w-full min-h-0 flex-1 flex-col']) }}>
    <div class="w-full">
        @if($reservation && $reservation->id > 0)
            <div class="grid gap-3 md:grid-cols-6 mt-4">
                <div class="md:col-span-2">
                    <flux:input label="{{ __('generic.name_surname') }}" readonly wire:model="name"></flux:input>
                </div>
                <flux:input label="{{ __('sports.vat') }}" readonly  wire:model="vat"></flux:input>
                <flux:input label="{{ __('generic.phone') }}" readonly  wire:model="phone"></flux:input>
                <div class="md:col-span-2">
                    <flux:input label="{{ __('generic.email') }}" readonly  wire:model="email"></flux:input>
                </div>
            </div>

            <div class="grid gap-3 md:grid-cols-3 mt-4">
                @if($resource_group->slot < 0)
                    <flux:field>
                        <flux:label>{{ trans_choice('sports.resources', 1) }}</flux:label>
                        <flux:text class="text-input">
                            {{ $reservation->sports_installations_resource->sports_installations_resources_group->name.' - '.__('sports.tickets').': '.$reservation->tickets.' - '.__('sports.reduced_tickets').': '.$reservation->tickets2 }}
                        </flux:text>
                    </flux:field>
                @else
                    <flux:field>
                        <flux:label>{{ trans_choice('sports.resources', 1) }}</flux:label>
                        <flux:text class="text-input">
                            {{ $reservation->sports_installations_resource->sports_installations_resources_group->name.' - '.$reservation->sports_installations_resource->name }}
                        </flux:text>
                    </flux:field>
                @endif
                <flux:field>
                    <flux:label>{{ __('sports.reservation_date') }}</flux:label>
                    <flux:text class="text-input"> {{ $reservation->from_date->format(config('locale.languages.'.app()->getLocale().'.5').' H:i').' - '.$reservation->to_date->format('H:i') }}</flux:text>
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('generic.amount') }}</flux:label>
                    <flux:text class="text-input"> {{ (($reservation->treasury_billing_code) ? decimal2string($reservation->treasury_billing_code->amount):0).'€' }}</flux:text>
                </flux:field>
            </div>

            @if($reservation->states_id==config('constants.states.pending'))
                <div class="flex lg:flex-nowrap flex-wrap w-full mt-2">
                    <h4 class="w-full mb-1 text-center">{{ __('sports.locked_reservation').' '.$reservation->expiration_date->format(config('locale.languages.'.app()->getLocale().'.5').' H:i') }}</h4>
                </div>
            @endif
            <div class="flex flex-row w-full mt-2 mb-1 justify-end">
                @if($reservation->id>0 && session('url_type') != 'intranet' && $reservation->treasury_billing_code && $reservation->treasury_billing_code->state->code == 'pending')
                    <flux:button size="sm" variant="primary" icon="credit-card" class="cursor-pointer">
                    {!! $button_payment !!}
                    </flux:button>
                @endif
                @if($reservation->states_id==config('constants.states.rented'))
                    @php
                        $target = (session('url_type') == 'app') ? "_self":"_blank"
                    @endphp
                    <flux:button size="sm" variant="primary" icon="file-pdf"
                        target="{{ $target }}"
                        href="{{ emt_signedRoute('general.pdf-download', ['model' => 'SportsInstallationsReservation', 'model_id' => $reservation->id]) }}">
                        {{ __('sports.button_voucher') }}
                    </flux:button>
                @endif
                @if($reservation->states_id==config('constants.states.cancelled'))
                    <h4 class="w-full text-red-600 text-center">{{ __('sports.cancelled_reservation') }}</h4>
                @endif
            </div>
        @else
            @if($date >= \Carbon\Carbon::today() && length($groups)>0)
                <div class="grid gap-3 md:grid-cols-6">
                    <flux:date-picker wire:model.live="form_date" label="{{ __('sports.reservation_date') }}" :locale="app()->getLocale()" start-day="1" error="form_date" />

                    <div class="md:col-span-3">
                        <flux:select wire:model.live="resource_group_id" variant="listbox"
                            :label="trans_choice('sports.resources', 1)" placeholder="{{ __('generic.choose') }}">

                            @foreach ($this->installationResourcesGroups as $group)
                                <flux:select.option :value="$group['value']">{{ $group['option'] }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    @if($allow_reservation)
                        <flux:radio.group wire:model="rent_type" variant="segmented" label="{{ __('sports.rent_type') }}">
                            <flux:radio value="rented" label="{{ __('sports.rent') }}" checked />
                            <flux:radio value="reserved" label="{{ __('sports.reserve') }}" />
                        </flux:radio.group>
                    @endif
                </div>
                @if($resource_group_id)
                    <div class="grid gap-3 md:grid-cols-6 mt-4">
                        <div class="md:col-span-2">
                            <flux:input wire:model="name" label="{{ __('generic.name') }}" error="name" />
                        </div>
                        <flux:input wire:model="phone" label="{{ __('generic.phone') }}" error="phone" />
                        <flux:input wire:model="vat" label="{{ __('sports.vat') }}" error="vat" />
                        <div class="md:col-span-2">
                            <flux:input wire:model="email" label="{{ __('generic.email') }}" error="email" />
                        </div>
                    </div>
                    <div class="flex flex-wrap w-full mt-1">
                        @if ($resource_group->slot < 0)
                            <span class="text-sm w-full text-center">{{ __('sports.ticket_price').': '.decimal2string($resource_group->price).'€. '.__('sports.reduced_price').': '.decimal2string($resource_group->price2).'€' }}</span>
                        @else
                            <span class="text-sm w-full text-center">(*){{ __('sports.slot_price').': '.decimal2string($resource_group->price).'€. '.__('sports.light_price').': '.decimal2string($resource_group->price2).'€' }}</span>
                            @if ($resource_group->min_slot==$resource_group->max_slot)
                                <span class="text-sm w-full text-center">{{ trans_choice('sports.choose_slots',$resource_group->min_slot,['slots' => $resource_group->min_slot]) }}</span>
                            @else
                                <span class="text-sm w-full text-center">{{ __('sports.choose_slots_between',['min_slot' => $resource_group->min_slot, 'max_slot' => $resource_group->max_slot]) }}</span>
                            @endif
                        @endif
                    </div>
                    @if ($resource_group->slot < 0)
                        <div class="grid gap-4 grid-cols-4 mt-4">
                            <flux:select wire:model="tickets" variant="combobox" :label="__('sports.tickets')" placeholder="{{ __('generic.choose') }}">
                                @for ($i = 1; $i <= $resource_group->max_tickets; $i++)
                                    <flux:select.option :value="$i">{{ $i }}</flux:select.option>
                                @endfor
                            </flux:select>
                            <flux:select wire:model="tickets2" variant="combobox" :label="__('sports.reduced_tickets')" placeholder="{{ __('generic.choose') }}">
                                @for ($i = 1; $i <= $resource_group->max_tickets; $i++)
                                    <flux:select.option :value="$i">{{ $i }}</flux:select.option>
                                @endfor
                            </flux:select>
                        </div>
                    @else
                        <div class="grid gap-1 grid-cols-4 mt-4">
                            @foreach ($time_slots as $key => $slot)
                                @if($slot['schedule'] && $slot['resources_count'] > 0)
                                <div  wire:click="toggleSlot('{{ $key }}')"
                                    class="grid grid-cols-1 p-1 rounded-md items-center justify-center
                                        {{ ($slot['schedule']) ? (($slot['selected'])?' bg-blue-300 dark:bg-blue-700':'bg-green-300 dark:bg-green-700'):'bg-zinc-400' }}">
                                    <flux:text class="md:text-sm text-xs text-center">{{ $key }}h</flux:text>
                                    <div class="flex w-full justify-center">
                                        <flux:badge rounded variant="solid" color="teal" size="sm" class="justify-center mb-1 max-w-20">
                                            {{ trans_choice('sports.free',$slot['resources_count'],['resources' => $slot['resources_count']]) }}
                                        </flux:badge>
                                    </div>
                                    @if($slot['light'])
                                        <div class="flex w-full justify-center">
                                            <flux:badge icon='light-bulb' rounded size="sm" class="justify-center max-w-14">Luz</flux:badge>
                                        </div>
                                    @endif
                                </div>
                                @else
                                <div class="grid grid-cols-1 p-1 rounded-md items-center justify-center bg-zinc-400">
                                    <flux:text class="md:text-sm text-xs text-center">{{ $key }}h</flux:text>
                                    @if ($slot['schedule'])
                                        <flux:badge rounded variant="solid" color="teal" size="sm" class="justify-center mb-1">
                                            {{ trans_choice('sports.free',$slot['resources_count'],['resources' => $slot['resources_count']]) }}
                                        </flux:badge>
                                    @endif
                                </div>
                                @endif
                            @endforeach
                        </div>
                        @error('selected_slots')
                            <div class="flex flex-wrap text-base w-full justify-center">
                                <flux:text color="red" class="block mt-2 invalid-feedback">{{ $message }}</flux:text>
                            </div>
                        @enderror
                    @endif
                    <div class="flex flex-wrap w-full mt-2 justify-end">
                        <flux:button wire:click="saveReservation">
                            <span class="ml-2">{{ __('sports.button_reserve') }}</span>
                        </flux:button>
                    </div>
                @endif
            @else
                <flux:heading size="lg">{{ __('generic.warning') }}</flux:heading>
                <flux:separator class="my-2" />
                <div class="flex flex-col justify-center items-center">
                    @if(length($groups)==0)
                        <flux:badge color="red">{{ __('sports.not_available') }}</flux:badge>
                    @else
                        <flux:heading size="sm" class="text-center text-red-500">{{ __('sports.no_reservations_available') }}</flux:heading>
                    @endif
                </div>
            @endif
        @endif
    </div>
</div>

<script>
    const storageKey = 'sports-reservation-contact';

    try {
        const contact = JSON.parse(localStorage.getItem(storageKey));

        if (contact && typeof contact === 'object') {
            for (const field of ['name', 'email', 'vat', 'phone']) {
                if (typeof contact[field] === 'string' && ! $wire[field]) {
                    $wire[field] = contact[field];
                }
            }
        }
    } catch (error) {
        console.error('Unable to restore reservation contact details from local storage.', error);
    }

    $wire.$on('reservation-contact-validated', ({ contact }) => {
        console.log('Reservation contact validated:', contact);
        try {
            localStorage.setItem(storageKey, JSON.stringify(contact));
        } catch (error) {
            console.error('Unable to save reservation contact details to local storage.', error);
        }
    });
</script>
