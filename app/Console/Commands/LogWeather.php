<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\WeatherLogger;
use Illuminate\Console\Command;
use Throwable;

class LogWeather extends Command
{
    protected $signature = 'weather:log';

    protected $description = 'Fetch the current weather reading and store it';

    public function handle(WeatherLogger $logger): int
    {
        try {
            $logger->log();
        } catch (Throwable $e) {
            report($e);
            $this->error('Weather reading was not saved.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
