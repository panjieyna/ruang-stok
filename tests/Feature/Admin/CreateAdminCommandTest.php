<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_with_a_hashed_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nama', 'Pemilik Toko')
            ->expectsQuestion('Username', 'pemilik')
            ->expectsQuestion('Email', 'pemilik@example.com')
            ->expectsQuestion('Password (minimal 12 karakter)', 'kata-sandi-kuat')
            ->expectsQuestion('Ulangi password', 'kata-sandi-kuat')
            ->expectsOutput('Akun admin pemilik berhasil dibuat.')
            ->assertSuccessful();

        $admin = User::where('username', 'pemilik')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('kata-sandi-kuat', $admin->password));
    }

    public function test_it_rejects_invalid_input_without_creating_an_account(): void
    {
        User::factory()->create(['username' => 'pemilik']);

        $this->artisan('admin:create')
            ->expectsQuestion('Nama', 'Pemilik Toko')
            ->expectsQuestion('Username', 'pemilik')
            ->expectsQuestion('Email', 'bukan-email')
            ->expectsQuestion('Password (minimal 12 karakter)', 'pendek')
            ->expectsQuestion('Ulangi password', 'berbeda')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
