<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Transaction;
use App\Entity\Wallet;
use App\Enum\Currency;
use App\Enum\TransactionStatus;
use App\Exception\WalletBlockedException;
use App\Exception\WalletInsufficientFundsException;
use App\Exception\WalletNotFoundException;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use App\Service\ExchangeRateService;
use App\Service\SpreadService;
use App\Service\TransferService;
use BcMath\Number;
use Generator;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class TransferServiceTest extends TestCase
{
    private WalletRepositoryInterface $walletRepository;
    private TransactionRepositoryInterface $transactionRepository;
    private ExchangeRateService $exchangeRateService;
    private SpreadService $spreadService;
    private TransferService $transferService;

    protected function setUp(): void
    {
        $this->walletRepository = $this->createMock(WalletRepositoryInterface::class);
        $this->transactionRepository = $this->createMock(TransactionRepositoryInterface::class);
        $this->exchangeRateService = $this->createMock(ExchangeRateService::class);
        $this->spreadService = $this->createMock(SpreadService::class);

        $this->transferService = new TransferService(
            $this->walletRepository,
            $this->transactionRepository,
            $this->exchangeRateService,
            $this->spreadService,
        );
    }

    public function testTransferSuccessfully(): void
    {
        $userId = 1;
        $fromWallet = $this->createMock(Wallet::class);
        $fromWallet
            ->method('getCurrency')
            ->willReturn(Currency::PLN);
        $fromWallet
            ->method('getUserId')
            ->willReturn($userId);
        $fromWallet
            ->expects($this->once())
            ->method('debit')
            ->with(new Number('1000.0'));
        $toWallet = $this->createMock(Wallet::class);
        $toWallet
            ->method('getCurrency')
            ->willReturn(Currency::EUR);
        $toWallet
            ->method('getUserId')
            ->willReturn($userId);

        $this->walletRepository
            ->expects(self::exactly(2))
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->exchangeRateService
            ->expects(self::exactly(2))
            ->method('getExchangeRateBetween')
            ->with(Currency::PLN, Currency::EUR)
            ->willReturn(new Number('0.25'));

        $this->spreadService
            ->expects(self::once())
            ->method('calculateSpread')
            ->with(self::equalTo(new Number('250.0')), Currency::PLN, Currency::EUR)
            ->willReturn(new Number('1.00'));

        $this->walletRepository
            ->expects(self::once())
            ->method('save')
            ->with($this->isInstanceOf(Wallet::class));

        $this->transactionRepository
            ->expects(self::once())
            ->method('save')
            ->with($this->isInstanceOf(Transaction::class));

        $transaction = $this->transferService->transfer($userId, 1, 2, new Number('1000.00'));

        self::assertSame(TransactionStatus::PENDING, $transaction->getStatus());
        self::assertFalse($transaction->requiresAntiFraudCheck());
        self::assertEquals(new Number('1000.00'), $transaction->getFromAmount());
        self::assertEquals(new Number('249.0000'), $transaction->getToAmount());
        self::assertEquals(new Number('0.250000'), $transaction->getExchangeRate());
        self::assertEquals(new Number('1.00'), $transaction->getSpread());
        self::assertSame(Currency::PLN, $transaction->getFromCurrency());
        self::assertSame(Currency::EUR, $transaction->getToCurrency());
    }

    public function testTransferThrowsWhenFromWalletNotFound(): void
    {
        $this->walletRepository
            ->expects($this->once())
            ->method('findById')
            ->with(99)
            ->willReturn(null);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet 99 not found.$/");

        $this->transferService->transfer(1, 99, 2, new Number('100.00'));
    }

    public function testTransferThrowsWhenToWalletNotFound(): void
    {
        $fromWallet = Wallet::create(1, Currency::PLN);
        $fromWallet->setBalance(new Number('200.0'));

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [99, null],
            ]);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet 99 not found.$/");

        $this->transferService->transfer(1, 1, 99, new Number('100.00'));
    }

    public function testTransferThrowsWhenFromWalletBlocked(): void
    {
        $userId = 1;
        $fromWallet = Wallet::create($userId, Currency::PLN);
        $fromWallet->setIsBlocked(true);

        $toWallet = Wallet::create($userId, Currency::EUR);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->exchangeRateService
            ->method('getExchangeRateBetween')
            ->willReturn(new Number('0.25'));

        $this->spreadService
            ->method('calculateSpread')
            ->willReturn(new Number('1.00'));

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletBlockedException::class);

        $this->transferService->transfer(1, 1, 2, new Number('100.00'));
    }

    public function testTransferThrowsWhenFromWalletBelongsToOtherUser(): void
    {
        $fromWallet = Wallet::create(2, Currency::PLN);

        $this->walletRepository
            ->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($fromWallet);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet 1 not found.$/");

        $this->transferService->transfer(1, 1, 2, new Number('100.00'));
    }

    public function testTransferThrowsWhenToWalletBelongsToOtherUser(): void
    {
        $fromWallet = Wallet::create(1, Currency::PLN);
        $fromWallet->setBalance(new Number('200.0'));
        $toWallet = Wallet::create(2, Currency::EUR);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet 2 not found.$/");

        $this->transferService->transfer(1, 1, 2, new Number('100.00'));
    }
    #[DataProvider('antiFraudDataProvider')]
    public function testAntiFraudCheckThresholds(
        Number $fromAmount,
        Currency $fromCurrency,
        Number $exchangeRate,
        bool $expectedResult,
    ): void
    {
        $userId = 1;
        $fromWallet = $this->createMock(Wallet::class);
        $fromWallet
            ->method('getCurrency')
            ->willReturn($fromCurrency);
        $fromWallet
            ->method('getBalance')
            ->willReturn(new Number('100000.0'));
        $fromWallet
            ->method('getUserId')
            ->willReturn($userId);

        $toWallet = $this->createMock(Wallet::class);
        $toWallet
            ->method('getCurrency')
            ->willReturn(Currency::USD);
        $toWallet
            ->method('getBalance')
            ->willReturn(new Number('100.0'));
        $toWallet
            ->method('getUserId')
            ->willReturn($userId);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->exchangeRateService
            ->method('getExchangeRateBetween')
            ->willReturnMap([
                [$fromCurrency, Currency::USD, new Number('1.0')],
                [$fromCurrency, Currency::EUR, $exchangeRate],
            ]);

        $this->spreadService
            ->method('calculateSpread')
            ->willReturn(new Number('1.00'));

        $transaction = $this->transferService->transfer($userId, 1, 2, $fromAmount);

        self::assertSame($expectedResult, $transaction->requiresAntiFraudCheck());
    }

    public static function antiFraudDataProvider(): Generator
    {
        yield 'just under limit in EUR' => [
            'fromAmount' => new Number('14999.99'),
            'fromCurrency' => Currency::EUR,
            'exchangeRate' => new Number('1.0'),
            'expectedResult' => false,
        ];
        yield 'exactly limit in EUR' => [
            'fromAmount' => new Number('15000.00'),
            'fromCurrency' => Currency::EUR,
            'exchangeRate' => new Number('1.0'),
            'expectedResult' => false,
        ];
        yield 'just over limit in EUR' => [
            'fromAmount' => new Number('15000.01'),
            'fromCurrency' => Currency::EUR,
            'exchangeRate' => new Number('1.0'),
            'expectedResult' => true,
        ];
        yield 'under limit in CHF but over limit in EUR' => [
            'fromAmount' => new Number('14000.00'),
            'fromCurrency' => Currency::CHF,
            'exchangeRate' => new Number('2.0'),
            'expectedResult' => true,
        ];
    }

    public function testTransferThrowsWhenAmountExceedsBalance(): void {
        $userId = 1;
        $fromWallet = Wallet::create($userId, Currency::PLN);
        $fromWallet->setBalance(new Number('100.00'));

        $toWallet = Wallet::create($userId, Currency::EUR);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->exchangeRateService
            ->method('getExchangeRateBetween')
            ->willReturn(new Number('0.25'));

        $this->spreadService
            ->method('calculateSpread')
            ->willReturn(new Number('1.00'));

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletInsufficientFundsException::class);

        $this->transferService->transfer($userId, 1, 2, new Number('100.01'));
    }
}
