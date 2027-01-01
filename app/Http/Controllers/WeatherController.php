<?php

namespace App\Http\Controllers;

use App\Models\WeatherReading;

class WeatherController extends Controller
{
    public function history()
    {
        return WeatherReading::where('recorded_at', '>=', now()->subDay()->timestamp)
            ->orderBy('recorded_at')
            ->get()
            ->map(fn($r) => [
                'time'     => $r->recorded_at,
                'temp'     => $r->temp,
                'humidity' => $r->humidity,
                'pressure' => $r->pressure,
                'wind'     => $r->wind,
                'rain'     => $r->rain,
            ]);
    }
}
