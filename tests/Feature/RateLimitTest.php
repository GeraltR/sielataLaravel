<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ContactMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_is_limited_to_five_messages_per_minute(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'score' => 0.9])]);
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/contact', $this->contactPayload())->assertOk();
        }

        $this->postJson('/api/contact', $this->contactPayload())->assertTooManyRequests();
        Mail::assertSent(ContactMail::class, 5);

        $this->travel(61)->seconds();
        $this->postJson('/api/contact', $this->contactPayload())->assertOk();
    }

    public function test_login_is_limited_per_ip_across_different_emails(): void
    {
        $this->exhaustLoginLimit();

        $this->postJson('/login', $this->loginPayload(21))->assertTooManyRequests();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->postJson('/login', $this->loginPayload(22))
            ->assertUnprocessable();
    }

    public function test_login_limit_does_not_block_contact_form(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'score' => 0.9])]);
        Mail::fake();

        $this->exhaustLoginLimit();

        $this->postJson('/api/contact', $this->contactPayload())->assertOk();
    }

    private function exhaustLoginLimit(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->postJson('/login', $this->loginPayload($i))->assertUnprocessable();
        }
    }

    /** @return array<string, string> */
    private function loginPayload(int $number): array
    {
        return ['email' => "user{$number}@example.com", 'password' => 'wrong-password'];
    }

    /** @return array<string, string> */
    private function contactPayload(): array
    {
        return [
            'name' => 'Test',
            'email' => 'test@example.com',
            'message' => 'Hello',
            'recaptcha_token' => 'token',
        ];
    }
}
