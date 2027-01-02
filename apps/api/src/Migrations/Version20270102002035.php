<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102002035 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'The recipes, the week and the fridge of each account';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE fridge_item (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, quantity DOUBLE PRECISION DEFAULT NULL, unit VARCHAR(8) DEFAULT NULL, owner_id INT NOT NULL, INDEX fridge_item_owner (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE recipe (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, servings INT NOT NULL, steps JSON NOT NULL, updated_at DATETIME NOT NULL, owner_id INT NOT NULL, INDEX recipe_owner (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE recipe_ingredient (id INT AUTO_INCREMENT NOT NULL, position INT NOT NULL, name VARCHAR(80) NOT NULL, quantity DOUBLE PRECISION DEFAULT NULL, unit VARCHAR(8) DEFAULT NULL, recipe_id INT NOT NULL, INDEX IDX_22D1FE1359D8A214 (recipe_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('CREATE TABLE week_recipe (id INT AUTO_INCREMENT NOT NULL, servings INT NOT NULL, owner_id INT NOT NULL, recipe_id INT NOT NULL, UNIQUE INDEX week_recipe_owner_recipe (owner_id, recipe_id), INDEX IDX_AEF2C8647E3C61F9 (owner_id), INDEX IDX_AEF2C86459D8A214 (recipe_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_nopad_bin`');
        $this->addSql('ALTER TABLE fridge_item ADD CONSTRAINT FK_170F6F167E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE recipe ADD CONSTRAINT FK_DA88B1377E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE recipe_ingredient ADD CONSTRAINT FK_22D1FE1359D8A214 FOREIGN KEY (recipe_id) REFERENCES recipe (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE week_recipe ADD CONSTRAINT FK_AEF2C8647E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE week_recipe ADD CONSTRAINT FK_AEF2C86459D8A214 FOREIGN KEY (recipe_id) REFERENCES recipe (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE fridge_item DROP FOREIGN KEY FK_170F6F167E3C61F9');
        $this->addSql('ALTER TABLE recipe DROP FOREIGN KEY FK_DA88B1377E3C61F9');
        $this->addSql('ALTER TABLE recipe_ingredient DROP FOREIGN KEY FK_22D1FE1359D8A214');
        $this->addSql('ALTER TABLE week_recipe DROP FOREIGN KEY FK_AEF2C8647E3C61F9');
        $this->addSql('ALTER TABLE week_recipe DROP FOREIGN KEY FK_AEF2C86459D8A214');
        $this->addSql('DROP TABLE fridge_item');
        $this->addSql('DROP TABLE recipe');
        $this->addSql('DROP TABLE recipe_ingredient');
        $this->addSql('DROP TABLE week_recipe');
    }
}
