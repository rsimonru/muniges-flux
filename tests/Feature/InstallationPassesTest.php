<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class InstallationPassesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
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
        Schema::create('sports_installations_config_passes', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedBigInteger('groups_id');
            $table->smallInteger('sessions')->default(1);
            $table->decimal('price', 10, 2);
            $table->smallInteger('days_before')->default(0);
            $table->timestamps();
        });
        Schema::create('sports_installations_passes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('config_id');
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

        config(['app.fallback_locale' => 'es']);
        app()->setLocale('es');
        session(['townhall_id' => 1]);
        DB::table('sports_installations')->insert([
            ['id' => 1, 'townhalls_id' => 1, 'name' => '{"es":"Primera"}'],
            ['id' => 2, 'townhalls_id' => 1, 'name' => '{"es":"Segunda"}'],
            ['id' => 3, 'townhalls_id' => 2, 'name' => '{"es":"Otra"}'],
        ]);
        DB::table('sports_installations_resources_groups')->insert([
            ['id' => 1, 'installations_id' => 1, 'name' => '{"es":"Piscina"}'],
            ['id' => 2, 'installations_id' => 2, 'name' => '{"es":"Pista"}'],
        ]);
    }

    public function test_lists_only_passes_for_the_installation_and_creates_a_pass_with_decimal_price(): void
    {
        $this->insertPass(1, 1, 'Abono existente');
        $this->insertPass(2, 2, 'Abono de otra instalación');

        Livewire::test('pages::sports.installations.installation-passes', ['id' => 1])
            ->assertSee('Abono existente')
            ->assertDontSee('Abono de otra instalación')
            ->call('openPass')
            ->set('name', 'Abono nuevo')
            ->set('groupsId', 1)
            ->set('sessions', 10)
            ->set('price', '12.50')
            ->call('savePass')
            ->assertHasNoErrors()
            ->assertSee('Abono nuevo');

        $this->assertDatabaseHas('sports_installations_config_passes', [
            'groups_id' => 1,
            'sessions' => 10,
            'price' => 12.50,
        ]);
    }

    public function test_updates_a_pass_and_preserves_other_translations(): void
    {
        $this->insertPass(1, 1, 'Abono existente', 'Existing pass');

        Livewire::test('pages::sports.installations.installation-passes', ['id' => 1])
            ->call('openPass', 1)
            ->set('name', 'Abono actualizado')
            ->set('sessions', 2)
            ->set('price', '0.25')
            ->call('savePass')
            ->assertHasNoErrors();

        $pass = DB::table('sports_installations_config_passes')->where('id', 1)->first();
        $this->assertSame(['es' => 'Abono actualizado', 'en' => 'Existing pass'], json_decode($pass->name, true));
        $this->assertEquals(0.25, $pass->price);
        $this->assertEquals(2, $pass->sessions);
    }

    public function test_validates_inputs_and_rejects_a_group_from_another_installation(): void
    {
        Livewire::test('pages::sports.installations.installation-passes', ['id' => 1])
            ->call('openPass')
            ->set('name', 'abc')
            ->set('groupsId', 2)
            ->set('sessions', 0)
            ->set('price', '-1')
            ->call('savePass')
            ->assertHasErrors(['name', 'groupsId', 'sessions', 'price']);

        $this->assertDatabaseCount('sports_installations_config_passes', 0);
    }

    public function test_deletes_unused_pass_but_refuses_a_pass_with_issued_records(): void
    {
        $this->insertPass(1, 1, 'Abono libre');
        $this->insertPass(2, 1, 'Abono expedido');
        $component = Livewire::test('pages::sports.installations.installation-passes', ['id' => 1])
            ->call('confirmPassDelete', 1)
            ->call('deletePass')
            ->assertHasNoErrors()
            ->call('confirmPassDelete', 2);

        DB::table('sports_installations_passes')->insert(['config_id' => 2]);
        $component->call('deletePass')->assertHasErrors(['deletePass']);

        $this->assertDatabaseMissing('sports_installations_config_passes', ['id' => 1]);
        $this->assertDatabaseHas('sports_installations_config_passes', ['id' => 2]);
    }

    public function test_cannot_access_another_installation_or_its_passes(): void
    {
        $this->insertPass(2, 2, 'Abono ajeno');

        Livewire::test('pages::sports.installations.installation-passes', ['id' => 1])
            ->call('openPass', 2)
            ->assertNotFound();

        Livewire::test('pages::sports.installations.installation-passes', ['id' => 1])
            ->call('confirmPassDelete', 2)
            ->assertNotFound();

        Livewire::test('pages::sports.installations.installation-passes', ['id' => 3])
            ->assertNotFound();
    }

    public function test_creation_is_restricted_to_the_fallback_locale(): void
    {
        app()->setLocale('en');

        Livewire::test('pages::sports.installations.installation-passes', ['id' => 1])
            ->call('openPass')
            ->assertForbidden();
    }

    private function insertPass(int $id, int $groupId, string $name, ?string $englishName = null): void
    {
        $translations = ['es' => $name];
        if ($englishName !== null) {
            $translations['en'] = $englishName;
        }

        DB::table('sports_installations_config_passes')->insert([
            'id' => $id,
            'name' => json_encode($translations),
            'groups_id' => $groupId,
            'sessions' => 5,
            'price' => 10,
        ]);
    }
}
