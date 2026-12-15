<?php

namespace Tests\Feature\Identity;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PrivateMediaScanTest extends TestCase
{
    use DatabaseTransactions;

    public function test_clean_file_becomes_available_and_is_not_rescanned(): void
    {
        $id = $this->quarantinedMedia();
        Process::fake(fn ($process) => Process::result('private/test.pdf: OK'));

        $this->artisan('khadra:scan-private-media')->assertSuccessful();
        $this->assertDatabaseHas('media_files', ['id' => $id, 'status' => 'active', 'scan_status' => 'clean']);
        $this->assertNotNull(DB::table('media_files')->find($id)->scanned_at);

        $this->artisan('khadra:scan-private-media')->assertSuccessful();
        Process::assertRanTimes(fn ($process) => in_array('--alert-exceeds-max=yes', $process->command, true), 1);
    }

    public function test_flagged_file_stays_quarantined(): void
    {
        $id = $this->quarantinedMedia();
        Process::fake(fn ($process) => Process::result(exitCode: 1));

        $this->artisan('khadra:scan-private-media')->assertSuccessful();
        $this->assertDatabaseHas('media_files', ['id' => $id, 'status' => 'pending', 'scan_status' => 'infected']);
    }

    public function test_scanner_outage_keeps_file_pending_for_retry(): void
    {
        $id = $this->quarantinedMedia();
        Process::fake(fn ($process) => Process::result(exitCode: 2));

        $this->artisan('khadra:scan-private-media')->assertFailed();
        $this->assertDatabaseHas('media_files', ['id' => $id, 'status' => 'pending', 'scan_status' => 'pending', 'scanned_at' => null]);
    }

    public function test_mismatched_checksum_fails_without_running_scanner(): void
    {
        $id = $this->quarantinedMedia(str_repeat('0', 64));
        Process::fake();

        $this->artisan('khadra:scan-private-media')->assertSuccessful();
        $this->assertDatabaseHas('media_files', ['id' => $id, 'status' => 'pending', 'scan_status' => 'failed']);
        Process::assertNothingRan();
    }

    private function quarantinedMedia(?string $checksum = null): int
    {
        config(['media.clamav_binary' => 'clamscan']);
        $disk = Storage::fake('local');
        $publicId = (string) Str::ulid();
        $path = "verification/{$publicId}.pdf";
        $content = 'Private test fixture';
        $disk->put($path, $content);

        return DB::table('media_files')->insertGetId([
            'public_id' => $publicId,
            'path' => $path,
            'original_name' => 'test.pdf',
            'stored_name' => "{$publicId}.pdf",
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($content),
            'checksum' => $checksum ?? hash('sha256', $content),
        ]);
    }
}
