<?php

namespace Tests\Feature\Auth;

use App\Features\Auth\Actions\RegisterUserAction;
use App\Features\Auth\Livewire\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_render_register_page(): void
    {
        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('Buat Akun Member')
            ->assertSee('Username')
            ->assertDontSee('Konfirmasi password');
    }

    public function test_first_step_blocks_progress_until_identity_is_valid(): void
    {
        User::factory()->create(['username' => 'existing_user']);

        Livewire::test(Register::class)
            ->set('name', '')
            ->set('username', 'existing_user')
            ->set('email', 'not-an-email')
            ->call('nextStep')
            ->assertHasErrors(['name', 'username', 'email'])
            ->assertHasNoErrors('password')
            ->assertSet('step', 1);
    }

    public function test_member_can_move_between_steps_without_losing_identity(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'New Member')
            ->set('username', 'new_member')
            ->set('email', 'newmember@test.com')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('step', 2)
            ->assertSee('Konfirmasi password')
            ->call('previousStep')
            ->assertSet('step', 1)
            ->assertSet('name', 'New Member')
            ->assertSet('username', 'new_member')
            ->assertSet('email', 'newmember@test.com');

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    public function test_password_error_keeps_member_on_second_step(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'New Member')
            ->set('username', 'new_member')
            ->set('email', 'newmember@test.com')
            ->call('nextStep')
            ->set('password', 'password123')
            ->set('password_confirmation', 'mismatch')
            ->call('register')
            ->assertHasErrors('password')
            ->assertSet('step', 2);
    }

    public function test_username_taken_during_registration_returns_member_to_first_step(): void
    {
        $component = Livewire::test(Register::class)
            ->set('name', 'New Member')
            ->set('username', 'new_member')
            ->set('email', 'newmember@test.com')
            ->call('nextStep')
            ->assertSet('step', 2);

        User::factory()->create(['username' => 'new_member']);

        $component
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasErrors('username')
            ->assertSet('step', 1);

        $this->assertGuest();
    }

    public function test_register_validation(): void
    {
        Livewire::test(Register::class)
            ->set('name', '')
            ->set('username', '')
            ->set('email', 'not-an-email')
            ->set('password', 'short')
            ->set('password_confirmation', 'mismatch')
            ->call('register')
            ->assertHasErrors(['name', 'username', 'email', 'password']);
    }

    public function test_register_duplicate_email_and_username(): void
    {
        User::factory()->create([
            'username' => 'existing_user',
            'email' => 'duplicate@test.com',
        ]);

        Livewire::test(Register::class)
            ->set('name', 'John Doe')
            ->set('username', 'existing_user')
            ->set('email', 'duplicate@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasErrors(['username', 'email']);
    }

    public function test_successful_registration(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'New Member')
            ->set('username', 'new_member')
            ->set('email', 'newmember@test.com')
            ->call('nextStep')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('stocks.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'username' => 'new_member',
            'email' => 'newmember@test.com',
            'role' => 'member',
        ]);
    }

    public function test_registration_action_never_accepts_an_administrator_role(): void
    {
        $user = app(RegisterUserAction::class)->execute([
            'name' => 'New User', 'username' => 'safe_user', 'email' => 'safe@example.test',
            'password' => 'password123', 'role' => 'admin',
        ]);
        $this->assertSame('member', $user->role);
    }
}
