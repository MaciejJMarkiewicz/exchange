<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Currency;
use App\Exception\WalletBlockedException;
use App\Exception\WalletInsufficientFundsException;
use DateTimeImmutable;
use InvalidArgumentException;
use BCMath\Number;

class Wallet
{
    public function __construct(
        private ?int $id,
        private readonly int $userId,
        private readonly Currency $currency,
        private Number $balance,
        private bool $isBlocked,
        private ?DateTimeImmutable $lastActivityAt,
        private readonly DateTimeImmutable $createdAt,
    ) {
    }

    public static function create(int $userId, Currency $currency): self
    {
        return new self(
            id: null,
            userId: $userId,
            currency: $currency,
            balance: new Number('0.0000000000'),
            isBlocked: false,
            lastActivityAt: null,
            createdAt: new DateTimeImmutable(),
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function getBalance(): Number
    {
        return $this->balance;
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked;
    }

    public function getLastActivityAt(): ?DateTimeImmutable
    {
        return $this->lastActivityAt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setBalance(Number $balance): void
    {
        $this->balance = $balance;
    }

    public function credit(Number $amount): void
    {
        $this->assertIsBlocked();
        $this->assertPositiveAmount($amount);

        $this->balance += $amount;
        $this->touch();
    }

    public function debit(Number $amount): void
    {
        $this->assertIsBlocked();
        $this->assertPositiveAmount($amount);

        if ($this->balance < $amount) {
            throw new WalletInsufficientFundsException((int) $this->id);
        }

        $this->balance -= $amount;
        $this->touch();
    }

    public function setIsBlocked(bool $isBlocked): void
    {
        $this->isBlocked = $isBlocked;
    }

    public function setLastActivityAt(?DateTimeImmutable $lastActivityAt): void
    {
        $this->lastActivityAt = $lastActivityAt;
    }

    private function touch(): void
    {
        $this->lastActivityAt = new DateTimeImmutable();
    }

    private function assertIsBlocked(): void
    {
        if ($this->isBlocked) {
            throw new WalletBlockedException((int) $this->id);
        }
    }

    private function assertPositiveAmount(Number $amount): void
    {
        if($amount <= 0){
            throw new InvalidArgumentException('Amount must be positive.');
        }
    }

    public function isEmpty(): bool
    {
        return $this->balance < new Number('0.01');
    }
}
