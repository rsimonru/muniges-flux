<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

class ReservationsCalendarPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'app.fallback_locale' => 'es',
        ]);
        DB::purge('sqlite');

        Schema::create('sports_installations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('townhalls_id');
            $table->json('name');
        });
        Schema::create('sports_installations_resources_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installations_id');
            $table->json('name');
        });
        Schema::create('sports_installations_resources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('groups_id');
            $table->json('name');
        });
        Schema::create('sports_installations_reservations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resources_id');
            $table->dateTime('from_date');
            $table->dateTime('to_date');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('states_id');
        });
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->json('description')->nullable();
        });

        app()->setLocale('es');
        session(['townhall_id' => 1]);
    }

    public function test_calendar_shows_only_visible_states_of_the_selected_installation(): void
    {
        $this->installation(1, 1, 'Pabellón');
        $this->installation(2, 1, 'Piscina');
        $this->installation(3, 2, 'Otro ayuntamiento');
        $this->reservation(1, 1, 'Reserva pabellón', 'pending');
        $this->reservation(2, 1, 'Reserva cancelada', 'cancelled');
        $this->reservation(3, 2, 'Reserva piscina', 'reserved');
        $this->reservation(4, 3, 'Reserva ajena', 'reserved');

        $component = Livewire::test('pages::sports.reservations.index')
            ->assertSet('installationId', 1);

        $this->assertSame([1, 2], $component->instance()->installations()->pluck('id')->all());

        $this->assertSame(['Reserva pabellón · Pista 1'], array_column($component->instance()->events(), 'title'));

        $component->set('installationId', 2);

        $this->assertSame(['Reserva piscina · Pista 1'], array_column($component->instance()->events(), 'title'));
    }

    public function test_event_click_opens_detail_only_for_reservations_of_the_selected_installation(): void
    {
        $this->installation(1, 1, 'Pabellón');
        $this->installation(2, 1, 'Piscina');
        $this->reservation(1, 1, 'Reserva pabellón', 'pending');
        $this->reservation(2, 2, 'Reserva piscina', 'reserved');

        Livewire::test('pages::sports.reservations.index')
            ->call('showReservation', ['id' => 2])
            ->assertSet('showDetailModal', false)
            ->call('showReservation', ['id' => 1])
            ->assertSet('showDetailModal', true)
            ->assertSee('Reserva pabellón');
    }

    public function test_reservation_detail_can_be_rendered_independently_for_its_installation(): void
    {
        $this->installation(1, 1, 'Pabellón');
        $this->reservation(1, 1, 'Reserva pabellón', 'pending');

        Livewire::test('pages::sports.reservations.reservation-detail', ['installationId' => 1, 'reservationId' => 1])
            ->assertSee('Reserva pabellón');
    }

    public function test_reservation_detail_rejects_another_townhall(): void
    {
        $this->installation(1, 2, 'Otro ayuntamiento');
        $this->reservation(1, 1, 'Reserva ajena', 'pending');

        Livewire::test('pages::sports.reservations.reservation-detail', ['installationId' => 1, 'reservationId' => 1])
            ->assertNotFound();
    }

    public function test_delete_reservation_removes_only_the_selected_reservation(): void
    {
        $this->installation(1, 1, 'Pabellón');
        $this->prepareReservationPersistence();
        $this->relatedReservation(1, 1, 'Reserva original', 0);
        $this->relatedReservation(2, 1, 'Reserva repetida', 1);
        $this->relatedReservation(3, 1, 'Reserva independiente', 0);

        Livewire::test('pages::sports.reservations.index')
            ->call('showReservation', ['id' => 1])
            ->assertSet('showDetailModal', true)
            ->call('confirmDelete')
            ->assertSet('showDetailModal', false)
            ->assertSet('showDeleteModal', true)
            ->assertSet('deleteRelated', false)
            ->call('doDelete')
            ->assertSet('showDeleteModal', false)
            ->assertSet('detailReservationId', null);

        $this->assertDatabaseMissing('sports_installations_reservations', ['id' => 1]);
        $this->assertDatabaseHas('sports_installations_reservations', ['id' => 2]);
        $this->assertDatabaseHas('sports_installations_reservations', ['id' => 3]);
    }

    public function test_delete_reservation_with_related_check_removes_linked_reservations(): void
    {
        $this->installation(1, 1, 'Pabellón');
        $this->prepareReservationPersistence();
        $this->relatedReservation(1, 1, 'Reserva original', 0);
        $this->relatedReservation(2, 1, 'Reserva repetida', 1);
        $this->relatedReservation(3, 1, 'Otra reserva repetida', 1);
        $this->relatedReservation(4, 1, 'Reserva independiente', 0);

        Livewire::test('pages::sports.reservations.index')
            ->call('showReservation', ['id' => 1])
            ->call('confirmDelete')
            ->assertSee(__('sports.delete_related'))
            ->set('deleteRelated', true)
            ->call('doDelete');

        $this->assertDatabaseMissing('sports_installations_reservations', ['id' => 1]);
        $this->assertDatabaseMissing('sports_installations_reservations', ['id' => 2]);
        $this->assertDatabaseMissing('sports_installations_reservations', ['id' => 3]);
        $this->assertDatabaseHas('sports_installations_reservations', ['id' => 4]);
    }

    public function test_delete_repeat_reservation_with_related_check_removes_its_siblings(): void
    {
        $this->installation(1, 1, 'Pabellón');
        $this->prepareReservationPersistence();
        $this->relatedReservation(1, 1, 'Reserva original', 0);
        $this->relatedReservation(2, 1, 'Reserva repetida', 1);
        $this->relatedReservation(3, 1, 'Otra reserva repetida', 1);
        $this->relatedReservation(4, 1, 'Reserva independiente', 0);

        Livewire::test('pages::sports.reservations.index')
            ->call('showReservation', ['id' => 2])
            ->call('confirmDelete')
            ->set('deleteRelated', true)
            ->call('doDelete');

        $this->assertDatabaseHas('sports_installations_reservations', ['id' => 1]);
        $this->assertDatabaseMissing('sports_installations_reservations', ['id' => 2]);
        $this->assertDatabaseMissing('sports_installations_reservations', ['id' => 3]);
        $this->assertDatabaseHas('sports_installations_reservations', ['id' => 4]);
    }

    public function test_delete_modal_hides_related_check_when_there_are_no_linked_reservations(): void
    {
        $this->installation(1, 1, 'Pabellón');
        $this->prepareReservationPersistence();
        $this->relatedReservation(1, 1, 'Reserva solitaria', 0);

        Livewire::test('pages::sports.reservations.index')
            ->call('showReservation', ['id' => 1])
            ->call('confirmDelete')
            ->assertDontSee(__('sports.delete_related'));
    }

    public function test_new_reservation_loads_and_preserves_time_selection_for_a_resource_group(): void
    {
        $this->prepareNewReservation();

        $component = Livewire::test('sports.reservation-new', [
            'installation_id' => 1,
            'resource_group_id' => 1,
            'form_date' => '2027-05-03',
        ]);

        $this->assertArrayHasKey('scriptModule', $component->effects);

        $component
            ->assertSee('Pista')
            ->call('toggleSlot', '10:00')
            ->assertSet('selected_slots', ['10:00' => '10:00'])
            ->call('toggleSlot', '11:00')
            ->assertSet('selected_slots', ['10:00' => '10:00', '11:00' => '11:00'])
            ->set('resource_group_id', null)
            ->set('resource_group_id', 1)
            ->assertSet('selected_slots', []);
    }

    public function test_reservation_contact_is_dispatched_only_after_all_validation_passes(): void
    {
        $this->prepareNewReservation();
        Validator::fakeDnsLookups();

        try {
            $contact = [
                'name' => 'Maria Garcia',
                'email' => 'maria@example.com',
                'vat' => '12345678Z',
                'phone' => '612345678',
            ];
            $component = Livewire::test('sports.reservation-new', [
                'installation_id' => 1,
                'resource_group_id' => 1,
                'form_date' => '2027-05-03',
            ]);

            $component->call('saveReservation')
                ->assertHasErrors(['name', 'email', 'vat', 'phone'])
                ->assertNotDispatched('reservation-contact-validated');

            $component->set($contact)
                ->call('saveReservation')
                ->assertHasErrors(['selected_slots'])
                ->assertNotDispatched('reservation-contact-validated');

            DB::table('sports_installations_resources')->where('id', 1)->update(['leasable' => false]);

            $component->call('toggleSlot', '10:00')
                ->call('saveReservation')
                ->assertHasNoErrors()
                ->assertDispatched('reservation-contact-validated', contact: $contact);
        } finally {
            Validator::fakeDnsLookups(false);
        }
    }

    public function test_valid_reservation_saves_and_dispatches_contact_details(): void
    {
        $this->prepareNewReservation();
        $this->prepareReservationPersistence();
        Validator::fakeDnsLookups();

        try {
            $contact = [
                'name' => 'Maria Garcia',
                'email' => 'maria@example.com',
                'vat' => '12345678Z',
                'phone' => '612345678',
            ];

            Livewire::test('sports.reservation-new', [
                'installation_id' => 1,
                'resource_group_id' => 1,
                'form_date' => '2027-05-03',
            ])
                ->set($contact)
                ->set('rent_type', 'reserved')
                ->call('toggleSlot', '10:00')
                ->call('saveReservation')
                ->assertHasNoErrors()
                ->assertDispatched('reservation-contact-validated', contact: $contact)
                ->assertDispatched('reservationsModified');

            $this->assertDatabaseHas('sports_installations_reservations', $contact);
        } finally {
            Validator::fakeDnsLookups(false);
        }
    }

    public function test_ticket_reservations_use_the_new_ticket_count_for_capacity(): void
    {
        $this->prepareNewReservation();
        $this->prepareReservationPersistence();
        Validator::fakeDnsLookups();
        DB::table('sports_installations_resources_groups')->where('id', 1)->update([
            'slot' => -1, 'capacity' => 2, 'max_tickets' => 2,
        ]);

        try {
            $contact = [
                'name' => 'Maria Garcia',
                'email' => 'maria@example.com',
                'vat' => '12345678Z',
                'phone' => '612345678',
            ];
            $component = Livewire::test('sports.reservation-new', [
                'installation_id' => 1,
                'resource_group_id' => 1,
                'form_date' => '2027-05-03',
            ])
                ->set($contact)
                ->set('rent_type', 'reserved')
                ->set('tickets', 1)
                ->call('saveReservation')
                ->assertDispatched('reservation-contact-validated', contact: $contact);

            $component->set('tickets', 2)
                ->call('saveReservation')
                ->assertDispatched('swal:info', text: __('sports.max_capacity_reached'));

            DB::table('sports_installations_resources_groups')->where('id', 1)->update(['capacity' => 3]);
            $component->call('saveReservation')
                ->assertDispatched('swal:info', text: __('sports.max_tickets_reached'));

            $this->assertDatabaseCount('sports_installations_reservations', 1);
        } finally {
            Validator::fakeDnsLookups(false);
        }
    }

    private function prepareReservationPersistence(): void
    {
        Schema::table('sports_installations_resources_groups', function (Blueprint $table) {
            $table->integer('capacity')->default(1);
            $table->integer('max_tickets')->default(1);
        });
        Schema::table('sports_installations_reservations', function (Blueprint $table) {
            $table->string('vat');
            $table->string('origin')->nullable();
            $table->unsignedBigInteger('origin_reservations_id');
            $table->boolean('rented');
            $table->integer('tickets');
            $table->integer('tickets2');
            $table->boolean('use_price2');
            $table->dateTime('expiration_date');
            $table->string('billing_code');
            $table->timestamps();
        });
        Schema::create('logs_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('method_id');
            $table->unsignedBigInteger('townhall_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('data');
            $table->string('ip')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();
            $table->timestamps();
        });
        Schema::create('treasury_billing_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->unsignedBigInteger('townhalls_id');
            $table->unsignedBigInteger('states_id');
        });
    }

    private function prepareNewReservation(): void
    {
        $this->travelTo(now()->setDate(2027, 5, 3)->setTime(8, 0));
        Schema::create('town_halls', function (Blueprint $table) {
            $table->id();
            $table->double('lat');
            $table->double('lng');
        });
        Schema::table('sports_installations_resources_groups', function (Blueprint $table) {
            $table->integer('slot');
            $table->integer('min_slot');
            $table->integer('max_slot');
            $table->decimal('price');
            $table->decimal('price2');
        });
        Schema::table('sports_installations_resources', function (Blueprint $table) {
            $table->unsignedBigInteger('states_id');
            $table->boolean('leasable');
        });
        Schema::create('sports_installations_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installations_id');
            $table->dateTime('from_date');
            $table->dateTime('to_date');
            $table->time('from_hour');
            $table->time('to_hour');
            $table->boolean('mon');
        });
        Schema::create('sports_installations_groups_slots', function (Blueprint $table) {
            $table->id();
            $table->integer('value');
        });
        Schema::create('sports_installations_holidays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installations_id');
            $table->date('date');
        });

        DB::table('town_halls')->insert(['id' => 1, 'lat' => 40.4, 'lng' => -3.7]);
        DB::table('sports_installations')->insert(['id' => 1, 'townhalls_id' => 1, 'name' => '{"es":"Pabellón"}']);
        DB::table('sports_installations_resources_groups')->insert([
            'id' => 1, 'installations_id' => 1, 'name' => '{"es":"Pista"}',
            'slot' => 60, 'min_slot' => 1, 'max_slot' => 2, 'price' => 10, 'price2' => 2,
        ]);
        DB::table('sports_installations_resources')->insert([
            'id' => 1, 'groups_id' => 1, 'name' => '{"es":"Pista 1"}',
            'states_id' => config('constants.states.active'), 'leasable' => true,
        ]);
        DB::table('sports_installations_schedules')->insert([
            'installations_id' => 1, 'from_date' => '2027-01-01', 'to_date' => '2027-12-31',
            'from_hour' => '08:00:00', 'to_hour' => '20:00:00', 'mon' => true,
        ]);

    }

    private function installation(int $id, int $townhallId, string $name): void
    {
        DB::table('sports_installations')->insert(['id' => $id, 'townhalls_id' => $townhallId, 'name' => json_encode(['es' => $name])]);
        DB::table('sports_installations_resources_groups')->insert(['id' => $id, 'installations_id' => $id, 'name' => json_encode(['es' => 'Grupo'])]);
        DB::table('sports_installations_resources')->insert(['id' => $id, 'groups_id' => $id, 'name' => json_encode(['es' => 'Pista 1'])]);
    }

    private function reservation(int $id, int $resourceId, string $name, string $state): void
    {
        DB::table('sports_installations_reservations')->insert([
            'id' => $id,
            'resources_id' => $resourceId,
            'from_date' => now()->setTime(10, 0),
            'to_date' => now()->setTime(11, 0),
            'name' => $name,
            'states_id' => config('constants.states.'.$state),
        ]);
    }

    private function relatedReservation(int $id, int $resourceId, string $name, int $originReservationsId): void
    {
        DB::table('sports_installations_reservations')->insert([
            'id' => $id,
            'resources_id' => $resourceId,
            'from_date' => now()->setTime(10, 0),
            'to_date' => now()->setTime(11, 0),
            'name' => $name,
            'vat' => '12345678Z',
            'email' => 'maria@example.com',
            'phone' => '612345678',
            'states_id' => config('constants.states.pending'),
            'origin' => 'web',
            'origin_reservations_id' => $originReservationsId,
            'rented' => false,
            'tickets' => 0,
            'tickets2' => 0,
            'use_price2' => false,
            'expiration_date' => now()->addDay(),
            'billing_code' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
