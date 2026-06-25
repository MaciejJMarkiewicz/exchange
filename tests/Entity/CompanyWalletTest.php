<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\CompanyWallet;
use App\Enum\Currency;
use BcMath\Number;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CompanyWalletTest extends TestCase
{
    public function testCreateInitialValues(): void
    {
        $wallet = CompanyWallet::create(Currency::EUR);

        $this->assertNull($wallet->getId());
        $this->assertSame(Currency::EUR, $wallet->getCurrency());
        $this->assertEquals(new Number('0.0000000000'), $wallet->getBalance());
    }

    public function testCreateSetsTimestamps(): void
    {
        $before = new DateTimeImmutable();
        $wallet = CompanyWallet::create(Currency::PLN);
        $after = new DateTimeImmutable();

        $this->assertGreaterThanOrEqual($before, $wallet->getCreatedAt());
        $this->assertLessThanOrEqual($after, $wallet->getCreatedAt());
        $this->assertGreaterThanOrEqual($before, $wallet->getUpdatedAt());
        $this->assertLessThanOrEqual($after, $wallet->getUpdatedAt());
    }

    public function testCreateSetsEqualCreatedAtAndUpdatedAt(): void
    {
        $wallet = CompanyWallet::create(Currency::USD);

        $this->assertSame($wallet->getCreatedAt(), $wallet->getUpdatedAt());
    }

    #[DataProvider('validAmountSetBalanceDataProvider')]
    public function testSetBalance(
        Number $balance
    ): void
    {
        $wallet = CompanyWallet::create(Currency::PLN);
        $wallet->setBalance($balance);

        $this->assertEquals($balance, $wallet->getBalance());
    }

    #[DataProvider('validAmountSetBalanceDataProvider')]
    public function testSetBalanceOverrideBalance(
        Number $balance
    ): void
    {
        $startBalance = new Number('100.0000000000');
        $wallet = CompanyWallet::create(Currency::PLN);
        $wallet->setBalance($startBalance);
        $wallet->setBalance($balance);

        $this->assertEquals($balance, $wallet->getBalance());
    }

    public static function validAmountSetBalanceDataProvider(): Generator
    {
        yield 'standard' => ['balance' => new Number('250.7500000000')];
        yield 'zero' => ['balance' => new Number('0.0000000000')];
        yield 'minimal' => ['balance' => new Number('0.0000000001')];
    }

    public function testGetCurrency(): void
    {
        foreach (Currency::cases() as $currency) {
            $wallet = CompanyWallet::create($currency);
            $this->assertSame($currency, $wallet->getCurrency());
        }
    }
}
