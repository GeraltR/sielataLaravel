<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

    public function test_missing_station_data_is_logged_as_a_single_warning(): void
    {
        Http::fake(['*' => Http::response('HTTP error: 204<br>')]);
        Log::spy();

        $this->artisan('weather:log')->assertFailed();

        Log::shouldHaveReceived('warning')->once();
        Log::shouldNotHaveReceived('error');
        $this->assertDatabaseCount('weather_readings', 0);
    }

    public function test_other_source_errors_are_still_reported(): void
    {
        Http::fake(['*' => Http::response('HTTP error: 401<br>')]);
        Log::spy();

        $this->artisan('weather:log')->assertFailed();

        Log::shouldHaveReceived('error')->once();
        $this->assertDatabaseCount('weather_readings', 0);
    }
}
