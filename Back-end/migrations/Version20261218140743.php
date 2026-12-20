<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261218140743 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_settings (id INT AUTO_INCREMENT NOT NULL, score_amount_threshold INT NOT NULL, retention_months INT NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE assignment (id INT AUTO_INCREMENT NOT NULL, assigned_at DATETIME NOT NULL, reason VARCHAR(30) NOT NULL, lead_id INT NOT NULL, assignee_id INT NOT NULL, assigned_by_id INT DEFAULT NULL, INDEX IDX_30C544BA55458D (lead_id), INDEX IDX_30C544BA59EC7D60 (assignee_id), INDEX IDX_30C544BA6E6F1246 (assigned_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE assignment_settings (id INT AUTO_INCREMENT NOT NULL, mode VARCHAR(30) NOT NULL, updated_at DATETIME NOT NULL, last_assigned_user_id INT DEFAULT NULL, INDEX IDX_2147D4308BC5E0F6 (last_assigned_user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NOT NULL, entity_id INT DEFAULT NULL, before_value LONGTEXT DEFAULT NULL, after_value LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, actor_id INT DEFAULT NULL, INDEX IDX_F6E1C0F510DAF24A (actor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE import_batch (id INT AUTO_INCREMENT NOT NULL, file_name VARCHAR(255) NOT NULL, total_rows INT NOT NULL, success_rows INT NOT NULL, error_rows INT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, completed_at DATETIME DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_155EFD1AB03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE import_error (id INT AUTO_INCREMENT NOT NULL, `row_number` INT NOT NULL, raw_data LONGTEXT DEFAULT NULL, message LONGTEXT NOT NULL, created_at DATETIME NOT NULL, batch_id INT NOT NULL, INDEX IDX_B08813BFF39EBE7A (batch_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE interaction (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(30) NOT NULL, direction VARCHAR(20) NOT NULL, content LONGTEXT NOT NULL, occurred_at DATETIME NOT NULL, next_follow_up_at DATETIME DEFAULT NULL, follow_up_note LONGTEXT DEFAULT NULL, follow_up_done TINYINT NOT NULL, follow_up_completed_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, lead_id INT NOT NULL, created_by_id INT NOT NULL, INDEX IDX_378DFDA755458D (lead_id), INDEX IDX_378DFDA7B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE leads (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, company VARCHAR(180) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, email_normalized VARCHAR(180) DEFAULT NULL, phone VARCHAR(30) DEFAULT NULL, phone_normalized VARCHAR(30) DEFAULT NULL, city VARCHAR(100) NOT NULL, country VARCHAR(100) NOT NULL, source VARCHAR(100) NOT NULL, estimated_amount NUMERIC(12, 2) DEFAULT NULL, lost_reason VARCHAR(30) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, score INT NOT NULL, score_category VARCHAR(20) NOT NULL, outbound_count INT NOT NULL, first_contacted_at DATETIME DEFAULT NULL, last_activity_at DATETIME DEFAULT NULL, consent_given_at DATETIME DEFAULT NULL, anonymized_at DATETIME DEFAULT NULL, closed_at DATETIME DEFAULT NULL, version INT DEFAULT 1 NOT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, stage_id INT NOT NULL, assigned_to_id INT DEFAULT NULL, INDEX idx_leads_email_normalized (email_normalized), INDEX idx_leads_phone_normalized (phone_normalized), INDEX idx_leads_assigned_stage (assigned_to_id, stage_id), INDEX idx_leads_created_at (created_at), INDEX IDX_179045522298D193 (stage_id), INDEX IDX_17904552F4BD7827 (assigned_to_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(50) NOT NULL, title VARCHAR(180) NOT NULL, message LONGTEXT NOT NULL, is_read TINYINT NOT NULL, created_at DATETIME NOT NULL, recipient_id INT NOT NULL, lead_id INT DEFAULT NULL, INDEX IDX_BF5476CAE92F8F78 (recipient_id), INDEX IDX_BF5476CA55458D (lead_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE password_reset_token (id INT AUTO_INCREMENT NOT NULL, token VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_6B7BA4B65F37A13B (token), INDEX idx_password_reset_token (token), INDEX IDX_6B7BA4B6A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE pipeline_stages (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, position INT NOT NULL, is_active TINYINT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_C96A438B5E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE refresh_token (id INT AUTO_INCREMENT NOT NULL, token VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, revoked_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_C74F21955F37A13B (token), INDEX idx_refresh_token (token), INDEX IDX_C74F2195A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE stage_history (id INT AUTO_INCREMENT NOT NULL, changed_at DATETIME DEFAULT NULL, reason LONGTEXT DEFAULT NULL, lead_id INT NOT NULL, from_stage_id INT DEFAULT NULL, to_stage_id INT NOT NULL, changed_by_id INT NOT NULL, INDEX IDX_AD43300655458D (lead_id), INDEX IDX_AD43300664773109 (from_stage_id), INDEX IDX_AD433006EFC14F3D (to_stage_id), INDEX IDX_AD433006828AD0A0 (changed_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE task (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(180) NOT NULL, description LONGTEXT DEFAULT NULL, due_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL, completed_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, lead_id INT DEFAULT NULL, assignee_id INT NOT NULL, INDEX IDX_527EDB2555458D (lead_id), INDEX IDX_527EDB2559EC7D60 (assignee_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, email VARCHAR(180) NOT NULL, email_normalized VARCHAR(180) NOT NULL, password_hash VARCHAR(255) NOT NULL, role VARCHAR(50) NOT NULL, phone VARCHAR(30) DEFAULT NULL, city VARCHAR(100) DEFAULT NULL, is_active TINYINT NOT NULL, approval_status VARCHAR(20) NOT NULL, last_login_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), INDEX idx_users_email_normalized (email_normalized), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA55458D FOREIGN KEY (lead_id) REFERENCES leads (id)');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA59EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA6E6F1246 FOREIGN KEY (assigned_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE assignment_settings ADD CONSTRAINT FK_2147D4308BC5E0F6 FOREIGN KEY (last_assigned_user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT FK_F6E1C0F510DAF24A FOREIGN KEY (actor_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE import_batch ADD CONSTRAINT FK_155EFD1AB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE import_error ADD CONSTRAINT FK_B08813BFF39EBE7A FOREIGN KEY (batch_id) REFERENCES import_batch (id)');
        $this->addSql('ALTER TABLE interaction ADD CONSTRAINT FK_378DFDA755458D FOREIGN KEY (lead_id) REFERENCES leads (id)');
        $this->addSql('ALTER TABLE interaction ADD CONSTRAINT FK_378DFDA7B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE leads ADD CONSTRAINT FK_179045522298D193 FOREIGN KEY (stage_id) REFERENCES pipeline_stages (id)');
        $this->addSql('ALTER TABLE leads ADD CONSTRAINT FK_17904552F4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CA55458D FOREIGN KEY (lead_id) REFERENCES leads (id)');
        $this->addSql('ALTER TABLE password_reset_token ADD CONSTRAINT FK_6B7BA4B6A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE refresh_token ADD CONSTRAINT FK_C74F2195A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE stage_history ADD CONSTRAINT FK_AD43300655458D FOREIGN KEY (lead_id) REFERENCES leads (id)');
        $this->addSql('ALTER TABLE stage_history ADD CONSTRAINT FK_AD43300664773109 FOREIGN KEY (from_stage_id) REFERENCES pipeline_stages (id)');
        $this->addSql('ALTER TABLE stage_history ADD CONSTRAINT FK_AD433006EFC14F3D FOREIGN KEY (to_stage_id) REFERENCES pipeline_stages (id)');
        $this->addSql('ALTER TABLE stage_history ADD CONSTRAINT FK_AD433006828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB2555458D FOREIGN KEY (lead_id) REFERENCES leads (id)');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB2559EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE assignment DROP FOREIGN KEY FK_30C544BA55458D');
        $this->addSql('ALTER TABLE assignment DROP FOREIGN KEY FK_30C544BA59EC7D60');
        $this->addSql('ALTER TABLE assignment DROP FOREIGN KEY FK_30C544BA6E6F1246');
        $this->addSql('ALTER TABLE assignment_settings DROP FOREIGN KEY FK_2147D4308BC5E0F6');
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY FK_F6E1C0F510DAF24A');
        $this->addSql('ALTER TABLE import_batch DROP FOREIGN KEY FK_155EFD1AB03A8386');
        $this->addSql('ALTER TABLE import_error DROP FOREIGN KEY FK_B08813BFF39EBE7A');
        $this->addSql('ALTER TABLE interaction DROP FOREIGN KEY FK_378DFDA755458D');
        $this->addSql('ALTER TABLE interaction DROP FOREIGN KEY FK_378DFDA7B03A8386');
        $this->addSql('ALTER TABLE leads DROP FOREIGN KEY FK_179045522298D193');
        $this->addSql('ALTER TABLE leads DROP FOREIGN KEY FK_17904552F4BD7827');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAE92F8F78');
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CA55458D');
        $this->addSql('ALTER TABLE password_reset_token DROP FOREIGN KEY FK_6B7BA4B6A76ED395');
        $this->addSql('ALTER TABLE refresh_token DROP FOREIGN KEY FK_C74F2195A76ED395');
        $this->addSql('ALTER TABLE stage_history DROP FOREIGN KEY FK_AD43300655458D');
        $this->addSql('ALTER TABLE stage_history DROP FOREIGN KEY FK_AD43300664773109');
        $this->addSql('ALTER TABLE stage_history DROP FOREIGN KEY FK_AD433006EFC14F3D');
        $this->addSql('ALTER TABLE stage_history DROP FOREIGN KEY FK_AD433006828AD0A0');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB2555458D');
        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB2559EC7D60');
        $this->addSql('DROP TABLE app_settings');
        $this->addSql('DROP TABLE assignment');
        $this->addSql('DROP TABLE assignment_settings');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE import_batch');
        $this->addSql('DROP TABLE import_error');
        $this->addSql('DROP TABLE interaction');
        $this->addSql('DROP TABLE leads');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE password_reset_token');
        $this->addSql('DROP TABLE pipeline_stages');
        $this->addSql('DROP TABLE refresh_token');
        $this->addSql('DROP TABLE stage_history');
        $this->addSql('DROP TABLE task');
        $this->addSql('DROP TABLE users');
    }
}
