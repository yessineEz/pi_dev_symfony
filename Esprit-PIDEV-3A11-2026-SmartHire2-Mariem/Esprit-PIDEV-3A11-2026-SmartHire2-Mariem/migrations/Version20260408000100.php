<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260408000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remplace le statut ACTIF par A VENIR dans la table apprenant';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE apprenant SET statut = 'A VENIR' WHERE statut = 'ACTIF'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE apprenant SET statut = 'ACTIF' WHERE statut = 'A VENIR'");
    }
}
