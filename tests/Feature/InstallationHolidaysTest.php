<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class InstallationHolidaysTest extends TestCase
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

        DB::connection()->getPdo()->sqliteCreateFunction('year', fn ($date) => (int) substr($date, 0, 4));

        Schema::create('sports_installations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('townhalls_id');
            $table->json('name');
        });
        Schema::create('sports_installations_holidays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('installations_id');
            $table->date('date');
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

        app()->setLocale('es');
        session(['townhall_id' => 1]);
        DB::table('sports_installations')->insert([
            ['id' => 1, 'townhalls_id' => 1, 'name' => '{"es":"Primera"}'],
            ['id' => 2, 'townhalls_id' => 1, 'name' => '{"es":"Segunda"}'],
            ['id' => 3, 'townhalls_id' => 2, 'name' => '{"es":"Otra"}'],
        ]);
    }

    public function test_lists_years_and_all_dates_for_the_selected_installation(): void
    {
        $this->insertHoliday(1, 1, '2027-12-31');
        $this->insertHoliday(2, 1, '2027-01-01');
        $this->insertHoliday(3, 1, '2028-01-01');
        $this->insertHoliday(4, 2, '2027-02-01');

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->assertViewHas('years', fn ($years) => $years->pluck('holidays', 'year')->all() === [2028 => 1, 2027 => 2])
            ->call('openHoliday', 2027)
            ->assertViewHas('holidays', fn ($holidays) => $holidays->pluck('id')->all() === [2, 1]);
    }

    public function test_adds_today_and_future_dates_and_switches_to_their_year(): void
    {
        $this->travelTo(Carbon::parse('2027-06-15 12:00:00'));

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('openHoliday')
            ->assertSet('date', '2027-06-15')
            ->call('saveHoliday')
            ->assertHasNoErrors()
            ->assertSet('year', 2027)
            ->set('date', '2028-01-01')
            ->call('saveHoliday')
            ->assertHasNoErrors()
            ->assertSet('year', 2028)
            ->assertViewHas('holidays', fn ($holidays) => $holidays->count() === 1 && $holidays->first()->date->toDateString() === '2028-01-01');

        $this->assertSame(2, DB::table('sports_installations_holidays')->where('installations_id', 1)->count());
    }

    public function test_rejects_past_invalid_and_missing_dates(): void
    {
        $this->travelTo(Carbon::parse('2027-06-15 12:00:00'));

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('openHoliday')
            ->set('date', '2027-06-14')
            ->call('saveHoliday')
            ->assertHasErrors(['date' => 'after_or_equal'])
            ->set('date', '2027-02-30')
            ->call('saveHoliday')
            ->assertHasErrors(['date' => 'date_format'])
            ->set('date', null)
            ->call('saveHoliday')
            ->assertHasErrors(['date' => 'required']);

        $this->assertDatabaseCount('sports_installations_holidays', 0);
    }

    public function test_rejects_duplicate_days_for_the_same_installation(): void
    {
        $this->travelTo(Carbon::parse('2027-06-15 12:00:00'));
        $this->insertHoliday(1, 1, '2027-12-25');

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('openHoliday', 2027)
            ->set('date', '2027-12-25')
            ->call('saveHoliday')
            ->assertHasErrors(['date'])
            ->assertSee(__('sports.holiday_already_exists'));

        $this->assertDatabaseCount('sports_installations_holidays', 1);
    }

    public function test_allows_same_date_for_another_installation(): void
    {
        $this->travelTo(Carbon::parse('2027-06-15 12:00:00'));
        $this->insertHoliday(1, 2, '2027-12-25');

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('openHoliday')
            ->set('date', '2027-12-25')
            ->call('saveHoliday')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('sports_installations_holidays', 2);
    }

    public function test_deletes_the_selected_date_and_refreshes_the_year_count(): void
    {
        $this->insertHoliday(1, 1, '2027-12-25');
        $this->insertHoliday(2, 1, '2027-12-26');

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('openHoliday', 2027)
            ->call('confirmHolidayDelete', 1)
            ->call('deleteHoliday')
            ->assertViewHas('holidays', fn ($holidays) => $holidays->pluck('id')->all() === [2])
            ->assertViewHas('years', fn ($years) => $years[2027]->holidays === 1);

        $this->assertDatabaseMissing('sports_installations_holidays', ['id' => 1]);
    }

    public function test_cannot_access_another_installation_or_delete_its_dates(): void
    {
        $this->insertHoliday(1, 2, '2027-12-25');

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('confirmHolidayDelete', 1)
            ->assertNotFound();

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 3])
            ->assertNotFound();

        $this->assertDatabaseHas('sports_installations_holidays', ['id' => 1]);
    }

    public function test_new_year_modal_requires_fallback_locale_but_existing_year_remains_editable(): void
    {
        $this->travelTo(Carbon::parse('2027-06-15 12:00:00'));
        $this->insertHoliday(1, 1, '2027-12-25');
        app()->setLocale('en');

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('openHoliday')
            ->assertForbidden();

        Livewire::test('pages::sports.installations.installation-holidays', ['id' => 1])
            ->call('openHoliday', 2027)
            ->set('date', '2027-12-26')
            ->call('saveHoliday')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('sports_installations_holidays', 2);
    }

    private function insertHoliday(int $id, int $installationId, string $date): void
    {
        DB::table('sports_installations_holidays')->insert([
            'id' => $id,
            'installations_id' => $installationId,
            'date' => $date,
        ]);
    }
}
