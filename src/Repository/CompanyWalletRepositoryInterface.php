<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CompanyWallet;
use App\Enum\Currency;
use BcMath\Number;

interface CompanyWalletRepositoryInterface
{
    public function findByCurrency(Currency $currency): ?CompanyWallet;

    /** @return CompanyWallet[] */
    public function findAll(): array;

    public function addToBalance(Currency $currency, Number $amount): void;
}
