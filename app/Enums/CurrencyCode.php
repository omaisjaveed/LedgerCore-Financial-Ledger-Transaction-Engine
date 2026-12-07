<?php

namespace App\Enums;

enum CurrencyCode: string
{
    case PKR = 'PKR';
    /** Reserved for future multi-currency support; Phase 1 demo uses PKR only. */
    case USD = 'USD';

    /**
     * Number of minor units in one major unit.
     * PKR: 1 rupee = 100 paisa.
     */
    public function minorUnitFactor(): int
    {
        return match ($this) {
            self::PKR, self::USD => 100,
        };
    }

    public function minorUnitName(): string
    {
        return match ($this) {
            self::PKR => 'paisa',
            self::USD => 'cent',
        };
    }
}
