<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Wallet;
use App\Enum\Currency;
use App\Exception\WalletInsufficientFundsException;
use DateTimeImmutable;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WalletTest extends TestCase
{
    public function testGetters(): void
    {
        $wallet = Wallet::create(userId: 5, currency: Currency::EUR);

        $this->assertNull($wallet->getId());
        $this->assertSame(5, $wallet->getUserId());
        $this->assertSame(Currency::EUR, $wallet->getCurrency());
        $this->assertSame(0.0, $wallet->getBalance());
        $this->assertFalse($wallet->isBlocked());
        $this->assertNull($wallet->getLastActivityAt());
    }

    public function testSetBalance(): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance(150.50);

        $this->assertSame(150.50, $wallet->getBalance());
    }

    public function testSetIsBlocked(): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setIsBlocked(true);

        $this->assertTrue($wallet->isBlocked());
    }

    public function testSetLastActivityAt(): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $date = new DateTimeImmutable('2024-06-01 10:00:00');
        $wallet->setLastActivityAt($date);

        $this->assertSame($date, $wallet->getLastActivityAt());
    }

    public function testSetLastActivityAtWithNull(): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setLastActivityAt(new DateTimeImmutable('2024-06-01 10:00:00'));
        $wallet->setLastActivityAt(null);

        $this->assertNull($wallet->getLastActivityAt());
    }

    public function testCredit(): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);

        $before = new DateTimeImmutable();
        $wallet->credit(100.0);
        $after = new DateTimeImmutable();

        $this->assertSame(100.0, $wallet->getBalance());
        $this->assertGreaterThanOrEqual($before, $wallet->getLastActivityAt());
        $this->assertLessThanOrEqual($after, $wallet->getLastActivityAt());
    }

    #[DataProvider('invalidAmountDataProvider')]
    public function testCreditWithInvalidAmount(
        float $amount
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount must be positive.');

        $wallet->credit($amount);
    }

    public function testDebit(): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance(100.0);

        $before = new DateTimeImmutable();
        $wallet->debit(0.01);
        $after = new DateTimeImmutable();

        $this->assertSame(99.99, $wallet->getBalance());
        $this->assertGreaterThanOrEqual($before, $wallet->getLastActivityAt());
        $this->assertLessThanOrEqual($after, $wallet->getLastActivityAt());
    }

    #[DataProvider('invalidAmountDataProvider')]
    public function testDebitWithInvalidAmount(
        float $amount
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount must be positive.');

        $wallet->debit($amount);
    }

    public static function invalidAmountDataProvider(): Generator
    {
        yield 'zero amount' => ['amount' => 0.00];
        yield 'negative amount' => ['amount' => -0.01];
    }

    public function testDebitThrowsWhenInsufficientFunds(): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance(100.0);

        $this->expectException(WalletInsufficientFundsException::class);

        $wallet->debit(100.01);
    }
}
