<?php

use App\Modules\Inventory\Services\StockService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!$app->environment('testing') || $app['db']->selectOne('SELECT DATABASE() AS name')->name !== 'khadra_testing_wamp_20261216_141205') {
    exit(2);
}

echo "ready\n";
try {
    $app->make(StockService::class)->hold((int) $argv[1], (int) $argv[2], 1000, $argv[3], now()->addMinute());
    echo "held\n";
} catch (ValidationException $exception) {
    if (isset($exception->errors()['quantity'])) {
        echo "insufficient\n";
    } else {
        throw $exception;
    }
}
