<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\WeatherReading;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class WeatherLogger
{
    private const MAX_READINGS = 12000;

    public function log(): void
    {
        $response = Http::timeout(10)
            ->get((string) config('services.weather.source_url'))
            ->throw();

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
    }

    private function prune(): void
    {
        $oldest = WeatherReading::orderByDesc('id')->skip(self::MAX_READINGS)->value('id');

        if ($oldest) {
            WeatherReading::where('id', '<=', $oldest)->delete();
        }
    }
}
