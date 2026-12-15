<?php

namespace App\Shared\Services\Media;

use App\Shared\Enums\MediaScanStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PrivateMediaScanner
{
    public function scanPending(string $binary, int $limit): array
    {
        $files = DB::table('media_files')
            ->whereNull('deleted_at')
            ->where('disk', 'local')
            ->where('visibility', 'private')
            ->where('status', 'pending')
            ->where('scan_status', MediaScanStatus::Pending->value)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $counts = ['clean' => 0, 'infected' => 0, 'failed' => 0];

        foreach ($files as $file) {
            $status = $this->scan($file, $binary);
            $updated = DB::table('media_files')
                ->where('id', $file->id)
                ->whereNull('deleted_at')
                ->where('disk', $file->disk)
                ->where('path', $file->path)
                ->where('checksum', $file->checksum)
                ->where('visibility', 'private')
                ->where('status', 'pending')
                ->where('scan_status', MediaScanStatus::Pending->value)
                ->update([
                    'status' => $status === MediaScanStatus::Clean ? 'active' : 'pending',
                    'scan_status' => $status->value,
                    'scanned_at' => now(),
                    'updated_at' => now(),
                ]);

            $counts[$status->value] += $updated;
        }

        return $counts;
    }

    private function scan(object $file, string $binary): MediaScanStatus
    {
        $disk = Storage::disk('local');
        $root = realpath($disk->path(''));
        $path = realpath($disk->path($file->path));

        if ($path === false || $root === false ||
            !str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) ||
            !is_file($path) || !is_readable($path) ||
            !$this->matchesChecksum($path, $file->checksum)
        ) {
            return MediaScanStatus::Failed;
        }

        $database = config('media.clamav_database');

        $arguments = [$binary];

        if (is_string($database) && trim($database) !== '') {
            $arguments[] = '--database='.$database;
        }

        $result = Process::timeout(120)->run(array_merge($arguments, [

            '--no-summary',
            '--alert-exceeds-max=yes',
            '--alert-encrypted=yes',
            '--',
            $path,
        ]));

        if ($result->exitCode() === 1) {
            return MediaScanStatus::Infected;
        }

        if (!$result->successful() || !str_ends_with(trim($result->output()), ': OK')) {
            throw new RuntimeException('ClamAV did not return a conclusive scan result.');
        }

        return $this->matchesChecksum($path, $file->checksum)
            ? MediaScanStatus::Clean
            : MediaScanStatus::Failed;
    }

    private function matchesChecksum(string $path, ?string $checksum): bool
    {
        $actual = hash_file('sha256', $path);

        return $checksum !== null && $actual !== false && hash_equals($checksum, $actual);
    }
}
