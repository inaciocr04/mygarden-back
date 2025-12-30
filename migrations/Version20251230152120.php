<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251230152120 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A325675239F3B087 FOREIGN KEY (garden_id) REFERENCES gardens (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567521D935652 FOREIGN KEY (plant_id) REFERENCES plants (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567526BF700BD FOREIGN KEY (status_id) REFERENCES statuses (id)');
        $this->addSql('ALTER TABLE gardens ADD CONSTRAINT FK_5BEDCD75A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE plant_types ADD api_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE plants CHANGE get_time_plant get_time_plant DOUBLE PRECISION DEFAULT NULL, CHANGE api_id api_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE plants ADD CONSTRAINT FK_A5AEDC16C54C8C93 FOREIGN KEY (type_id) REFERENCES plant_types (id)');
        $this->addSql('ALTER TABLE production_logs ADD CONSTRAINT FK_2B9F8D48D535B0DC FOREIGN KEY (garden_plant_id) REFERENCES garden_plants (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A325675239F3B087');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567521D935652');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567526BF700BD');
        $this->addSql('ALTER TABLE gardens DROP FOREIGN KEY FK_5BEDCD75A76ED395');
        $this->addSql('ALTER TABLE plant_types DROP api_id');
        $this->addSql('ALTER TABLE plants DROP FOREIGN KEY FK_A5AEDC16C54C8C93');
        $this->addSql('ALTER TABLE plants CHANGE get_time_plant get_time_plant DOUBLE PRECISION NOT NULL, CHANGE api_id api_id INT NOT NULL');
        $this->addSql('ALTER TABLE production_logs DROP FOREIGN KEY FK_2B9F8D48D535B0DC');
    }
}
