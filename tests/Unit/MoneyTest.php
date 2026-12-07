<?php

namespace Tests\Unit;

use App\Enums\CurrencyCode;
use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_major_string_to_paisa(): void
    {
        $money = Money::fromMajorString('3000.00', CurrencyCode::PKR);

        $this->assertSame(300000, $money->amountMinor);
        $this->assertSame('3000.00', $money->formatMajor());
    }

    public function test_it_rejects_negative_minor_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromMinor(-1, CurrencyCode::PKR);
    }

    public function test_it_rejects_currency_mismatch(): void
    {
        $pkr = Money::fromMinor(100, CurrencyCode::PKR);
        $usd = Money::fromMinor(100, CurrencyCode::USD);

        $this->expectException(InvalidArgumentException::class);

        $pkr->assertSameCurrency($usd);
    }

    public function test_equals_requires_same_currency_and_amount(): void
    {
        $left = Money::fromMinor(100, CurrencyCode::PKR);

        $this->assertTrue($left->equals(Money::fromMinor(100, CurrencyCode::PKR)));
        $this->assertFalse($left->equals(Money::fromMinor(200, CurrencyCode::PKR)));
        $this->assertFalse($left->equals(Money::fromMinor(100, CurrencyCode::USD)));
    }
}
