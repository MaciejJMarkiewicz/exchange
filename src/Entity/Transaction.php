<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Currency;
use App\Enum\TransactionStatus;
use BcMath\Number;
use DateTimeImmutable;

class Transaction
{
    public function __construct(
        private ?int $id,
        private readonly int $fromWalletId,
        private readonly int $toWalletId,
        private readonly Number $fromAmount,
        private readonly Number $toAmount,
        private readonly Currency $fromCurrency,
        private readonly Currency $toCurrency,
        private readonly Number $spread,
        private readonly Number $exchangeRate,
        private TransactionStatus $status,
        private readonly bool $requiresAntiFraudCheck,
        private ?DateTimeImmutable $antiFraudCheckedAt,
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(
        int $fromWalletId,
        int $toWalletId,
        Number $fromAmount,
        Number $toAmount,
        Currency $fromCurrency,
        Currency $toCurrency,
        Number $spread,
        Number $exchangeRate,
        bool $requiresAntiFraudCheck,
    ): self {
        return new self(
            id: null,
            fromWalletId: $fromWalletId,
            toWalletId: $toWalletId,
            fromAmount: $fromAmount,
            toAmount: $toAmount,
            fromCurrency: $fromCurrency,
            toCurrency: $toCurrency,
            spread: $spread,
            exchangeRate: $exchangeRate,
            status: $requiresAntiFraudCheck
                ? TransactionStatus::FRAUD_REVIEW
                : TransactionStatus::PENDING,
            requiresAntiFraudCheck: $requiresAntiFraudCheck,
            antiFraudCheckedAt: null,
            createdAt: new DateTimeImmutable(),
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFromWalletId(): int
    {
        return $this->fromWalletId;
    }

    public function getToWalletId(): int
    {
        return $this->toWalletId;
    }

    public function getFromAmount(): Number
    {
        return $this->fromAmount;
    }

    public function getToAmount(): Number
    {
        return $this->toAmount;
    }

    public function getFromCurrency(): Currency
    {
        return $this->fromCurrency;
    }

    public function getToCurrency(): Currency
    {
        return $this->toCurrency;
    }

    public function getSpread(): Number
    {
        return $this->spread;
    }

    public function getExchangeRate(): Number
    {
        return $this->exchangeRate;
    }

    public function getStatus(): TransactionStatus
    {
        return $this->status;
    }

    public function requiresAntiFraudCheck(): bool
    {
        return $this->requiresAntiFraudCheck;
    }

    public function getAntiFraudCheckedAt(): ?DateTimeImmutable
    {
        return $this->antiFraudCheckedAt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setStatus(TransactionStatus $status): void
    {
        $this->status = $status;
    }

    public function setAntiFraudCheckedAt(?DateTimeImmutable $antiFraudCheckedAt): void
    {
        $this->antiFraudCheckedAt = $antiFraudCheckedAt;
    }

    public function complete(): void
    {
        $this->status = TransactionStatus::COMPLETED;

        if ($this->requiresAntiFraudCheck()) {
            $this->antiFraudCheckedAt = new DateTimeImmutable();
        }
    }

    public function reject(): void
    {
        $this->status = TransactionStatus::REJECTED;

        if ($this->requiresAntiFraudCheck()) {
            $this->antiFraudCheckedAt = new DateTimeImmutable();
        }
    }

    public function failRefund(): void
    {
        $this->status = TransactionStatus::FAILED_REFUND;
    }
}
