<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260107000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The pause an account sets on itself, from the auth option';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD paused_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user DROP paused_at');
    }
}
