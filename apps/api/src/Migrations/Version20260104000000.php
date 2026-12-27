<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260104000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The TOTP of each account with 2FA on, from the auth option';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE two_factor (confirmed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, last_step INT NOT NULL, backup_codes JSON NOT NULL, secret TEXT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (user_id))');
        $this->addSql('ALTER TABLE two_factor ADD CONSTRAINT FK_8468562A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE two_factor');
    }
}
