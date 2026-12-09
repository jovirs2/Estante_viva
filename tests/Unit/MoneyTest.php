<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_parses_brazilian_and_plain_prices(): void
    {
        $this->assertSame(2990, Money::toCents('29,90'));
        $this->assertSame(129900, Money::toCents('1.299,00'));
        $this->assertSame(2990, Money::toCents('29.90'));
        $this->assertSame(1000, Money::toCents('R$ 10'));
        $this->assertNull(Money::toCents(''));
        $this->assertNull(Money::toCents('abc'));
    }

    public function test_it_formats_cents_as_reais(): void
    {
        $this->assertSame('R$ 29,90', Money::format(2990));
        $this->assertSame('R$ 1.299,00', Money::format(129900));
    }
}
