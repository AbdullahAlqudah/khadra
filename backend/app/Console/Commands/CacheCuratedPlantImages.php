<?php

namespace App\Console\Commands;

use App\Modules\Agriculture\Services\CuratedPlantImageService;
use Illuminate\Console\Command;

class CacheCuratedPlantImages extends Command
{
    protected $signature = 'khadra:cache-plant-images {--download : Explicitly download the approved public image files} {--result= : Write a private JSON summary}';
    protected $description = 'Cache the MEGA50 curated botanical photographs without creating or publishing database records';

    public function handle(CuratedPlantImageService $service): int
    {
        if (!app()->environment('local') || !$this->option('download')) {
            $this->error('Use --download in the local development environment.');
            return self::FAILURE;
        }
        $result = ['ready' => [], 'pending' => [], 'details' => []];
        $throttled = false;
        $networkAttempted = false;
        foreach ($service->manifest() as $row) {
            $key = $row['key'];
            try {
                if (!$service->cached($key)) {
                    if ($throttled) {
                        throw new \RuntimeException('Deferred after source throttling; no request sent.', 429);
                    }
                    if ($networkAttempted) {
                        usleep(1000000);
                    }
                    $networkAttempted = true;
                    $service->cache($key);
                }
                $result['ready'][] = $key;
                $this->line($key.': ready');
            } catch (\Exception $error) {
                $throttled = $throttled || (int) $error->getCode() === 429;
                $result['pending'][] = $key;
                $reason = $error instanceof \Illuminate\Http\Client\ConnectionException
                    ? 'Connection or TLS verification failed.'
                    : ($error instanceof \RuntimeException ? $error->getMessage() : 'Transfer or private-storage validation failed.');
                $result['details'][$key] = ['code' => (int) $error->getCode(), 'reason' => $reason];
                $this->warn($key.': '.$reason);
            }
        }
        if ($path = $this->option('result')) {
            if (file_put_contents($path, json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) === false) {
                $this->error('Could not write cache summary.');
                return self::FAILURE;
            }
        }
        $this->line('MEGA50_CACHE_READY='.count($result['ready']));
        $this->line('MEGA50_CACHE_PENDING='.count($result['pending']));
        return self::SUCCESS;
    }
}
