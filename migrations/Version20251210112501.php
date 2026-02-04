<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251210112501 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        // Renommer les colonnes de garden_id_id à garden_id, etc.
        $this->addSql('ALTER TABLE garden_plants CHANGE garden_id_id garden_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE garden_plants CHANGE plant_id_id plant_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE garden_plants CHANGE status_id_id status_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE gardens CHANGE user_id_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE plants CHANGE type_id_id type_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE production_logs CHANGE garden_plant_id_id garden_plant_id INT DEFAULT NULL');
        
        // Ajouter les contraintes de clé étrangère
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A3256752424AC512 FOREIGN KEY (garden_id) REFERENCES gardens (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567528C9E07DF FOREIGN KEY (plant_id) REFERENCES plants (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A3256752881ECFA7 FOREIGN KEY (status_id) REFERENCES statuses (id)');
        $this->addSql('ALTER TABLE gardens ADD CONSTRAINT FK_5BEDCD759D86650F FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE plants ADD CONSTRAINT FK_A5AEDC16714819A0 FOREIGN KEY (type_id) REFERENCES plant_types (id)');
        $this->addSql('ALTER TABLE production_logs ADD CONSTRAINT FK_2B9F8D4850A4632A FOREIGN KEY (garden_plant_id) REFERENCES garden_plants (id)');
        $this->addSql('ALTER TABLE user ADD pseudo VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        // Supprimer les contraintes de clé étrangère
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A3256752424AC512');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567528C9E07DF');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A3256752881ECFA7');
        $this->addSql('ALTER TABLE gardens DROP FOREIGN KEY FK_5BEDCD759D86650F');
        $this->addSql('ALTER TABLE plants DROP FOREIGN KEY FK_A5AEDC16714819A0');
        $this->addSql('ALTER TABLE production_logs DROP FOREIGN KEY FK_2B9F8D4850A4632A');
        
        // Renommer les colonnes de garden_id à garden_id_id, etc.
        $this->addSql('ALTER TABLE garden_plants CHANGE garden_id garden_id_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE garden_plants CHANGE plant_id plant_id_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE garden_plants CHANGE status_id status_id_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE gardens CHANGE user_id user_id_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE plants CHANGE type_id type_id_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE production_logs CHANGE garden_plant_id garden_plant_id_id INT DEFAULT NULL');
        
        $this->addSql('ALTER TABLE `user` DROP pseudo');
    }
}
