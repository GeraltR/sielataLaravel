<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_responses_carry_security_headers(): void
    {
        $this->get('https://localhost/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_localhost_origin_is_not_allowed_outside_local_environment(): void
    {
        $this->assertNotContains('http://localhost:5173', config('cors.allowed_origins'));
        $this->assertContains('https://festiwal.sielata.com.pl', config('cors.allowed_origins'));
    }
}
