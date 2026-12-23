<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261221220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le score ML sur les leads et le registre ml_model_version.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE leads ADD ml_score INT DEFAULT NULL, ADD ml_category VARCHAR(20) DEFAULT NULL, ADD ml_model_version VARCHAR(64) DEFAULT NULL, ADD ml_scored_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE TABLE ml_model_version (id INT AUTO_INCREMENT NOT NULL, version VARCHAR(64) NOT NULL, status VARCHAR(20) NOT NULL, metrics JSON DEFAULT NULL, trained_at DATETIME DEFAULT NULL, activated_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_ml_model_version_version (version), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE leads DROP ml_score, DROP ml_category, DROP ml_model_version, DROP ml_scored_at');
        $this->addSql('DROP TABLE ml_model_version');
    }
}
