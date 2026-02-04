<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260120193924 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de la colonne year dans production_logs pour séparer les récoltes par année';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX IDX_A3256752424AC512 ON garden_plants');
        $this->addSql('DROP INDEX IDX_A32567528C9E07DF ON garden_plants');
        $this->addSql('DROP INDEX IDX_A3256752881ECFA7 ON garden_plants');
        $this->addSql('ALTER TABLE garden_plants CHANGE length length DOUBLE PRECISION DEFAULT NULL, CHANGE width width DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A325675239F3B087 FOREIGN KEY (garden_id) REFERENCES gardens (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567521D935652 FOREIGN KEY (plant_id) REFERENCES plants (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567526BF700BD FOREIGN KEY (status_id) REFERENCES statuses (id)');
        $this->addSql('DROP INDEX IDX_5BEDCD759D86650F ON gardens');
        $this->addSql('ALTER TABLE gardens ADD CONSTRAINT FK_5BEDCD75A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE plants ADD CONSTRAINT FK_A5AEDC16C54C8C93 FOREIGN KEY (type_id) REFERENCES plant_types (id)');
        $this->addSql('ALTER TABLE plants RENAME INDEX idx_a5aedc16714819a0 TO IDX_A5AEDC16C54C8C93');
        $this->addSql('DROP INDEX IDX_2B9F8D4850A4632A ON production_logs');
        $this->addSql('ALTER TABLE production_logs ADD year INT DEFAULT NULL');
        // Mettre à jour les données existantes : extraire l'année de la date
        $this->addSql('UPDATE production_logs SET year = YEAR(date) WHERE year IS NULL');
        // Rendre la colonne NOT NULL après avoir rempli les données
        $this->addSql('ALTER TABLE production_logs MODIFY year INT NOT NULL');
        $this->addSql('ALTER TABLE production_logs ADD CONSTRAINT FK_2B9F8D48D535B0DC FOREIGN KEY (garden_plant_id) REFERENCES garden_plants (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A325675239F3B087');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567521D935652');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567526BF700BD');
        $this->addSql('ALTER TABLE garden_plants CHANGE length length DOUBLE PRECISION NOT NULL, CHANGE width width DOUBLE PRECISION NOT NULL');
        $this->addSql('CREATE INDEX IDX_A3256752424AC512 ON garden_plants (garden_id)');
        $this->addSql('CREATE INDEX IDX_A32567528C9E07DF ON garden_plants (plant_id)');
        $this->addSql('CREATE INDEX IDX_A3256752881ECFA7 ON garden_plants (status_id)');
        $this->addSql('ALTER TABLE gardens DROP FOREIGN KEY FK_5BEDCD75A76ED395');
        $this->addSql('CREATE INDEX IDX_5BEDCD759D86650F ON gardens (user_id)');
        $this->addSql('ALTER TABLE plants DROP FOREIGN KEY FK_A5AEDC16C54C8C93');
        $this->addSql('ALTER TABLE plants RENAME INDEX idx_a5aedc16c54c8c93 TO IDX_A5AEDC16714819A0');
        $this->addSql('ALTER TABLE production_logs DROP FOREIGN KEY FK_2B9F8D48D535B0DC');
        $this->addSql('ALTER TABLE production_logs DROP year');
        $this->addSql('CREATE INDEX IDX_2B9F8D4850A4632A ON production_logs (garden_plant_id)');
    }
}
