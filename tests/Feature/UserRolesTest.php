<?php

namespace Tests\Feature;

use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_role_is_mapped_without_losing_user_data(): void
    {
        config(['database.connections.role_migration_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        $original = DB::getDefaultConnection();
        DB::setDefaultConnection('role_migration_test');

        try {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->enum('role', ['admin', 'tka', 'manajemen'])->default('tka');
            });
            DB::table('users')->insert([
                ['name' => 'Existing manager', 'role' => 'manajemen'],
                ['name' => 'Existing technician', 'role' => 'tka'],
            ]);

            $migration = require database_path('migrations/2026_11_29_084450_expand_user_roles_and_add_must_change_password.php');
            $migration->up();

            $this->assertDatabaseHas('users', ['name' => 'Existing manager', 'role' => 'management', 'must_change_password' => false], 'role_migration_test');
            $this->assertDatabaseHas('users', ['name' => 'Existing technician', 'role' => 'tka', 'must_change_password' => false], 'role_migration_test');
            DB::table('users')->insert(['name' => 'New officer', 'role' => 'kupt']);
            DB::table('users')->insert(['name' => 'New controller', 'role' => 'dc']);
            $this->assertSame(4, DB::table('users')->count());
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('role_migration_test');
        }
    }

    public function test_user_form_contains_five_roles_and_accepts_new_roles(): void
    {
        $unit = UnitKerja::factory()->create();
        $admin = User::factory()->create(['role' => 'admin', 'unit_kerja_id' => $unit->id]);
        $response = $this->actingAs($admin)->get('/admin/users/create')->assertOk();
        $response->assertViewHas('roles', ['admin', 'management', 'kupt', 'tka', 'dc']);
        foreach (['admin', 'management', 'kupt', 'tka', 'dc'] as $role) {
            $response->assertSee('value="'.$role.'"', false);
        }

        foreach (['kupt', 'dc', 'management'] as $role) {
            $this->actingAs($admin)->post('/admin/users', [
                'nipp' => 'test-'.$role,
                'nama_lengkap' => 'Test '.$role,
                'email' => $role.'@example.test',
                'role' => $role,
                'unit_kerja_id' => $unit->id,
                'password' => 'password123',
            ])->assertSessionHasNoErrors()->assertRedirect();
            $user = User::where('nipp', 'test-'.$role)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertFalse($user->must_change_password);
            $user->update(['must_change_password' => true]);
            $this->assertTrue($user->refresh()->must_change_password);
        }
    }

    public function test_admin_management_and_dc_cannot_access_ticket_pages(): void
    {
        $unit = UnitKerja::factory()->create();

        foreach (['admin', 'management', 'dc'] as $role) {
            $user = User::factory()->create(['role' => $role, 'unit_kerja_id' => $unit->id]);
            $this->actingAs($user)->get(route('tickets.index'))->assertForbidden();
        }
    }

    public function test_admin_cannot_access_daily_check_and_reports_while_management_can_view_reports(): void
    {
        $unit = UnitKerja::factory()->create();
        $admin = User::factory()->create(['role' => 'admin', 'unit_kerja_id' => $unit->id]);
        $management = User::factory()->create(['role' => 'management', 'unit_kerja_id' => $unit->id]);

        $this->actingAs($admin)->get(route('daily-checks.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('daily-checks.rekap'))->assertForbidden();
        $this->actingAs($admin)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($management)->get(route('reports.index'))->assertOk();
    }
}
