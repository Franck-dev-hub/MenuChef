<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261229000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The accounts, their 2FA, devices, outside logins and security log, from the auth option';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, last_login_at DATETIME DEFAULT NULL, suspended_at DATETIME DEFAULT NULL, paused_at DATETIME DEFAULT NULL, email_verified_at DATETIME DEFAULT NULL, avatar_hue VARCHAR(16) DEFAULT NULL, session_stamp VARCHAR(32) NOT NULL, email VARCHAR(180) NOT NULL, username VARCHAR(30) NOT NULL, UNIQUE INDEX uniq_app_user_email (email), UNIQUE INDEX uniq_app_user_username (username), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE two_factor (confirmed_at DATETIME DEFAULT NULL, last_step INT NOT NULL, backup_codes JSON NOT NULL, secret LONGTEXT NOT NULL, user_id INT NOT NULL, CONSTRAINT FK_8468562A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, PRIMARY KEY (user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE security_event (id INT AUTO_INCREMENT NOT NULL, at DATETIME NOT NULL, type VARCHAR(30) NOT NULL, email VARCHAR(180) NOT NULL, ip VARCHAR(45) NOT NULL, INDEX idx_security_event_at (at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE inactivity_notice (sent_at DATETIME NOT NULL, user_id INT NOT NULL, CONSTRAINT FK_FD7FF67A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, PRIMARY KEY (user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE external_login (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, provider VARCHAR(20) NOT NULL, subject VARCHAR(255) NOT NULL, name VARCHAR(180) NOT NULL, user_id INT NOT NULL, UNIQUE INDEX external_login_subject (provider, subject), UNIQUE INDEX external_login_provider (user_id, provider), INDEX IDX_9845B893A76ED395 (user_id), CONSTRAINT FK_9845B893A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE account_device (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL, device_key VARCHAR(64) NOT NULL, kind VARCHAR(8) NOT NULL, browser VARCHAR(20) DEFAULT NULL, system VARCHAR(20) DEFAULT NULL, user_id INT NOT NULL, INDEX account_device_last_seen_at (last_seen_at), UNIQUE INDEX account_device_key (user_id, device_key), INDEX IDX_2E1B78FDA76ED395 (user_id), CONSTRAINT FK_2E1B78FDA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE account_deletion (due_at DATETIME NOT NULL, user_id INT NOT NULL, CONSTRAINT FK_55133B93A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE, PRIMARY KEY (user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE account_deletion');
        $this->addSql('DROP TABLE account_device');
        $this->addSql('DROP TABLE external_login');
        $this->addSql('DROP TABLE inactivity_notice');
        $this->addSql('DROP TABLE security_event');
        $this->addSql('DROP TABLE two_factor');
        $this->addSql('DROP TABLE app_user');
    }
}
