<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\Currency;
use App\Service\ExchangeRateService;
use BcMath\Number;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExchangeRateServiceTest extends TestCase
{
    private ExchangeRateService $exchangeRateService;

    protected function setUp(): void
    {
        $this->exchangeRateService = new ExchangeRateService();
    }

    #[DataProvider('exchangeRateDataProvider')]
    public function testGetExchangeRate(
        Currency $currency,
        Number $expectedResult,
    ): void {
        $result = $this->exchangeRateService->getExchangeRate($currency);

        self::assertEquals($expectedResult, $result);
    }

    #[DataProvider('exchangeRateBetweenDataProvider')]
    public function testGetExchangeRateBetween(
        Currency $from,
        Currency $to,
        Number $expectedResult,
    ): void {
        $result = $this->exchangeRateService->getExchangeRateBetween($from, $to);

        self::assertEquals($expectedResult, $result);
    }

    public static function exchangeRateDataProvider(): Generator
    {
        yield 'PLN' => ['currency' => Currency::PLN, 'expectedResult' => new Number('1.0')];
        yield 'EUR' => ['currency' => Currency::EUR, 'expectedResult' => new Number('4.2389')];
        yield 'USD' => ['currency' => Currency::USD, 'expectedResult' => new Number('3.6467')];
        yield 'GBP' => ['currency' => Currency::GBP, 'expectedResult' => new Number('4.881')];
        yield 'JPY' => ['currency' => Currency::JPY, 'expectedResult' => new Number('0.0229')];
        yield 'CHF' => ['currency' => Currency::CHF, 'expectedResult' => new Number('4.6347')];
        yield 'HUF' => ['currency' => Currency::HUF, 'expectedResult' => new Number('0.0118')];
    }

    public static function exchangeRateBetweenDataProvider(): Generator
    {
        yield 'PLN to PLN' => [
            'from' => Currency::PLN,
            'to' => Currency::PLN,
            'expectedResult' => new Number('1.0'),
        ];
        yield 'EUR to PLN' => [
            'from' => Currency::EUR,
            'to' => Currency::PLN,
            'expectedResult' => new Number('4.2389'),
        ];
        yield 'PLN to EUR' => [
            'from' => Currency::PLN,
            'to' => Currency::EUR,
            'expectedResult' => new Number('0.2359102597'),
        ];
        yield 'USD to EUR' => [
            'from' => Currency::USD,
            'to' => Currency::EUR,
            'expectedResult' => new Number('0.8602939441'),
        ];
        yield 'GBP to CHF' => [
            'from' => Currency::GBP,
            'to' => Currency::CHF,
            'expectedResult' => new Number('1.0531425982'),
        ];
    }
}
