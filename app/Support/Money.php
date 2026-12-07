<?php

namespace App\Support;

use App\Enums\CurrencyCode;
use InvalidArgumentException;

/**
 * Immutable money value in integer minor units.
 * Never use floats for financial amounts.
 */
final class Money
{
    public function __construct(
        public readonly int $amountMinor,
        public readonly CurrencyCode $currency,
    ) {
        if ($this->amountMinor < 0) {
            throw new InvalidArgumentException('Money amount cannot be negative.');
        }
    }

    public static function fromMinor(int $amountMinor, CurrencyCode|string $currency): self
    {
        return new self(
            $amountMinor,
            $currency instanceof CurrencyCode ? $currency : CurrencyCode::from($currency),
        );
    }

    /**
     * Convert major units (e.g. rupees) expressed as a decimal string into minor units.
     * Example: Money::fromMajorString('3000.00', CurrencyCode::PKR) => 300000 paisa.
     */
    public static function fromMajorString(string $majorAmount, CurrencyCode|string $currency): self
    {
        $currency = $currency instanceof CurrencyCode ? $currency : CurrencyCode::from($currency);

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $majorAmount)) {
            throw new InvalidArgumentException('Major amount must be a non-negative decimal with up to 2 places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $majorAmount, 2), 2, '0');
        $fraction = str_pad($fraction, 2, '0');

        $minor = ((int) $whole * $currency->minorUnitFactor()) + (int) $fraction;

        return new self($minor, $currency);
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency
            && $this->amountMinor === $other->amountMinor;
    }

    public function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException(sprintf(
                'Currency mismatch: %s vs %s.',
                $this->currency->value,
                $other->currency->value,
            ));
        }
    }

    public function formatMajor(): string
    {
        $factor = $this->currency->minorUnitFactor();
        $whole = intdiv($this->amountMinor, $factor);
        $fraction = $this->amountMinor % $factor;

        return sprintf('%d.%02d', $whole, $fraction);
    }
}
