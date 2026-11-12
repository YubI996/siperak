<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatData;
use Tests\TestCase;

class RegistrationClosedTest extends TestCase
{
    use RefreshDatabase, BuatData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanWilayah();
    }

    public function test_register_page_is_gone()
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_public_cannot_create_account()
    {
        $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'password' => 'rahasia-panjang',
            'password_confirmation' => 'rahasia-panjang',
            'rt_id' => $this->rtA,
        ])->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_super_admin_creates_account()
    {
        $this->actingAs($this->userRole(1))->post('/users', [
            'name' => 'Petugas Kelurahan',
            'email' => 'petugas@example.com',
            'password' => 'rahasia-panjang',
            'role_id' => 6,
            'rt_id' => $this->rtA,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'petugas@example.com', 'role_id' => 6]);
        $this->assertNotSame('rahasia-panjang', User::where('email', 'petugas@example.com')->value('password'));
    }

    /** @dataProvider bukanSuperAdmin */
    public function test_other_roles_cannot_manage_accounts(int $role)
    {
        $user = $this->actingAs($this->userRole($role));

        $user->get('/users')->assertForbidden();
        $user->post('/users', [
            'name' => 'Admin Palsu', 'email' => 'palsu@example.com', 'password' => 'rahasia-panjang',
            'role_id' => 1, 'rt_id' => $this->rtA,
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'palsu@example.com']);
    }

    public static function bukanSuperAdmin(): array
    {
        return array_map(fn ($r) => [$r], array_combine(range(2, 8), range(2, 8)));
    }
}
