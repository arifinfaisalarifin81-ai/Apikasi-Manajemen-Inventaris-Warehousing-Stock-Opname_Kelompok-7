<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Uji RBAC + otorisasi (Modul 5 & 6). */
class RbacTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?int $wh = null): User
    {
        $this->seed(RoleSeeder::class);
        $u = User::factory()->create(['warehouse_id' => $wh]);
        $u->assignRole($role);
        return $u;
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_diarahkan_sesuai_role(): void
    {
        $this->actingAs($this->user('admin'))->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    public function test_staff_tidak_boleh_membuka_dashboard_admin(): void
    {
        $wh = Warehouse::factory()->create();
        $this->actingAs($this->user('staff', $wh->id))->get('/admin/dashboard')->assertForbidden();
    }

    public function test_kepala_tidak_boleh_mengajukan_transfer(): void
    {
        $this->actingAs($this->user('kepala_gudang'))->get('/transfers/create')->assertForbidden();
    }
}
