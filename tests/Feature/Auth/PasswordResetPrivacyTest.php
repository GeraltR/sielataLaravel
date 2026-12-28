<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_answer_is_the_same_for_known_and_unknown_address(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->postJson('/forgot-password', ['email' => $user->email])->assertOk();
        $unknown = $this->postJson('/forgot-password', ['email' => 'nobody@example.test'])->assertOk();

        $this->assertSame($known->json(), $unknown->json());
    }

    public function test_requests_are_rate_limited(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->postJson('/forgot-password', ['email' => 'nobody@example.test'])->assertOk();
        }

        $this->postJson('/forgot-password', ['email' => 'nobody@example.test'])->assertTooManyRequests();
    }
}
