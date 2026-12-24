<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260106000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Days each account was used, for the dashboard of the easyadmin option';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE account_activity (day DATE NOT NULL, first_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, user_id INT NOT NULL, PRIMARY KEY (day, user_id))');
        $this->addSql('CREATE INDEX IDX_D4BAEBECA76ED395 ON account_activity (user_id)');
        $this->addSql('CREATE INDEX account_activity_first_at ON account_activity (first_at)');
        $this->addSql('ALTER TABLE account_activity ADD CONSTRAINT FK_D4BAEBECA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE account_activity');
    }
}
