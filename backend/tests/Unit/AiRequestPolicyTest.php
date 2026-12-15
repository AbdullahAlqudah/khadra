<?php

namespace Tests\Unit;

use App\Modules\ArtificialIntelligence\Services\AiRequestPolicy;
use PHPUnit\Framework\TestCase;

class AiRequestPolicyTest extends TestCase
{
    public function test_message_validation(): void
    {
        $policy = new AiRequestPolicy();

        $this->assertTrue($policy->validMessage('Plant care'));
        $this->assertTrue($policy->validMessage('العناية بالنباتات'));
        $this->assertFalse($policy->validMessage(''));
        $this->assertFalse($policy->validMessage('   '));
        $this->assertFalse($policy->validMessage(str_repeat('a', 4001)));
        $this->assertFalse($policy->validMessage("invalid\0message"));
    }

    public function test_languages(): void
    {
        $policy = new AiRequestPolicy();

        $this->assertTrue($policy->validLanguage('ar'));
        $this->assertTrue($policy->validLanguage('en'));
        $this->assertFalse($policy->validLanguage('unknown'));
    }

    public function test_operations(): void
    {
        $policy = new AiRequestPolicy();

        $this->assertTrue($policy->validOperation('chat'));
        $this->assertTrue($policy->validOperation('plant_diagnosis'));
        $this->assertTrue($policy->validOperation('plant_identification'));
        $this->assertTrue($policy->validOperation('garden_advice'));
        $this->assertFalse($policy->validOperation('execute_sql'));
    }

    public function test_usage_limits(): void
    {
        $policy = new AiRequestPolicy();

        $this->assertTrue($policy->permits(9, 10));
        $this->assertFalse($policy->permits(10, 10));
        $this->assertFalse($policy->permits(0, 0));
        $this->assertFalse($policy->permits(-1, 10));
        $this->assertFalse($policy->permits(0, 10, 0));
        $this->assertFalse($policy->permits(9, 10, 2));
        $this->assertFalse($policy->permits(0, -1));
        $this->assertTrue($policy->permits(100, null));
        $this->assertFalse($policy->permits(PHP_INT_MAX, PHP_INT_MAX));
    }

    public function test_invalid_images_are_rejected(): void
    {
        $policy = new AiRequestPolicy();

        $this->assertFalse($policy->validImage('', 'image/jpeg'));
        $this->assertFalse($policy->validImage('invalid', 'image/png'));
        $this->assertFalse($policy->validImage('<svg/>', 'image/svg+xml'));
        $this->assertFalse($policy->validImage(
            str_repeat('a', 5242881),
            'image/jpeg'
        ));
    }
}