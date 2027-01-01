<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\WeatherLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class LogWeather extends Command
{
    protected $signature = 'weather:log';

    protected $description = 'Fetch the current weather reading and store it';

    public function handle(WeatherLogger $logger): int
    {
        try {
            if (! $logger->log()) {
                Log::warning('No data from the weather station.');
                $this->warn('No data from the weather station.');

                return self::FAILURE;
            }
        } catch (Throwable $e) {
            // Not report(): Laravel silently skips validation exceptions.
            Log::error('Weather reading was not saved.', ['exception' => $e]);
            $this->error('Weather reading was not saved.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
