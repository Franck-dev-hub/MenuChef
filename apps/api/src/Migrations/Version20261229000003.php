<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229000003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The log of the back office, and the days each account opened the app, from the back-office option';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE admin_log (id INT AUTO_INCREMENT NOT NULL, at DATETIME NOT NULL, admin VARCHAR(180) NOT NULL, action VARCHAR(10) NOT NULL, entity VARCHAR(255) NOT NULL, entity_id VARCHAR(64) NOT NULL, changes JSON NOT NULL, INDEX idx_admin_log_at (at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE account_activity (day DATE NOT NULL, first_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX account_activity_first_at (first_at), INDEX IDX_D4BAEBECA76ED395 (user_id), CONSTRAINT FK_D4BAEBECA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, PRIMARY KEY (day, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE account_activity');
        $this->addSql('DROP TABLE admin_log');
    }
}
