<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Transaction;
use App\Enum\Currency;
use App\Enum\TransactionStatus;
use BcMath\Number;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class TransactionTest extends TestCase
{
    public function testGetters(): void
    {
        $transaction = $this->makeTransaction();

        $this->assertNull($transaction->getId());
        $this->assertSame(1, $transaction->getFromWalletId());
        $this->assertSame(2, $transaction->getToWalletId());
        $this->assertEquals(new Number('100.00'), $transaction->getFromAmount());
        $this->assertEquals(new Number('90.00'), $transaction->getToAmount());
        $this->assertSame(Currency::PLN, $transaction->getFromCurrency());
        $this->assertSame(Currency::EUR, $transaction->getToCurrency());
        $this->assertEquals(new Number('0.02'), $transaction->getSpread());
        $this->assertEquals(new Number('0.22'), $transaction->getExchangeRate());
        $this->assertSame(TransactionStatus::PENDING, $transaction->getStatus());
        $this->assertFalse($transaction->requiresAntiFraudCheck());
        $this->assertNull($transaction->getAntiFraudCheckedAt());
    }

    public function testCreateSetsPendingStatus(): void
    {
        $transaction = $this->makeTransaction(requiresAntiFraudCheck: false);

        $this->assertSame(TransactionStatus::PENDING, $transaction->getStatus());
    }

    public function testCreateSetsFraudReviewStatus(): void
    {
        $transaction = $this->makeTransaction(requiresAntiFraudCheck: true);

        $this->assertSame(TransactionStatus::FRAUD_REVIEW, $transaction->getStatus());
    }

    public function testSetStatus(): void
    {
        $transaction = $this->makeTransaction();
        $transaction->setStatus(TransactionStatus::COMPLETED);

        $this->assertSame(TransactionStatus::COMPLETED, $transaction->getStatus());
    }

    public function testSetAntiFraudCheckedAt(): void
    {
        $transaction = $this->makeTransaction();
        $date = new DateTimeImmutable('2024-01-01 12:00:00');
        $transaction->setAntiFraudCheckedAt($date);

        $this->assertSame($date, $transaction->getAntiFraudCheckedAt());
    }

    public function testSetAntiFraudCheckedAtWithNull(): void
    {
        $transaction = $this->makeTransaction();
        $transaction->setAntiFraudCheckedAt(new DateTimeImmutable('2024-01-01 12:00:00'));
        $transaction->setAntiFraudCheckedAt(null);

        $this->assertNull($transaction->getAntiFraudCheckedAt());
    }

    public function testComplete(): void
    {
        $transaction = $this->makeTransaction();

        $transaction->complete();

        $this->assertSame(TransactionStatus::COMPLETED, $transaction->getStatus());
        $this->assertNull($transaction->getAntiFraudCheckedAt());
    }
    public function testCompleteWithAntiFraudCheck(): void
    {
        $transaction = $this->makeTransaction(requiresAntiFraudCheck: true);

        $before = new DateTimeImmutable();
        $transaction->complete();
        $after = new DateTimeImmutable();

        $this->assertSame(TransactionStatus::COMPLETED, $transaction->getStatus());
        $this->assertGreaterThanOrEqual($before, $transaction->getAntiFraudCheckedAt());
        $this->assertLessThanOrEqual($after, $transaction->getAntiFraudCheckedAt());
    }

    public function testReject(): void
    {
        $transaction = $this->makeTransaction();

        $transaction->reject();

        $this->assertSame(TransactionStatus::REJECTED, $transaction->getStatus());
        $this->assertNull($transaction->getAntiFraudCheckedAt());
    }
    public function testRejectWithAntiFraudCheck(): void
    {
        $transaction = $this->makeTransaction(requiresAntiFraudCheck: true);

        $before = new DateTimeImmutable();
        $transaction->reject();
        $after = new DateTimeImmutable();

        $this->assertSame(TransactionStatus::REJECTED, $transaction->getStatus());
        $this->assertGreaterThanOrEqual($before, $transaction->getAntiFraudCheckedAt());
        $this->assertLessThanOrEqual($after, $transaction->getAntiFraudCheckedAt());
    }

    public function testFailRefund(): void
    {
        $transaction = $this->makeTransaction();

        $transaction->failRefund();

        $this->assertSame(TransactionStatus::FAILED_REFUND, $transaction->getStatus());
    }

    private function makeTransaction(bool $requiresAntiFraudCheck = false): Transaction
    {
        return Transaction::create(
            fromWalletId: 1,
            toWalletId: 2,
            fromAmount: new Number('100.00'),
            toAmount: new Number('90.00'),
            fromCurrency: Currency::PLN,
            toCurrency: Currency::EUR,
            spread: new Number('0.02'),
            exchangeRate: new Number('0.22'),
            requiresAntiFraudCheck: $requiresAntiFraudCheck,
        );
    }
}
