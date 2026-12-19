<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InstallationUsersTest extends TestCase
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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('active');
        });
        Schema::create('users_town_halls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->unsignedBigInteger('townhalls_id');
            $table->softDeletes();
        });
        Schema::create('sports_installations_users_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->unsignedBigInteger('installations_id');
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
    }

    public function test_lists_and_searches_assigned_users_in_name_order(): void
    {
        $this->installation(1);
        $this->installation(2);
        $this->user(1, 'Zoe', 1);
        $this->user(2, 'Ana', 1);
        $this->user(3, 'Otra', 1);
        $this->permission(1, 1, 1);
        $this->permission(2, 1, 2);
        $this->permission(3, 2, 3);

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->assertViewHas('permissions', fn ($permissions) => $permissions->pluck('user_name')->all() === ['Ana', 'Zoe'])
            ->set('searchUser', 'Zoe')
            ->assertSee('Zoe')
            ->assertDontSee('Ana')
            ->assertDontSee('Otra');
    }

    public function test_assigns_multiple_available_users_and_excludes_already_assigned_users(): void
    {
        $this->installation(1);
        $this->user(1, 'Ana', 1);
        $this->user(2, 'Bea', 1);
        $this->user(3, 'Celia', 1);
        $this->user(4, 'Inactiva', 1, false);
        $this->user(5, 'Otro ayuntamiento', 2);
        $this->permission(1, 1, 1);

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->call('openUsers')
            ->assertViewHas('availableUsers', fn ($users) => array_column($users, 'value') === [2, 3])
            ->set('userIds', ['2', '3'])
            ->call('saveUsers')
            ->assertHasNoErrors()
            ->assertSet('showUsersModal', false);

        $this->assertDatabaseHas('sports_installations_users_permissions', ['installations_id' => 1, 'users_id' => 2]);
        $this->assertDatabaseHas('sports_installations_users_permissions', ['installations_id' => 1, 'users_id' => 3]);
        $this->assertDatabaseCount('sports_installations_users_permissions', 3);
    }

    public function test_rejects_an_empty_selection(): void
    {
        $this->installation(1);

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->call('openUsers')
            ->call('saveUsers')
            ->assertHasErrors(['userIds' => 'required']);

        $this->assertDatabaseCount('sports_installations_users_permissions', 0);
    }

    #[DataProvider('invalidSelections')]
    public function test_rejects_invalid_selections_without_saving_any_user(array $selection): void
    {
        $this->installation(1);
        $this->user(1, 'Disponible', 1);
        $this->user(2, 'Asignada', 1);
        $this->user(3, 'Inactiva', 1, false);
        $this->user(4, 'Otro ayuntamiento', 2);
        $this->permission(1, 1, 2);

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->call('openUsers')
            ->set('userIds', $selection)
            ->call('saveUsers')
            ->assertHasErrors(['userIds.1'])
            ->assertSet('showUsersModal', true);

        $this->assertDatabaseCount('sports_installations_users_permissions', 1);
    }

    public static function invalidSelections(): array
    {
        return [
            'already assigned' => [[1, 2]],
            'inactive' => [[1, 3]],
            'another town hall' => [[1, 4]],
            'unknown user' => [[1, 999]],
            'duplicate' => [[1, 1]],
            'not an integer' => [[1, 'invalid']],
        ];
    }

    public function test_stale_selection_is_rejected_if_another_assignment_was_made(): void
    {
        $this->installation(1);
        $this->user(1, 'Ana', 1);
        $component = Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->call('openUsers')
            ->set('userIds', [1]);
        $this->permission(1, 1, 1);

        $component->call('saveUsers')
            ->assertHasErrors(['userIds.0'])
            ->assertSee('El campo Usuario seleccionado es inválido.');

        $this->assertDatabaseCount('sports_installations_users_permissions', 1);
    }

    public function test_escapes_user_names_in_the_list_and_selection(): void
    {
        $this->installation(1);
        $this->user(1, '<script>alert(1)</script>', 1);
        $this->user(2, '<script>alert(2)</script>', 1);
        $this->permission(1, 1, 1);

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->call('openUsers')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<script>alert(2)</script>', false);
    }

    public function test_deletes_a_permission_even_if_the_user_has_left_the_town_hall(): void
    {
        $this->installation(1);
        $this->user(1, 'Antigua', 2);
        $this->permission(1, 1, 1);

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->assertSee('Antigua')
            ->call('confirmUserDelete', 1)
            ->call('deleteUser')
            ->assertDontSee('Antigua');

        $this->assertDatabaseMissing('sports_installations_users_permissions', ['id' => 1]);
    }

    public function test_cannot_access_another_town_hall_or_delete_another_installations_permission(): void
    {
        $this->installation(1);
        $this->installation(2);
        $this->installation(3, 2);
        $this->user(1, 'Ana', 1);
        $this->permission(1, 2, 1);

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->call('confirmUserDelete', 1)
            ->assertNotFound();

        Livewire::test('pages::sports.installations.installation-users', ['id' => 3])
            ->assertNotFound();

        $this->assertDatabaseHas('sports_installations_users_permissions', ['id' => 1]);
    }

    public function test_addition_requires_the_fallback_locale(): void
    {
        $this->installation(1);
        $this->user(1, 'Ana', 1);
        app()->setLocale('en');

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->call('openUsers')
            ->assertForbidden();

        Livewire::test('pages::sports.installations.installation-users', ['id' => 1])
            ->set('userIds', [1])
            ->call('saveUsers')
            ->assertForbidden();

        $this->assertDatabaseCount('sports_installations_users_permissions', 0);
    }

    private function installation(int $id, int $townhallId = 1): void
    {
        DB::table('sports_installations')->insert(['id' => $id, 'townhalls_id' => $townhallId, 'name' => '{"es":"Instalacion"}']);
    }

    private function user(int $id, string $name, int $townhallId, bool $active = true): void
    {
        DB::table('users')->insert(['id' => $id, 'name' => $name, 'active' => $active]);
        DB::table('users_town_halls')->insert(['users_id' => $id, 'townhalls_id' => $townhallId]);
    }

    private function permission(int $id, int $installationId, int $userId): void
    {
        DB::table('sports_installations_users_permissions')->insert([
            'id' => $id,
            'installations_id' => $installationId,
            'users_id' => $userId,
        ]);
    }
}
