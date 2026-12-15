<?php

namespace App\Console\Commands;

use App\Shared\Services\Media\PrivateMediaScanner;
use Illuminate\Console\Command;
use Throwable;

class ScanPrivateMedia extends Command
{
    protected $signature = 'khadra:scan-private-media {--limit=10}';

    protected $description = 'Scan quarantined private uploads with ClamAV';

    public function handle(PrivateMediaScanner $scanner): int
    {
        $binary = config('media.clamav_binary');
        if (!is_string($binary) || trim($binary) === '') {
            $this->error('Set MEDIA_CLAMAV_BINARY to the path of clamscan.');

            return self::FAILURE;
        }

        $limit = filter_var($this->option('limit'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 100],
        ]);
        if ($limit === false) {
            $this->error('The scan limit must be between 1 and 100.');

            return self::FAILURE;
        }

        try {
            $results = $scanner->scanPending($binary, $limit);
        } catch (Throwable) {
            $this->error('Private media scan could not finish. Check storage, database, and ClamAV availability.');

            return self::FAILURE;
        }

        foreach ($results as $status => $count) {
            $this->line("{$status} {$count}");
        }

        return self::SUCCESS;
    }
}
