<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AcknowledgementPrintController;

Route::get('/podziekowania/print', [AcknowledgementPrintController::class, 'showBatch'])
    ->name('acknowledgements.print.batch');

Route::get('/podziekowania/{acknowledgement}/print', [AcknowledgementPrintController::class, 'show'])
    ->whereNumber('acknowledgement')
    ->name('acknowledgements.print');

Route::get('/', function () {
    return '<!DOCTYPE html><html lang="pl">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Podziękowanie</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        display: flex;
                    }
                </style>
            </head>
            <body>
                <h1>Podziękowanie</h1>
                <p Witaj w naszej aplikacji!</p>
            </body>
            </html>';
});

require __DIR__.'/auth.php';