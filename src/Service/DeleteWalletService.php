<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\WalletHasUnfinishedTransactionsException;
use App\Exception\WalletNotEmptyException;
use App\Exception\WalletNotFoundException;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\WalletRepositoryInterface;

readonly class DeleteWalletService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
    ) {
    }

    public function deleteWallet(int $userId, int $walletId): void{
        $wallet = $this->walletRepository->findById($walletId);
        if (null === $wallet || $wallet->getUserId() !== $userId) {
            throw new WalletNotFoundException($walletId);
        }
        if(!$wallet->isEmpty()){
            throw new WalletNotEmptyException($walletId);
        }
        if($this->transactionRepository->hasUnfinishedTransactionsForWallet($walletId)){
            throw new WalletHasUnfinishedTransactionsException($walletId);
        }

        $this->walletRepository->delete($wallet);
    }
}
