<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le registre d enrichissement des leads (lead_enrichment).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE lead_enrichment (id INT AUTO_INCREMENT NOT NULL, lead_id INT NOT NULL, status VARCHAR(20) NOT NULL, data JSON NOT NULL, attempts INT NOT NULL, updated_at DATETIME NOT NULL, INDEX idx_lead_enrichment_lead_id (lead_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE lead_enrichment');
    }
}
