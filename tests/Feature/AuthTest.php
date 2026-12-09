<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Сценарії 5–6: реєстрація та вхід. Етап 7.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_and_login_pages_open(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Створення облікового запису');
        $this->get(route('login'))->assertOk()->assertSee('Вхід до облікового запису');
    }

    public function test_new_user_is_created_with_role_user_and_hashed_password(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Тарас Шевченко',
            'email' => 'taras@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ]);

        $response->assertRedirect(route('account'));
        $this->assertAuthenticated();

        $user = User::where('email', 'taras@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertNotSame('Secret123', $user->password);
        $this->assertTrue(Hash::check('Secret123', $user->password));
    }

    public function test_role_cannot_be_set_through_registration_form(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Хитрий Користувач',
            'email' => 'hacker@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'role' => 'admin',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'hacker@example.com', 'role' => 'user']);
    }

    public function test_registration_validation_errors(): void
    {
        User::factory()->create(['email' => 'busy@example.com']);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => '',
            'email' => 'busy@example.com',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_user_can_login_and_access_account(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'Secret123'])
            ->assertRedirect(route('account'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('account'))->assertOk()->assertSee($user->name)->assertSee($user->email);
    }

    public function test_admin_is_redirected_to_admin_panel_after_login(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Secret123']);

        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'Secret123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);

        $this->from(route('login'))->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $this->actingAs($this->user())->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
