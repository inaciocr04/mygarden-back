<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251209091723 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE garden_plants (id INT AUTO_INCREMENT NOT NULL, pos_x DOUBLE PRECISION NOT NULL, pos_y DOUBLE PRECISION NOT NULL, planted_on DATE NOT NULL, expected_harvest DATE NOT NULL, notes LONGTEXT DEFAULT NULL, created_at VARCHAR(255) DEFAULT NULL, updated_at VARCHAR(255) DEFAULT NULL, garden_id_id INT DEFAULT NULL, plant_id_id INT DEFAULT NULL, status_id_id INT DEFAULT NULL, INDEX IDX_A3256752424AC512 (garden_id_id), INDEX IDX_A32567528C9E07DF (plant_id_id), INDEX IDX_A3256752881ECFA7 (status_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE gardens (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, width DOUBLE PRECISION NOT NULL, height DOUBLE PRECISION NOT NULL, status TINYINT NOT NULL, is_default TINYINT NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, user_id_id INT DEFAULT NULL, INDEX IDX_5BEDCD759D86650F (user_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE plant_types (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE plants (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, get_time_plant DOUBLE PRECISION NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, width DOUBLE PRECISION NOT NULL, height DOUBLE PRECISION NOT NULL, spacing DOUBLE PRECISION NOT NULL, type_id_id INT DEFAULT NULL, INDEX IDX_A5AEDC16714819A0 (type_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE production_logs (id INT AUTO_INCREMENT NOT NULL, harvested_quantity DOUBLE PRECISION NOT NULL, date DATE NOT NULL, notes LONGTEXT NOT NULL, created_at DATETIME DEFAULT NULL, updated_at DATETIME DEFAULT NULL, garden_plant_id_id INT DEFAULT NULL, INDEX IDX_2B9F8D4850A4632A (garden_plant_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE statuses (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A3256752424AC512 FOREIGN KEY (garden_id_id) REFERENCES gardens (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A32567528C9E07DF FOREIGN KEY (plant_id_id) REFERENCES plants (id)');
        $this->addSql('ALTER TABLE garden_plants ADD CONSTRAINT FK_A3256752881ECFA7 FOREIGN KEY (status_id_id) REFERENCES statuses (id)');
        $this->addSql('ALTER TABLE gardens ADD CONSTRAINT FK_5BEDCD759D86650F FOREIGN KEY (user_id_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE plants ADD CONSTRAINT FK_A5AEDC16714819A0 FOREIGN KEY (type_id_id) REFERENCES plant_types (id)');
        $this->addSql('ALTER TABLE production_logs ADD CONSTRAINT FK_2B9F8D4850A4632A FOREIGN KEY (garden_plant_id_id) REFERENCES garden_plants (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A3256752424AC512');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A32567528C9E07DF');
        $this->addSql('ALTER TABLE garden_plants DROP FOREIGN KEY FK_A3256752881ECFA7');
        $this->addSql('ALTER TABLE gardens DROP FOREIGN KEY FK_5BEDCD759D86650F');
        $this->addSql('ALTER TABLE plants DROP FOREIGN KEY FK_A5AEDC16714819A0');
        $this->addSql('ALTER TABLE production_logs DROP FOREIGN KEY FK_2B9F8D4850A4632A');
        $this->addSql('DROP TABLE garden_plants');
        $this->addSql('DROP TABLE gardens');
        $this->addSql('DROP TABLE plant_types');
        $this->addSql('DROP TABLE plants');
        $this->addSql('DROP TABLE production_logs');
        $this->addSql('DROP TABLE statuses');
        $this->addSql('DROP TABLE `user`');
    }
}
