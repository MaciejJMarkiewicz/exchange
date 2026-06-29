<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Wallet;
use App\Enum\Currency;
use App\Exception\WalletHasUnfinishedTransactionsException;
use App\Exception\WalletNotEmptyException;
use App\Exception\WalletNotFoundException;
use App\Repository\TransactionRepositoryInterface;
use App\Repository\WalletRepositoryInterface;
use App\Service\DeleteWalletService;
use BcMath\Number;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

#[AllowMockObjectsWithoutExpectations]
class DeleteWalletServiceTest extends TestCase
{
    private WalletRepositoryInterface $walletRepository;
    private TransactionRepositoryInterface $transactionRepository;
    private DeleteWalletService $deleteWalletService;

    protected function setUp(): void
    {
        $this->walletRepository = $this->createMock(WalletRepositoryInterface::class);
        $this->transactionRepository = $this->createMock(TransactionRepositoryInterface::class);
        $this->deleteWalletService = new DeleteWalletService($this->walletRepository, $this->transactionRepository);
    }


    public function testDeleteWalletSuccessfully(): void
    {
        $userId = 1;
        $walletId = 1;
        $wallet = $this->createWalletWithId($walletId, $userId, Currency::PLN);

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn($wallet);

        $this->transactionRepository
            ->expects(self::once())
            ->method('hasUnfinishedTransactionsForWallet')
            ->with($walletId)
            ->willReturn(false);

        $this->walletRepository
            ->expects(self::once())
            ->method('delete')
            ->with($wallet);

        $this->deleteWalletService->deleteWallet($userId, $walletId);
    }

    public function testDeleteWalletThrowsWhenWalletNotFound(): void
    {
        $walletId = 99;

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn(null);

        $this->walletRepository
            ->expects(self::never())
            ->method('delete');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet 99 not found.$/");

        $this->deleteWalletService->deleteWallet(1, $walletId);
    }

    public function testDeleteWalletThrowsWhenWalletBelongsToOtherUser(): void
    {
        $userId = 1;
        $walletId = 1;
        $wallet = $this->createWalletWithId($walletId, 2, Currency::PLN);

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn($wallet);

        $this->walletRepository
            ->expects(self::never())
            ->method('delete');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet 1 not found.$/");

        $this->deleteWalletService->deleteWallet($userId, $walletId);
    }

    public function testDeleteWalletThrowsWhenWalletNotEmpty(): void
    {
        $userId = 1;
        $walletId = 1;
        $wallet = $this->createWalletWithId($walletId, $userId, Currency::PLN);
        $wallet->setBalance(new Number('100.00'));

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn($wallet);

        $this->walletRepository
            ->expects(self::never())
            ->method('delete');

        $this->expectException(WalletNotEmptyException::class);
        $this->expectExceptionMessageMatches("/^Wallet 1 is not empty.$/");

        $this->deleteWalletService->deleteWallet($userId, $walletId);
    }

    public function testDeleteWalletThrowsWhenWalletHasUnfinishedTransactions(): void
    {
        $userId = 1;
        $walletId = 1;
        $wallet = $this->createWalletWithId($walletId, $userId, Currency::PLN);

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn($wallet);

        $this->transactionRepository
            ->expects(self::once())
            ->method('hasUnfinishedTransactionsForWallet')
            ->with($walletId)
            ->willReturn(true);

        $this->walletRepository
            ->expects(self::never())
            ->method('delete');

        $this->expectException(WalletHasUnfinishedTransactionsException::class);
        $this->expectExceptionMessageMatches("/^Wallet 1 has unfinished transactions.$/");

        $this->deleteWalletService->deleteWallet($userId, $walletId);
    }

    private function createWalletWithId(int $walletId, int $userId, Currency $currency): Wallet{
        $wallet = Wallet::create($userId, $currency);

        $reflection = new ReflectionClass($wallet);
        $property = $reflection->getProperty('id');
        $property->setValue($wallet, $walletId);

        return $wallet;
    }
}
