<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_can_register(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        $response = $this->post('/register', [
            'imie' => 'Jan',
            'nazwisko' => 'Kowalski',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'rokur' => 1990,
            'miasto' => 'Warszawa',
            'recaptchatoken' => 'test-token',
        ]);

        $this->assertAuthenticated();
        $response->assertNoContent();
    }
}
