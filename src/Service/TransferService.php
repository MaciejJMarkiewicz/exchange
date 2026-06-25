<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Transaction;
use App\Enum\Currency;
use App\Exception\WalletNotFoundException;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use BcMath\Number;

readonly class TransferService
{
    private const int SCALE = 10;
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
        Number $fromAmount,
    ): Transaction {
        $fromWallet = $this->walletRepository->findById($fromWalletId);
        if (null === $fromWallet || $fromWallet->getUserId() !== $userId) {
            throw new WalletNotFoundException($fromWalletId);
        }

        $toWallet = $this->walletRepository->findById($toWalletId);
        if (null === $toWallet || $toWallet->getUserId() !== $userId) {
            throw new WalletNotFoundException($toWalletId);
        }

        $fromCurrency = $fromWallet->getCurrency();
        $toCurrency = $toWallet->getCurrency();

        $exchangeRate = $this->exchangeRateService->getExchangeRateBetween($fromCurrency, $toCurrency);
        $rawToAmount = $fromAmount->mul($exchangeRate, self::SCALE);
        $spread = $this->spreadService->calculateSpread($rawToAmount, $fromCurrency, $toCurrency);
        $toAmount = $rawToAmount - $spread;

        $fromWallet->debit($fromAmount);
        $this->walletRepository->save($fromWallet);

        $antiFraudExchangeRate = $this->exchangeRateService->getExchangeRateBetween($fromCurrency, Currency::EUR);
        $antiFraudAmount = $fromAmount->mul($antiFraudExchangeRate, self::SCALE);
        $requiresAntiFraudCheck = $antiFraudAmount->compare(new Number('15000'), self::SCALE) > 0;

        $transaction = Transaction::create(
            fromWalletId: $fromWalletId,
            toWalletId: $toWalletId,
            fromAmount: $fromAmount,
            toAmount: $toAmount,
            fromCurrency: $fromCurrency,
            toCurrency: $toCurrency,
            spread: $spread,
            exchangeRate: $exchangeRate,
            requiresAntiFraudCheck: $requiresAntiFraudCheck,
        );

        $this->transactionRepository->save($transaction);

        return $transaction;
    }
}
