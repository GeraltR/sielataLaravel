<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class WeatherLogTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-cron-token';

    private const READING = ['temp' => 1, 'humidity' => 2, 'pressure' => 3, 'wind' => 4, 'rain' => 0];

    /** @var list<string> */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.weather.cron_token' => self::TOKEN]);
        Event::listen(function (MessageLogged $event): void {
            $this->logged[] = $event->message . ' ' . json_encode($event->context);
        });
    }

    public function test_valid_request_is_saved_without_logging_the_token(): void
    {
        $this->postJson('/api/weather/log?key=' . self::TOKEN, self::READING)->assertNoContent();

        $this->assertDatabaseCount('weather_readings', 1);
        $this->assertStringNotContainsString(self::TOKEN, implode("\n", $this->logged));
    }

    public function test_token_can_be_sent_in_a_header(): void
    {
        $this->postJson('/api/weather/log', self::READING, ['X-Cron-Token' => self::TOKEN])->assertNoContent();

        $this->assertDatabaseCount('weather_readings', 1);
        $this->assertStringNotContainsString(self::TOKEN, implode("\n", $this->logged));
    }

    public function test_missing_or_wrong_token_is_rejected(): void
    {
        $this->postJson('/api/weather/log', self::READING)->assertForbidden();
        $this->postJson('/api/weather/log', self::READING, ['X-Cron-Token' => 'nope'])->assertForbidden();

        config(['services.weather.cron_token' => null]);
        $this->postJson('/api/weather/log?key=', self::READING)->assertForbidden();

        $this->assertDatabaseCount('weather_readings', 0);
    }

    public function test_invalid_key_is_rejected_and_not_logged(): void
    {
        $this->postJson('/api/weather/log?key=wrong-secret', self::READING)->assertForbidden();

        $this->assertDatabaseCount('weather_readings', 0);
        $this->assertStringNotContainsString('wrong-secret', implode("\n", $this->logged));
    }

    public function test_requests_over_the_limit_are_throttled(): void
    {
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->postJson('/api/weather/log', self::READING, ['X-Cron-Token' => 'nope'])->assertForbidden();
        }

        $this->postJson('/api/weather/log', self::READING, ['X-Cron-Token' => self::TOKEN])->assertTooManyRequests();

        $this->assertDatabaseCount('weather_readings', 0);
    }
}
