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
            ->expects($this->exactly(2))
            ->method('getBalance')
            ->willReturn(5000.0);
        $fromWallet
            ->method('getUserId')
            ->willReturn($userId);
        $fromWallet
            ->expects($this->once())
            ->method('setBalance')
            ->with(4000.0);
        $toWallet = $this->createMock(Wallet::class);
        $toWallet
            ->method('getCurrency')
            ->willReturn(Currency::EUR);
        $toWallet
            ->expects($this->once())
            ->method('getBalance')
            ->willReturn(100.0);
        $toWallet
            ->method('getUserId')
            ->willReturn($userId);
        $toWallet
            ->expects($this->once())
            ->method('setBalance')
            ->with(349.0);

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
            ->willReturn(0.25);

        $this->spreadService
            ->expects(self::once())
            ->method('calculateSpread')
            ->with(250.0, Currency::PLN, Currency::EUR)
            ->willReturn('1.00');

        $this->walletRepository
            ->expects(self::exactly(2))
            ->method('save')
            ->with($this->isInstanceOf(Wallet::class));

        $this->transactionRepository
            ->expects(self::once())
            ->method('save')
            ->with($this->isInstanceOf(Transaction::class));

        $transaction = $this->transferService->transfer($userId, 1, 2, '1000.00');

        self::assertSame(TransactionStatus::PENDING, $transaction->getStatus());
        self::assertFalse($transaction->requiresAntiFraudCheck());
        self::assertSame('1000.00', $transaction->getFromAmount());
        self::assertSame('249.0000', $transaction->getToAmount());
        self::assertSame('0.250000', $transaction->getExchangeRate());
        self::assertSame('1.00', $transaction->getSpread());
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
        $this->expectExceptionMessage('Wallet 99 not found.');

        $this->transferService->transfer(1, 99, 2, '100.00');
    }

    public function testTransferThrowsWhenToWalletNotFound(): void
    {
        $fromWallet = Wallet::create(1, Currency::PLN);
        $fromWallet->setBalance(200.0);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [99, null],
            ]);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessage('Wallet 99 not found.');

        $this->transferService->transfer(1, 1, 99, '100.00');
    }

    public function testTransferThrowsWhenFromWalletBlocked(): void
    {
        $userId = 1;
        $fromWallet = $this->createMock(Wallet::class);
        $fromWallet
            ->method('isBlocked')
            ->willReturn(true);
        $fromWallet
            ->method('getUserId')
            ->willReturn($userId);

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with(1)
            ->willReturn($fromWallet);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletBlockedException::class);
        $this->expectExceptionMessage('Wallet 1 is blocked.');

        $this->transferService->transfer(1, 1, 2, '100.00');
    }

    public function testTransferThrowsWhenToWalletBlocked(): void
    {
        $userId = 1;
        $fromWallet = $this->createMock(Wallet::class);
        $fromWallet
            ->method('getUserId')
            ->willReturn($userId);
        $fromWallet
            ->method('isBlocked')
            ->willReturn(false);
        $fromWallet
            ->method('getBalance')
            ->willReturn(200.0);

        $toWallet = $this->createMock(Wallet::class);
        $toWallet
            ->method('getUserId')
            ->willReturn($userId);
        $toWallet
            ->method('isBlocked')
            ->willReturn(true);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletBlockedException::class);
        $this->expectExceptionMessage('Wallet 2 is blocked.');

        $this->transferService->transfer(1, 1, 2, '100.00');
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
        $this->expectExceptionMessage('Wallet 1 not found.');

        $this->transferService->transfer(1, 1, 2, '100.00');
    }

    public function testTransferThrowsWhenToWalletBelongsToOtherUser(): void
    {
        $fromWallet = Wallet::create(1, Currency::PLN);
        $fromWallet->setBalance(200.0);
        $toWallet = Wallet::create(2, Currency::EUR);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessage('Wallet 2 not found.');

        $this->transferService->transfer(1, 1, 2, '100.00');
    }
    #[DataProvider('antiFraudDataProvider')]
    public function testAntiFraudCheckThresholds(
        string $fromAmount,
        Currency $fromCurrency,
        float $exchangeRate,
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
            ->willReturn(100000.0);
        $fromWallet
            ->method('getUserId')
            ->willReturn($userId);

        $toWallet = $this->createMock(Wallet::class);
        $toWallet
            ->method('getCurrency')
            ->willReturn(Currency::USD);
        $toWallet
            ->method('getBalance')
            ->willReturn(100.0);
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
                [$fromCurrency, Currency::USD, 1.0],
                [$fromCurrency, Currency::EUR, $exchangeRate],
            ]);

        $transaction = $this->transferService->transfer($userId, 1, 2, $fromAmount);

        self::assertSame($expectedResult, $transaction->requiresAntiFraudCheck());
    }

    public static function antiFraudDataProvider(): Generator
    {
        yield 'just under limit in EUR' => [
            'fromAmount' => '14999.99',
            'fromCurrency' => Currency::EUR,
            'exchangeRate' => 1.0,
            'expectedResult' => false,
        ];
        yield 'exactly limit in EUR' => [
            'fromAmount' => '15000.00',
            'fromCurrency' => Currency::EUR,
            'exchangeRate' => 1.0,
            'expectedResult' => false,
        ];
        yield 'just over limit in EUR' => [
            'fromAmount' => '15000.01',
            'fromCurrency' => Currency::EUR,
            'exchangeRate' => 1.0,
            'expectedResult' => true,
        ];
        yield 'under limit in CHF but over limit in EUR' => [
            'fromAmount' => '14000.00',
            'fromCurrency' => Currency::CHF,
            'exchangeRate' => 2.0,
            'expectedResult' => true,
        ];
    }

    public function testTransferThrowsWhenAmountExceedsBalance(): void {
        $userId = 1;
        $fromWallet = Wallet::create($userId, Currency::PLN);
        $fromWallet->setBalance(100.00);

        $toWallet = Wallet::create($userId, Currency::EUR);

        $this->walletRepository
            ->method('findById')
            ->willReturnMap([
                [1, $fromWallet],
                [2, $toWallet],
            ]);

        $this->transactionRepository->expects(self::never())->method('save');

        $this->expectException(WalletInsufficientFundsException::class);
        $this->expectExceptionMessage('Wallet 1 has insufficient funds.');

        $this->transferService->transfer($userId, 1, 2, '100.01');
    }
}
