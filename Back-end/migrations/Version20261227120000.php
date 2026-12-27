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
        $this->addSql('CREATE TABLE lead_enrichment (id INT AUTO_INCREMENT NOT NULL, lead_id INT NOT NULL, status VARCHAR(20) NOT NULL, data JSON NOT NULL, attempts INT NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE lead_enrichment ADD CONSTRAINT FK_1a2b3c4d5e6f7a8b FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lead_enrichment DROP FOREIGN KEY FK_1a2b3c4d5e6f7a8b');
        $this->addSql('DROP TABLE lead_enrichment');
    }
}
