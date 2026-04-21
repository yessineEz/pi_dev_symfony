<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260419162512 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE apprenant (id_apprenant INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, prenom VARCHAR(120) NOT NULL, email VARCHAR(255) NOT NULL, statut VARCHAR(80) NOT NULL, date_debut DATE DEFAULT NULL, date_fin DATE DEFAULT NULL, id_formation INT NOT NULL, INDEX IDX_C4EB462EC0759D98 (id_formation), PRIMARY KEY (id_apprenant)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE candidat (idCandidat INT AUTO_INCREMENT NOT NULL, nom VARCHAR(255) NOT NULL, prenom VARCHAR(255) NOT NULL, CIN INT NOT NULL, tel INT NOT NULL, email VARCHAR(255) NOT NULL, adresse VARCHAR(255) NOT NULL, CV VARCHAR(255) NOT NULL, ai_analyse LONGTEXT DEFAULT NULL, ai_score INT NOT NULL, statut VARCHAR(60) NOT NULL, PRIMARY KEY (idCandidat)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE formation (id_formation INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, duree INT NOT NULL, niveau VARCHAR(255) NOT NULL, categorie VARCHAR(255) NOT NULL, certification TINYINT NOT NULL, PRIMARY KEY (id_formation)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE offre (idOffre INT AUTO_INCREMENT NOT NULL, nomOffre VARCHAR(255) NOT NULL, type VARCHAR(20) NOT NULL, competences VARCHAR(255) NOT NULL, salaire INT NOT NULL, PRIMARY KEY (idOffre)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE recrutement (idRec INT AUTO_INCREMENT NOT NULL, idOffre INT NOT NULL, idCandidat INT NOT NULL, PRIMARY KEY (idRec)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE reunion (idReunion INT AUTO_INCREMENT NOT NULL, idRH INT NOT NULL, idCandidat INT NOT NULL, date DATETIME NOT NULL, link VARCHAR(255) NOT NULL, PRIMARY KEY (idReunion)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, role VARCHAR(50) NOT NULL, img VARCHAR(10000) NOT NULL, google_id VARCHAR(255) DEFAULT NULL, is_verified TINYINT NOT NULL, email_verification_token VARCHAR(255) DEFAULT NULL, two_factor_enabled TINYINT NOT NULL, UNIQUE INDEX UNIQ_1D1C63B3E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE apprenant ADD CONSTRAINT FK_C4EB462EC0759D98 FOREIGN KEY (id_formation) REFERENCES formation (id_formation)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE apprenant DROP FOREIGN KEY FK_C4EB462EC0759D98');
        $this->addSql('DROP TABLE apprenant');
        $this->addSql('DROP TABLE candidat');
        $this->addSql('DROP TABLE formation');
        $this->addSql('DROP TABLE offre');
        $this->addSql('DROP TABLE recrutement');
        $this->addSql('DROP TABLE reunion');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
