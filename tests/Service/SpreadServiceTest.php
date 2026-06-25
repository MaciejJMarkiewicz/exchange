<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\Currency;
use App\Service\SpreadService;
use BcMath\Number;
use Generator;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class SpreadServiceTest extends TestCase
{
    private SpreadService $spreadService;

    protected function setUp(): void
    {
        $this->spreadService = new SpreadService();
    }

    #[DataProvider('calculateSpreadDataProvider')]
    public function testCalculateSpread(
        Number $price,
        Currency $fromCurrency,
        Currency $toCurrency,
        Number $expectedResult,
    ): void {
        $result = $this->spreadService->calculateSpread($price, $fromCurrency, $toCurrency);

        self::assertEquals($expectedResult, $result);
    }

    public static function calculateSpreadDataProvider(): Generator
    {
        yield 'USD to USD (same currency, no conversion)' => [
            'price' => new Number('100.0'),
            'fromCurrency' => Currency::USD,
            'toCurrency' => Currency::USD,
            'expectedResult' => new Number('0.00'),
        ];
        yield 'PLN to PLN (same currency, no conversion)' => [
            'price' => new Number('100.0'),
            'fromCurrency' => Currency::PLN,
            'toCurrency' => Currency::PLN,
            'expectedResult' => new Number('0.00'),
        ];
        yield 'HUF to HUF (same currency, no conversion)' => [
            'price' => new Number('100.0'),
            'fromCurrency' => Currency::HUF,
            'toCurrency' => Currency::HUF,
            'expectedResult' => new Number('0.00'),
        ];
        yield 'USD to EUR' => [
            'price' => new Number('100.0'),
            'fromCurrency' => Currency::USD,
            'toCurrency' => Currency::EUR,
            'expectedResult' => new Number('0.5128205100'),
        ];
        yield 'GBP to CHF' => [
            'price' => new Number('100.0'),
            'fromCurrency' => Currency::GBP,
            'toCurrency' => Currency::CHF,
            'expectedResult' => new Number('0.6060606000'),
        ];
        yield 'HUF to JPY' => [
            'price' => new Number('100.0'),
            'fromCurrency' => Currency::HUF,
            'toCurrency' => Currency::JPY,
            'expectedResult' => new Number('0.8695652100'),
        ];
        yield 'HUF to PLN' => [
            'price' => new Number('50.0'),
            'fromCurrency' => Currency::HUF,
            'toCurrency' => Currency::PLN,
            'expectedResult' => new Number('0.5263157850'),
        ];
        yield 'USD to EUR with higher price' => [
            'price' => new Number('200.0'),
            'fromCurrency' => Currency::USD,
            'toCurrency' => Currency::EUR,
            'expectedResult' => new Number('1.0256410200'),
        ];
    }
}
