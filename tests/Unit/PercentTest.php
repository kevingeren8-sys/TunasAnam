<?php

namespace Tests\Unit;

use App\Support\Percent;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PercentTest extends TestCase
{
    public function test_parses_comma_and_dot_decimals_to_basis_points(): void
    {
        $this->assertSame(2000, Percent::toBasisPoints('20'));
        $this->assertSame(3250, Percent::toBasisPoints('32,5'));
        $this->assertSame(1775, Percent::toBasisPoints('17.75'));
        $this->assertSame(0, Percent::toBasisPoints('0'));
    }

    public function test_rejects_more_than_two_decimals(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Percent::toBasisPoints('12,345');
    }

    public function test_formats_basis_points(): void
    {
        $this->assertSame('32,5%', Percent::format(3250));
        $this->assertSame('20%', Percent::format(2000));
        $this->assertSame('17,75%', Percent::format(1775));
        $this->assertSame('0,05%', Percent::format(5));
    }

    public function test_discount_rounds_half_up_to_whole_rupiah(): void
    {
        $this->assertSame(80000, Percent::discount(100000, 2000));
        $this->assertSame(236250, Percent::discount(350000, 3250));
        $this->assertSame(6834, Percent::discount(10333, 3386)); // 6834.25... -> 6834
    }
}
