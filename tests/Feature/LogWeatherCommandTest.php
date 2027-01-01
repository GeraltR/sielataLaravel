<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LogWeatherCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_is_saved(): void
    {
        Http::fake(['*' => Http::response(
            ['temp' => 1, 'humidity' => 2, 'pressure' => 3, 'wind' => 4, 'rain' => 0],
        )]);

        $this->artisan('weather:log')->assertSuccessful();

        $this->assertDatabaseCount('weather_readings', 1);
    }

    public function test_source_error_saves_nothing(): void
    {
        Http::fake(['*' => Http::response('No weather data')]);

        $this->artisan('weather:log')->assertFailed();

        $this->assertDatabaseCount('weather_readings', 0);
    }
}
