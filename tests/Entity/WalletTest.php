<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Wallet;
use App\Enum\Currency;
use App\Exception\WalletInsufficientFundsException;
use BcMath\Number;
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
        $this->assertEquals(new Number('0.0'), $wallet->getBalance());
        $this->assertFalse($wallet->isBlocked());
        $this->assertNull($wallet->getLastActivityAt());
    }

    public function testSetBalance(): void
    {
        $balance = new Number('150.50');
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance($balance);

        $this->assertEquals($balance, $wallet->getBalance());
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

    #[DataProvider('validAmountCreditDataProvider')]
    public function testCredit(
        Number $balance,
        Number $credit,
        Number $expectedBalance,
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance($balance);

        $before = new DateTimeImmutable();
        $wallet->credit($credit);
        $after = new DateTimeImmutable();

        $this->assertEquals($expectedBalance, $wallet->getBalance());
        $this->assertGreaterThanOrEqual($before, $wallet->getLastActivityAt());
        $this->assertLessThanOrEqual($after, $wallet->getLastActivityAt());
    }

    public static function validAmountCreditDataProvider(): Generator
    {
        yield 'standard' => [
            'balance' => new Number('100.0000000000'),
            'credit' => new Number('100.0000000000'),
            'expectedBalance' => new Number('200.0000000000'),
        ];
        yield 'credit to empty wallet' => [
            'balance' => new Number('0.0000000000'),
            'credit' => new Number('50.0000000000'),
            'expectedBalance' => new Number('50.0000000000'),
        ];
        yield 'minimal credit' => [
            'balance' => new Number('100000000.0000000000'),
            'credit' => new Number('0.0000000001'),
            'expectedBalance' => new Number('100000000.0000000001'),
        ];
        yield 'minimal balance with big credit' => [
            'balance' => new Number('0.0000000001'),
            'credit' => new Number('100000000.0000000000'),
            'expectedBalance' => new Number('100000000.0000000001'),
        ];
    }

    #[DataProvider('invalidAmountDataProvider')]
    public function testCreditWithInvalidAmount(
        Number $amount
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches("/^Amount must be positive.$/");

        $wallet->credit($amount);
    }

    #[DataProvider('validAmountDebitDataProvider')]
    public function testDebit(
        Number $balance,
        Number $debit,
        Number $expectedBalance,
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance($balance);

        $before = new DateTimeImmutable();
        $wallet->debit($debit);
        $after = new DateTimeImmutable();

        $this->assertEquals($expectedBalance, $wallet->getBalance());
        $this->assertGreaterThanOrEqual($before, $wallet->getLastActivityAt());
        $this->assertLessThanOrEqual($after, $wallet->getLastActivityAt());
    }

    public static function validAmountDebitDataProvider(): Generator
    {
        yield 'minimal amount' => [
            'balance' => new Number('10.0000000000'),
            'debit' => new Number('0.0000000001'),
            'expectedBalance' => new Number('9.9999999999'),
        ];
        yield 'whole balance' => [
            'balance' => new Number('100.0000000000'),
            'debit' => new Number('100.0000000000'),
            'expectedBalance' => new Number('0.0000000000'),
        ];
        yield 'big balance with big debit' => [
            'balance' => new Number('100000000.0000000001'),
            'debit' => new Number('100000000.0000000000'),
            'expectedBalance' => new Number('0.0000000001'),
        ];
        yield 'big balance with minimal debit' => [
            'balance' => new Number('100000000.0000000001'),
            'debit' => new Number('0.0000000001'),
            'expectedBalance' => new Number('100000000.0000000000'),
        ];
    }

    #[DataProvider('invalidAmountDataProvider')]
    public function testDebitWithInvalidAmount(
        Number $amount
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches("/^Amount must be positive.$/");

        $wallet->debit($amount);
    }

    public static function invalidAmountDataProvider(): Generator
    {
        yield 'zero amount' => ['amount' => new Number('0.0000000000')];
        yield 'negative amount' => ['amount' => new Number('-0.0000000001')];
    }

    #[DataProvider('insufficientAmountDataProvider')]
    public function testDebitThrowsWhenInsufficientFunds(
        Number $balance,
        Number $debit,
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance($balance);

        $this->expectException(WalletInsufficientFundsException::class);

        $wallet->debit($debit);
    }

    public static function insufficientAmountDataProvider(): Generator
    {
        yield 'from zero balance' => [
            'balance' => new Number('0.0000000000'),
            'debit' => new Number('0.0000000001'),
        ];
        yield 'debit minimally greater than balance' => [
            'balance' => new Number('100.0000000000'),
            'debit' => new Number('100.0000000001'),
        ];
    }

    #[DataProvider('underMinimumBalanceProvider')]
    public function isEmptyReturnsTrueWhenBalanceIsUnderMinimum(
        Number $balance,
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance($balance);

        $this->assertTrue($wallet->isEmpty());
    }

    public static function underMinimumBalanceProvider(): Generator
    {
        yield 'zero' => ['balance' =>  new Number('0.0000000000')];
        yield 'just below limit' => ['balance' =>  new Number('0.0099999999')];
    }

    #[DataProvider('equalOrOverMinimumBalanceProvider')]
    public function testIsEmptyReturnsFalseWhenBalanceIsOverMinimum(
        Number $balance
    ): void
    {
        $wallet = Wallet::create(userId: 1, currency: Currency::PLN);
        $wallet->setBalance($balance);

        $this->assertFalse($wallet->isEmpty());
    }

    public static function equalOrOverMinimumBalanceProvider(): Generator
    {
        yield 'standard' => ['balance' => new Number('100.0000000000')];
        yield 'exact limit' => ['balance' => new Number('0.0100000000')];
        yield 'just above limit' => ['balance' => new Number('0.0100000001')];
    }
}
