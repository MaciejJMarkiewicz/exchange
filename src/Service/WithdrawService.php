<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Wallet;
use App\Exception\WalletNotFoundException;
use App\Repository\WalletRepositoryInterface;
use BcMath\Number;

readonly class WithdrawService{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
    ) {
    }

    public function withdraw(int $userId, int $walletId, Number $amount): Wallet
    {
        $wallet = $this->walletRepository->findById($walletId);
        if (null === $wallet || $wallet->getUserId() !== $userId) {
            throw new WalletNotFoundException($walletId);
        }

        $wallet->debit($amount);
        $this->walletRepository->save($wallet);

        return $wallet;
    }
}
