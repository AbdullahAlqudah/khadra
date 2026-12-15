<?php

namespace Tests\Feature;

use App\Modules\Commerce\Services\CommerceIntegrityAudit;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class CommerceIntegrityCommandTest extends TestCase
{
    public function test_integrity_command_is_registered(): void
    {
        $this->assertArrayHasKey(
            'khadra:commerce-integrity',
            Artisan::all()
        );
    }

    public function test_audit_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            CommerceIntegrityAudit::class,
            app(CommerceIntegrityAudit::class)
        );
    }
}