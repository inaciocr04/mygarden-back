<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251230144923 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE garden_plants CHANGE planted_on planted_on DATETIME DEFAULT NULL, CHANGE expected_harvest expected_harvest DATETIME DEFAULT NULL, CHANGE created_at created_at DATETIME DEFAULT NULL, CHANGE updated_at updated_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A325675239F3B087 FOREIGN KEY (garden_id) REFERENCES gardens (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567521D935652 FOREIGN KEY (plant_id) REFERENCES plants (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567526BF700BD FOREIGN KEY (status_id) REFERENCES statuses (id)');
        $this->addSql('CREATE INDEX IDX_A325675239F3B087 ON garden_plants (garden_id)');
        $this->addSql('CREATE INDEX IDX_A32567521D935652 ON garden_plants (plant_id)');
        $this->addSql('CREATE INDEX IDX_A32567526BF700BD ON garden_plants (status_id)');
        $this->addSql('ALTER TABLE gardens ADD CONSTRAINT FK_5BEDCD75A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('CREATE INDEX IDX_5BEDCD75A76ED395 ON gardens (user_id)');
        $this->addSql('ALTER TABLE plants ADD api_id INT NOT NULL');
        $this->addSql('ALTER TABLE plants ADD CONSTRAINT FK_A5AEDC16C54C8C93 FOREIGN KEY (type_id) REFERENCES plant_types (id)');
        $this->addSql('ALTER TABLE production_logs ADD CONSTRAINT FK_2B9F8D48D535B0DC FOREIGN KEY (garden_plant_id) REFERENCES garden_plants (id)');
        $this->addSql('CREATE INDEX IDX_2B9F8D48D535B0DC ON production_logs (garden_plant_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A325675239F3B087');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567521D935652');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567526BF700BD');
        $this->addSql('DROP INDEX IDX_A325675239F3B087 ON garden_plants');
        $this->addSql('DROP INDEX IDX_A32567521D935652 ON garden_plants');
        $this->addSql('DROP INDEX IDX_A32567526BF700BD ON garden_plants');
        $this->addSql('ALTER TABLE garden_plants CHANGE planted_on planted_on DATE NOT NULL, CHANGE expected_harvest expected_harvest DATE NOT NULL, CHANGE created_at created_at VARCHAR(255) DEFAULT NULL, CHANGE updated_at updated_at VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE gardens DROP FOREIGN KEY FK_5BEDCD75A76ED395');
        $this->addSql('DROP INDEX IDX_5BEDCD75A76ED395 ON gardens');
        $this->addSql('ALTER TABLE plants DROP FOREIGN KEY FK_A5AEDC16C54C8C93');
        $this->addSql('ALTER TABLE plants DROP api_id');
        $this->addSql('ALTER TABLE production_logs DROP FOREIGN KEY FK_2B9F8D48D535B0DC');
        $this->addSql('DROP INDEX IDX_2B9F8D48D535B0DC ON production_logs');
    }
}
