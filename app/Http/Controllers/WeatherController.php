<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WeatherReading;

class WeatherController extends Controller
{
    public function store(Request $request)
    {
        if (!$this->hasValidCronToken($request)) {
            \Log::warning('weather store rejected: invalid key', ['ip' => $request->ip()]);

            return response('Unauthorized', 403);
        }

        // A key sent in the query string must stay out of the log.
        \Log::info('weather store called', ['data' => $request->except('key')]);

        $data = $request->validate([
            'temp'     => 'required|numeric',
            'humidity' => 'required|numeric',
            'pressure' => 'required|numeric',
            'wind'     => 'required|numeric',
            'rain'     => 'required|numeric',
        ]);

        try {
            WeatherReading::create([...$data, 'recorded_at' => time()]);
            \Log::info('weather saved');
        } catch (\Exception $e) {
            \Log::error('weather save error: ' . $e->getMessage());
        }

        $oldest = WeatherReading::orderByDesc('id')->skip(12000)->value('id');
        if ($oldest) {
            WeatherReading::where('id', '<=', $oldest)->delete();
        }

        return response()->noContent();
    }

    private function hasValidCronToken(Request $request): bool
    {
        $expected = (string) config('services.weather.cron_token');
        // TODO: drop the `key` query parameter once the cron sends the header.
        $given = $request->header('X-Cron-Token') ?? $request->query('key');

        return $expected !== '' && is_string($given) && hash_equals($expected, $given);
    }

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
