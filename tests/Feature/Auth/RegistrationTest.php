<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))->assertStatus(200);
    }

    public function test_new_users_register_as_residents(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'senha1234',
            'password_confirmation' => 'senha1234',
            'terms' => '1',
            // Tentativa de escolher o perfil é ignorada
            'role_id' => 1,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertTrue(User::where('email', 'test@example.com')->first()->hasRole(User::ROLE_RESIDENT));
    }

    public function test_registration_requires_terms_and_strong_password(): void
    {
        $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['terms', 'password']);

        $this->assertGuest();
    }
}
