<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260629102716 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add soft delete support to wallets table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<SQL
            ALTER TABLE `wallets`
                ADD COLUMN `deleted_at` DATETIME NULL,
                ADD COLUMN `deleted_id` INT NOT NULL DEFAULT 0,
                DROP INDEX `wallet_user_currency_unique`,
                ADD UNIQUE INDEX `wallet_user_currency_deleted_unique` (`user_id`, `currency`, `deleted_id`);
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<SQL
            ALTER TABLE `wallets`
                DROP INDEX `wallet_user_currency_deleted_unique`,
                DROP COLUMN `deleted_at`,
                DROP COLUMN `deleted_id`,
                ADD UNIQUE INDEX `wallet_user_currency_unique` (`user_id`, `currency`);
            SQL);
    }
}
