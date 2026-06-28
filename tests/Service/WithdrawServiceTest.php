<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Wallet;
use App\Enum\Currency;
use App\Exception\WalletBlockedException;
use App\Exception\WalletNotFoundException;
use App\Repository\WalletRepositoryInterface;
use App\Service\WithdrawService;
use BcMath\Number;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

#[AllowMockObjectsWithoutExpectations]
class WithdrawServiceTest extends TestCase
{
    private WalletRepositoryInterface $walletRepository;
    private WithdrawService $withdrawService;

    protected function setUp(): void
    {
        $this->walletRepository = $this->createMock(WalletRepositoryInterface::class);
        $this->withdrawService = new WithdrawService($this->walletRepository);
    }


    public function testWithdrawSuccessfully(): void
    {
        $userId = 1;
        $walletId = 1;
        $wallet = $this->createWalletWithId($walletId, $userId, Currency::PLN);
        $wallet->setBalance(new Number('600.0000000000'));

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn($wallet);

        $this->walletRepository
            ->expects(self::once())
            ->method('save')
            ->with($wallet);

        $result = $this->withdrawService->withdraw($userId, $walletId, new Number('500.00'));

        self::assertEquals(new Number('100.0000000000'), $result->getBalance());
        self::assertNotNull($result->getLastActivityAt());
    }

    public function testWithdrawThrowsWhenWalletNotFound(): void
    {
        $walletId = 99;
        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn(null);

        $this->walletRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet {$walletId} not found.$/");

        $this->withdrawService->withdraw(1, $walletId, new Number('100.00'));
    }

    public function testWithdrawThrowsWhenWalletBelongsToOtherUser(): void
    {
        $walletId = 1;
        $wallet = $this->createWalletWithId($walletId, 2, Currency::PLN);

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn($wallet);

        $this->walletRepository->expects(self::never())->method('save');

        $this->expectException(WalletNotFoundException::class);
        $this->expectExceptionMessageMatches("/^Wallet {$walletId} not found.$/");

        $this->withdrawService->withdraw(1, $walletId, new Number('100.00'));
    }

    public function testWithdrawThrowsWhenWalletIsBlocked(): void
    {
        $userId = 1;
        $walletId = 1;
        $wallet = $this->createWalletWithId($walletId, $userId, Currency::PLN);
        $wallet->setIsBlocked(true);

        $this->walletRepository
            ->expects(self::once())
            ->method('findById')
            ->with($walletId)
            ->willReturn($wallet);

        $this->walletRepository->expects(self::never())->method('save');

        $this->expectException(WalletBlockedException::class);
        $this->expectExceptionMessageMatches("/^Wallet {$walletId} is blocked.$/");

        $this->withdrawService->withdraw($userId, $walletId, new Number('100.00'));
    }

    private function createWalletWithId(int $walletId, int $userId, Currency $currency): Wallet{
        $wallet = Wallet::create($userId, $currency);

        $reflection = new ReflectionClass($wallet);
        $property = $reflection->getProperty('id');
        $property->setValue($wallet, $walletId);

        return $wallet;
    }
}
