<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class InstallationSchedulesTest extends TestCase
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
        Schema::create('sports_installations_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installations_id');
            $table->dateTime('from_date');
            $table->dateTime('to_date');
            $table->time('from_hour');
            $table->time('to_hour');
            foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $day) {
                $table->tinyInteger($day);
            }
            $table->timestamps();
        });
        Schema::create('sports_installations_resources_groups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installations_id');
        });
        Schema::create('sports_installations_resources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('groups_id');
        });
        Schema::create('sports_installations_reservations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resources_id');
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

        app()->setLocale('es');
        session(['townhall_id' => 1]);
        DB::table('sports_installations')->insert([
            ['id' => 1, 'townhalls_id' => 1, 'name' => '{"es":"Primera"}'],
            ['id' => 2, 'townhalls_id' => 1, 'name' => '{"es":"Segunda"}'],
            ['id' => 3, 'townhalls_id' => 2, 'name' => '{"es":"Otra"}'],
        ]);
    }

    public function test_creates_a_schedule_with_dates_hours_and_weekdays(): void
    {
        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule')
            ->set('fromDate', '2027-01-01')
            ->set('toDate', '2027-12-31')
            ->set('fromHour', '09:15')
            ->set('toHour', '18:30')
            ->set('days.mon', true)
            ->set('days.wed', true)
            ->call('saveSchedule')
            ->assertHasNoErrors()
            ->assertSee('09:15 - 18:30');

        $this->assertDatabaseHas('sports_installations_schedules', [
            'installations_id' => 1,
            'from_date' => '2027-01-01 00:00:00',
            'to_date' => '2027-12-31 23:59:59',
            'from_hour' => '09:15:00',
            'to_hour' => '18:30:00',
            'mon' => 1,
            'tue' => 0,
            'wed' => 1,
        ]);
    }

    public function test_lists_and_sorts_only_the_current_installation_schedules(): void
    {
        $this->insertSchedule(1, 1, '2027-01-01', '2027-01-31');
        $this->insertSchedule(2, 1, '2027-03-01', '2027-03-31');
        $this->insertSchedule(3, 2, '2027-04-01', '2027-04-30');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->assertViewHas('schedules', fn ($schedules) => $schedules->pluck('id')->all() === [2, 1])
            ->assertDontSee('01/04/2027')
            ->call('sortByDate')
            ->assertViewHas('schedules', fn ($schedules) => $schedules->pluck('id')->all() === [1, 2]);
    }

    public function test_edits_a_schedule_without_conflicting_with_itself(): void
    {
        $this->insertSchedule(1, 1, '2027-01-01', '2027-12-31');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule', 1)
            ->assertSet('days.mon', true)
            ->set('fromHour', '10:00')
            ->set('days.tue', true)
            ->call('saveSchedule')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('sports_installations_schedules', ['id' => 1, 'from_hour' => '10:00:00', 'mon' => 1, 'tue' => 1]);
    }

    public function test_rejects_invalid_date_and_time_ranges(): void
    {
        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule')
            ->set('fromDate', '2027-05-01')
            ->set('toDate', '2027-04-01')
            ->set('fromHour', '18:00')
            ->set('toHour', '08:00')
            ->call('saveSchedule')
            ->assertHasErrors(['toDate', 'toHour']);

        $this->assertDatabaseCount('sports_installations_schedules', 0);
    }

    public function test_rejects_a_schedule_contained_in_an_existing_date_and_time_range(): void
    {
        $this->insertSchedule(1, 1, '2027-01-01', '2027-12-31');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule')
            ->set('fromDate', '2027-03-01')
            ->set('toDate', '2027-04-01')
            ->set('fromHour', '10:00')
            ->set('toHour', '12:00')
            ->set('days.mon', true)
            ->call('saveSchedule')
            ->assertHasErrors(['schedule'])
            ->assertSee(__('sports.schedule_overlaps'));

        $this->assertDatabaseCount('sports_installations_schedules', 1);
    }

    public function test_allows_same_period_for_different_weekdays_and_installations(): void
    {
        $this->insertSchedule(1, 1, '2027-01-01', '2027-12-31');
        $this->insertSchedule(2, 2, '2027-01-01', '2027-12-31');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule')
            ->set('fromDate', '2027-03-01')
            ->set('toDate', '2027-04-01')
            ->set('fromHour', '10:00')
            ->set('toHour', '12:00')
            ->set('days.tue', true)
            ->call('saveSchedule')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('sports_installations_schedules', 3);
    }

    public function test_rejects_an_existing_schedule_contained_in_a_new_schedule(): void
    {
        $this->insertSchedule(1, 1, '2027-03-01', '2027-04-01');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule')
            ->set('fromDate', '2027-01-01')
            ->set('toDate', '2027-12-31')
            ->set('fromHour', '07:00')
            ->set('toHour', '19:00')
            ->set('days.mon', true)
            ->call('saveSchedule')
            ->assertHasErrors(['schedule']);

        $this->assertDatabaseCount('sports_installations_schedules', 1);
    }

    public function test_allows_disjoint_times_on_the_same_days(): void
    {
        $this->insertSchedule(1, 1, '2027-01-01', '2027-12-31');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule')
            ->set('fromDate', '2027-03-01')
            ->set('toDate', '2027-04-01')
            ->set('fromHour', '19:00')
            ->set('toHour', '20:00')
            ->set('days.mon', true)
            ->call('saveSchedule')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('sports_installations_schedules', 2);
    }

    public function test_rechecks_installation_reservations_before_deleting(): void
    {
        $this->insertSchedule(1, 1, '2027-01-01', '2027-12-31');
        $this->insertSchedule(2, 1, '2028-01-01', '2028-12-31');
        DB::table('sports_installations_resources_groups')->insert(['id' => 1, 'installations_id' => 1]);
        DB::table('sports_installations_resources')->insert(['id' => 1, 'groups_id' => 1]);

        $component = Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('confirmScheduleDelete', 1)
            ->call('deleteSchedule')
            ->assertHasNoErrors()
            ->call('confirmScheduleDelete', 2);

        DB::table('sports_installations_reservations')->insert(['resources_id' => 1]);
        $component->call('deleteSchedule')->assertHasErrors(['deleteSchedule']);

        $this->assertDatabaseMissing('sports_installations_schedules', ['id' => 1]);
        $this->assertDatabaseHas('sports_installations_schedules', ['id' => 2]);
    }

    public function test_cannot_access_another_installation_or_its_schedule(): void
    {
        $this->insertSchedule(1, 2, '2027-01-01', '2027-12-31');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule', 1)
            ->assertNotFound();

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('confirmScheduleDelete', 1)
            ->assertNotFound();

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 3])
            ->assertNotFound();
    }

    public function test_creation_is_restricted_to_the_fallback_locale(): void
    {
        app()->setLocale('en');

        Livewire::test('pages::sports.installations.installation-schedules', ['id' => 1])
            ->call('openSchedule')
            ->assertForbidden();
    }

    private function insertSchedule(int $id, int $installationId, string $fromDate, string $toDate): void
    {
        DB::table('sports_installations_schedules')->insert([
            'id' => $id,
            'installations_id' => $installationId,
            'from_date' => $fromDate.' 00:00:00',
            'to_date' => $toDate.' 23:59:59',
            'from_hour' => '08:00:00',
            'to_hour' => '18:00:00',
            'mon' => 1,
            'tue' => 0,
            'wed' => 0,
            'thu' => 0,
            'fri' => 0,
            'sat' => 0,
            'sun' => 0,
        ]);
    }
}
