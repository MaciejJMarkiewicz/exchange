<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Transaction;
use App\Enum\TransactionStatus;
use App\Exception\WalletBlockedException;
use App\Exception\WalletNotFoundException;
use App\Repository\CompanyWalletRepositoryInterface;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use DateTimeImmutable;

final readonly class TransactionProcessorService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private CompanyWalletRepositoryInterface $companyWalletRepository,
    ) {
    }

    public function complete(Transaction $transaction): void
    {
        try{
            $toWallet = $this->walletRepository->findById($transaction->getToWalletId());
            if(null === $toWallet){
                throw new WalletNotFoundException($transaction->getToWalletId());
            }

            $toWallet->credit((float) $transaction->getToAmount());
            $this->walletRepository->save($toWallet);

            $this->companyWalletRepository->addToBalance($transaction->getToCurrency(), $transaction->getSpread());

            $transaction->setStatus(TransactionStatus::COMPLETED);

            if ($transaction->requiresAntiFraudCheck()) {
                $transaction->setAntiFraudCheckedAt(new DateTimeImmutable());
            }

            $this->transactionRepository->save($transaction);

        }catch (WalletNotFoundException | WalletBlockedException $e){
            $this->reject($transaction);
        }
    }

    public function reject(Transaction $transaction): void
    {
        try{
            $fromWallet = $this->walletRepository->findById($transaction->getFromWalletId());
            if (null === $fromWallet) {
                throw new WalletNotFoundException($transaction->getFromWalletId());
            }

            $fromWallet->credit((float) $transaction->getFromAmount());
            $this->walletRepository->save($fromWallet);
            $transaction->setStatus(TransactionStatus::REJECTED);

            if ($transaction->requiresAntiFraudCheck()) {
                $transaction->setAntiFraudCheckedAt(new DateTimeImmutable());
            }

        }catch (WalletNotFoundException | WalletBlockedException $e){
            $transaction->setStatus(TransactionStatus::FAILED_REFUND);
        }
        $this->transactionRepository->save($transaction);
    }
}
