<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Transaction;
use App\Enum\Currency;
use App\Exception\WalletBlockedException;
use App\Exception\WalletInsufficientFundsException;
use App\Exception\WalletNotFoundException;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\WalletRepositoryInterface;

readonly class TransferService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private ExchangeRateService $exchangeRateService,
        private SpreadService $spreadService,
    ) {
    }

    public function transfer(
        int $userId,
        int $fromWalletId,
        int $toWalletId,
        string $fromAmount,
    ): Transaction {
        $fromWallet = $this->walletRepository->findById($fromWalletId);
        if (null === $fromWallet || $fromWallet->getUserId() !== $userId) {
            throw new WalletNotFoundException($fromWalletId);
        }
        if ($fromWallet->isBlocked()) {
            throw new WalletBlockedException($fromWalletId);
        }
        if ($fromWallet->getBalance() < (float) $fromAmount) {
            throw new WalletInsufficientFundsException($fromWalletId);
        }

        $toWallet = $this->walletRepository->findById($toWalletId);
        if (null === $toWallet || $toWallet->getUserId() !== $userId) {
            throw new WalletNotFoundException($toWalletId);
        }
        if ($toWallet->isBlocked()) {
            throw new WalletBlockedException($toWalletId);
        }

        $fromCurrency = $fromWallet->getCurrency();
        $toCurrency = $toWallet->getCurrency();

        $exchangeRate = $this->exchangeRateService->getExchangeRateBetween($fromCurrency, $toCurrency);
        $rawToAmount = (float) $fromAmount * $exchangeRate;
        $spread = $this->spreadService->calculateSpread($rawToAmount, $fromCurrency, $toCurrency);
        $toAmount = $rawToAmount - (float) $spread;

        $toAmountFormatted = number_format($toAmount, 4, '.', '');

        $fromWallet->setBalance($fromWallet->getBalance() - (float) $fromAmount);
        $toWallet->setBalance($toWallet->getBalance() + (float) $toAmountFormatted);

        $this->walletRepository->save($fromWallet);
        $this->walletRepository->save($toWallet);

        $antiFraudExchangeRate = $this->exchangeRateService->getExchangeRateBetween($fromCurrency, Currency::EUR);
        $antiFraudAmount = (float) $fromAmount * $antiFraudExchangeRate;

        $transaction = Transaction::create(
            fromWalletId: $fromWalletId,
            toWalletId: $toWalletId,
            fromAmount: $fromAmount,
            toAmount: $toAmountFormatted,
            fromCurrency: $fromCurrency,
            toCurrency: $toCurrency,
            spread: $spread,
            exchangeRate: number_format($exchangeRate, 6, '.', ''),
            requiresAntiFraudCheck: $antiFraudAmount > 15_000,
        );

        $this->transactionRepository->save($transaction);

        return $transaction;
    }
}
