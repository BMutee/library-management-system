<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $this->skipUnlessFortifyHas(Features::registration());
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $this->skipUnlessFortifyHas(Features::registration());
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_public_registration_is_disabled()
    {
        $this->assertFalse(app('router')->has('register'));
        $this->assertFalse(app('router')->has('register.store'));
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Registration Probe', 'email' => 'registration@example.invalid',
            'password' => 'Test!Example123', 'password_confirmation' => 'Test!Example123',
        ])->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertFalse(Features::enabled(Features::registration()), 'Public registration should be disabled for LibraCore.');
    }
}
