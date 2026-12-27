<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260109000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The interest of each account in the features not built yet, from the auth option';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE feature_interest (views INT NOT NULL, interested BOOLEAN DEFAULT NULL, answered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, feature VARCHAR(60) NOT NULL, page VARCHAR(120) NOT NULL, user_id INT NOT NULL, PRIMARY KEY (user_id, feature, page))');
        $this->addSql('ALTER TABLE feature_interest ADD CONSTRAINT FK_FEATURE_INTEREST_USER FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE feature_interest');
    }
}
