<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260405000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create candidat table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE candidat (id_candidat INT AUTO_INCREMENT NOT NULL, nom_complet VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, telephone VARCHAR(20) NOT NULL, poste_souhaite VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL COMMENT \"(DC2Type:datetime_immutable)\", PRIMARY KEY(id_candidat)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE candidat');
    }
}
