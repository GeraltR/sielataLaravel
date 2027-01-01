<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\WeatherReading;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WeatherLogger
{
    private const MAX_READINGS = 12000;

    // Plain-text replies of weather.php when the station has not sent a current reading.
    private const NO_DATA_REPLIES = ['HTTP error: 204', 'No weather data'];

    /** Returns false when the station has no data to store. */
    public function log(): bool
    {
        $response = Http::timeout(10)
            ->get((string) config('services.weather.source_url'))
            ->throw();

        if (Str::startsWith($response->body(), self::NO_DATA_REPLIES)) {
            return false;
        }

        // weather.php reports errors as plain text with status 200, so validation catches them.
        $data = Validator::make((array) $response->json(), [
            'temp'     => 'required|numeric',
            'humidity' => 'required|numeric',
            'pressure' => 'required|numeric',
            'wind'     => 'required|numeric',
            'rain'     => 'required|numeric',
        ])->validate();

        WeatherReading::create([...$data, 'recorded_at' => time()]);

        $this->prune();

        return true;
    }

    private function prune(): void
    {
        $oldest = WeatherReading::orderByDesc('id')->skip(self::MAX_READINGS)->value('id');

        if ($oldest) {
            WeatherReading::where('id', '<=', $oldest)->delete();
        }
    }
}
