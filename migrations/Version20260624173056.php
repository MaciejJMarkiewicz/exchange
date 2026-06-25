<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260624173056 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migrate all financial columns to DECIMAL(24,10) for precise financial calculations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<SQL
            ALTER TABLE `wallets`
                CHANGE `balance` `balance` DECIMAL(24, 10) NOT NULL DEFAULT 0
            SQL);

        $this->addSql(<<<SQL
            ALTER TABLE `company_wallets`
                CHANGE `balance` `balance` DECIMAL(24, 10) NOT NULL DEFAULT 0
            SQL);

        $this->addSql(<<<SQL
            ALTER TABLE `transactions`
                CHANGE `from_amount` `from_amount` DECIMAL(24, 10) NOT NULL DEFAULT 0,
                CHANGE `to_amount` `to_amount` DECIMAL(24, 10) NOT NULL DEFAULT 0,
                CHANGE `exchange_rate` `exchange_rate` DECIMAL(24, 10) NOT NULL DEFAULT 0,
                CHANGE `spread` `spread` DECIMAL(24, 10) NOT NULL DEFAULT 0
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<SQL
            ALTER TABLE `wallets`
                CHANGE `balance` `balance` DOUBLE     NOT NULL DEFAULT 0
            SQL);

        $this->addSql(<<<SQL
            ALTER TABLE `company_wallets`
                CHANGE `balance` `balance` DECIMAL(15,4) NOT NULL DEFAULT 0
            SQL);

        $this->addSql(<<<SQL
            ALTER TABLE `transactions`
                CHANGE `from_amount` `from_amount` DECIMAL(15,4) NOT NULL,
                CHANGE `to_amount` `to_amount` DECIMAL(15,4) NOT NULL,
                CHANGE `exchange_rate` `exchange_rate` DECIMAL(15,6) NOT NULL,
                CHANGE `spread` `spread` DECIMAL(15,4) NOT NULL
            SQL);
    }
}
