<?php

namespace Tests\Unit;

use App\Modules\Partners\Services\SupplierQuantityMath;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SupplierQuantityMathTest extends TestCase
{
    public function test_exact_decimal_increase(): void
    {
        $this->assertSame(
            '0.200',
            SupplierQuantityMath::difference('0.100', '0.300')
        );
    }

    public function test_exact_decimal_decrease(): void
    {
        $this->assertSame(
            '-0.200',
            SupplierQuantityMath::difference('0.300', '0.100')
        );
    }

    public function test_unchanged_quantity(): void
    {
        $this->assertSame(
            '0.000',
            SupplierQuantityMath::difference('1', '1.000')
        );
    }

    public function test_opening_quantity(): void
    {
        $this->assertSame(
            '100.125',
            SupplierQuantityMath::difference('0', '100.125')
        );
    }

    public function test_large_quantity(): void
    {
        $this->assertSame(
            '999999999.000',
            SupplierQuantityMath::difference('0', '999999999')
        );
    }

    public function test_negative_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SupplierQuantityMath::scaled('-1');
    }

    public function test_excess_precision_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SupplierQuantityMath::scaled('1.0001');
    }

    public function test_scientific_notation_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        SupplierQuantityMath::scaled('1e3');
    }
}