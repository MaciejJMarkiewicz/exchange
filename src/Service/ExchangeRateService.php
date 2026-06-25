<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\Currency;
use BcMath\Number;

class ExchangeRateService
{
    private const int SCALE = 10;
    public function getExchangeRate(Currency $currency): Number
    {
        return match ($currency) {
            Currency::PLN => new Number('1.0'),
            Currency::EUR => new Number('4.2389'),
            Currency::USD => new Number('3.6467'),
            Currency::GBP => new Number('4.881'),
            Currency::JPY => new Number('0.0229'),
            Currency::CHF => new Number('4.6347'),
            Currency::HUF => new Number('0.0118'),
        };
    }

    public function getExchangeRateBetween(Currency $from, Currency $to): Number
    {
        return $this->getExchangeRate($from)->div($this->getExchangeRate($to), self::SCALE);
    }
}
