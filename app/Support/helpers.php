<?php

use App\Enums\CurrencyCode;
use App\Support\Money;

if (! function_exists('money_major')) {
    function money_major(int $amountMinor, CurrencyCode|string $currency = 'PKR'): string
    {
        return Money::fromMinor($amountMinor, $currency)->formatMajor();
    }
}
