<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261217115953 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE app_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                score_amount_threshold INTEGER NOT NULL,
                retention_months INTEGER NOT NULL,
                updated_at DATETIME NOT NULL
            )
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE assignment (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                assigned_at DATETIME NOT NULL,
                reason VARCHAR(30) NOT NULL,
                lead_id INTEGER NOT NULL,
                assignee_id INTEGER NOT NULL,
                assigned_by_id INTEGER DEFAULT NULL,
                CONSTRAINT FK_30C544BA55458D FOREIGN KEY (lead_id) REFERENCES leads (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_30C544BA59EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_30C544BA6E6F1246 FOREIGN KEY (assigned_by_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_30C544BA55458D ON assignment (lead_id)');
        $this->addSql('CREATE INDEX IDX_30C544BA59EC7D60 ON assignment (assignee_id)');
        $this->addSql('CREATE INDEX IDX_30C544BA6E6F1246 ON assignment (assigned_by_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE assignment_settings (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                mode VARCHAR(30) NOT NULL,
                updated_at DATETIME NOT NULL,
                last_assigned_user_id INTEGER DEFAULT NULL,
                CONSTRAINT FK_2147D4308BC5E0F6 FOREIGN KEY (last_assigned_user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_2147D4308BC5E0F6 ON assignment_settings (last_assigned_user_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                "action" VARCHAR(100) NOT NULL,
                entity_type VARCHAR(100) NOT NULL,
                entity_id INTEGER DEFAULT NULL,
                before_value CLOB DEFAULT NULL,
                after_value CLOB DEFAULT NULL,
                created_at DATETIME NOT NULL,
                actor_id INTEGER DEFAULT NULL,
                CONSTRAINT FK_F6E1C0F510DAF24A FOREIGN KEY (actor_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_F6E1C0F510DAF24A ON audit_log (actor_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE import_batch (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                total_rows INTEGER NOT NULL,
                success_rows INTEGER NOT NULL,
                error_rows INTEGER NOT NULL,
                status VARCHAR(20) NOT NULL,
                created_at DATETIME NOT NULL,
                completed_at DATETIME DEFAULT NULL,
                created_by_id INTEGER NOT NULL,
                CONSTRAINT FK_155EFD1AB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_155EFD1AB03A8386 ON import_batch (created_by_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE import_error (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                row_number INTEGER NOT NULL,
                raw_data CLOB DEFAULT NULL,
                message CLOB NOT NULL,
                created_at DATETIME NOT NULL,
                batch_id INTEGER NOT NULL,
                CONSTRAINT FK_B08813BFF39EBE7A FOREIGN KEY (batch_id) REFERENCES import_batch (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_B08813BFF39EBE7A ON import_error (batch_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE interaction (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                type VARCHAR(30) NOT NULL,
                direction VARCHAR(20) NOT NULL,
                content CLOB NOT NULL,
                occurred_at DATETIME NOT NULL,
                next_follow_up_at DATETIME DEFAULT NULL,
                follow_up_note CLOB DEFAULT NULL,
                follow_up_done BOOLEAN NOT NULL,
                follow_up_completed_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL,
                lead_id INTEGER NOT NULL,
                created_by_id INTEGER NOT NULL,
                CONSTRAINT FK_378DFDA755458D FOREIGN KEY (lead_id) REFERENCES leads (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_378DFDA7B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_378DFDA755458D ON interaction (lead_id)');
        $this->addSql('CREATE INDEX IDX_378DFDA7B03A8386 ON interaction (created_by_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE leads (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                last_name VARCHAR(100) NOT NULL,
                company VARCHAR(180) DEFAULT NULL,
                email VARCHAR(180) DEFAULT NULL,
                email_normalized VARCHAR(180) DEFAULT NULL,
                phone VARCHAR(30) DEFAULT NULL,
                phone_normalized VARCHAR(30) DEFAULT NULL,
                city VARCHAR(100) NOT NULL,
                country VARCHAR(100) NOT NULL,
                source VARCHAR(100) NOT NULL,
                estimated_amount NUMERIC(12, 2) DEFAULT NULL,
                lost_reason VARCHAR(30) DEFAULT NULL,
                notes CLOB DEFAULT NULL,
                score INTEGER NOT NULL,
                score_category VARCHAR(20) NOT NULL,
                outbound_count INTEGER NOT NULL,
                first_contacted_at DATETIME DEFAULT NULL,
                last_activity_at DATETIME DEFAULT NULL,
                consent_given_at DATETIME DEFAULT NULL,
                anonymized_at DATETIME DEFAULT NULL,
                version INTEGER DEFAULT 1 NOT NULL,
                deleted_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                stage_id INTEGER NOT NULL,
                assigned_to_id INTEGER DEFAULT NULL,
                CONSTRAINT FK_179045522298D193 FOREIGN KEY (stage_id) REFERENCES pipeline_stages (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_17904552F4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES users (id) ON DELETE
                SET
                    NULL NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX idx_leads_email_normalized ON leads (email_normalized)');
        $this->addSql('CREATE INDEX idx_leads_phone_normalized ON leads (phone_normalized)');
        $this->addSql('CREATE INDEX idx_leads_assigned_stage ON leads (assigned_to_id, stage_id)');
        $this->addSql('CREATE INDEX idx_leads_created_at ON leads (created_at)');
        $this->addSql('CREATE INDEX IDX_179045522298D193 ON leads (stage_id)');
        $this->addSql('CREATE INDEX IDX_17904552F4BD7827 ON leads (assigned_to_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE notification (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                type VARCHAR(50) NOT NULL,
                title VARCHAR(180) NOT NULL,
                message CLOB NOT NULL,
                is_read BOOLEAN NOT NULL,
                created_at DATETIME NOT NULL,
                recipient_id INTEGER NOT NULL,
                lead_id INTEGER DEFAULT NULL,
                CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (recipient_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_BF5476CA55458D FOREIGN KEY (lead_id) REFERENCES leads (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_BF5476CAE92F8F78 ON notification (recipient_id)');
        $this->addSql('CREATE INDEX IDX_BF5476CA55458D ON notification (lead_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE password_reset_token (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                token VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL,
                user_id INTEGER NOT NULL,
                CONSTRAINT FK_6B7BA4B6A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6B7BA4B65F37A13B ON password_reset_token (token)');
        $this->addSql('CREATE INDEX idx_password_reset_token ON password_reset_token (token)');
        $this->addSql('CREATE INDEX IDX_6B7BA4B6A76ED395 ON password_reset_token (user_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE pipeline_stages (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                name VARCHAR(100) NOT NULL,
                position INTEGER NOT NULL,
                is_active BOOLEAN NOT NULL,
                created_at DATETIME NOT NULL
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C96A438B5E237E06 ON pipeline_stages (name)');
        $this->addSql(<<<'SQL'
            CREATE TABLE refresh_token (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                token VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                revoked_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL,
                user_id INTEGER NOT NULL,
                CONSTRAINT FK_C74F2195A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_C74F21955F37A13B ON refresh_token (token)');
        $this->addSql('CREATE INDEX idx_refresh_token ON refresh_token (token)');
        $this->addSql('CREATE INDEX IDX_C74F2195A76ED395 ON refresh_token (user_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE stage_history (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                changed_at DATETIME DEFAULT NULL,
                reason CLOB DEFAULT NULL,
                lead_id INTEGER NOT NULL,
                from_stage_id INTEGER DEFAULT NULL,
                to_stage_id INTEGER NOT NULL,
                changed_by_id INTEGER NOT NULL,
                CONSTRAINT FK_AD43300655458D FOREIGN KEY (lead_id) REFERENCES leads (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_AD43300664773109 FOREIGN KEY (from_stage_id) REFERENCES pipeline_stages (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_AD433006EFC14F3D FOREIGN KEY (to_stage_id) REFERENCES pipeline_stages (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_AD433006828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_AD43300655458D ON stage_history (lead_id)');
        $this->addSql('CREATE INDEX IDX_AD43300664773109 ON stage_history (from_stage_id)');
        $this->addSql('CREATE INDEX IDX_AD433006EFC14F3D ON stage_history (to_stage_id)');
        $this->addSql('CREATE INDEX IDX_AD433006828AD0A0 ON stage_history (changed_by_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE task (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                title VARCHAR(180) NOT NULL,
                description CLOB DEFAULT NULL,
                due_at DATETIME NOT NULL,
                status VARCHAR(20) NOT NULL,
                completed_at DATETIME DEFAULT NULL,
                deleted_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL,
                lead_id INTEGER DEFAULT NULL,
                assignee_id INTEGER NOT NULL,
                CONSTRAINT FK_527EDB2555458D FOREIGN KEY (lead_id) REFERENCES leads (id) NOT DEFERRABLE INITIALLY IMMEDIATE,
                CONSTRAINT FK_527EDB2559EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_527EDB2555458D ON task (lead_id)');
        $this->addSql('CREATE INDEX IDX_527EDB2559EC7D60 ON task (assignee_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                first_name VARCHAR(100) NOT NULL,
                last_name VARCHAR(100) NOT NULL,
                email VARCHAR(180) NOT NULL,
                email_normalized VARCHAR(180) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(50) NOT NULL,
                phone VARCHAR(30) DEFAULT NULL,
                city VARCHAR(100) DEFAULT NULL,
                is_active BOOLEAN NOT NULL,
                approval_status VARCHAR(20) NOT NULL,
                last_login_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)');
        $this->addSql('CREATE INDEX idx_users_email_normalized ON users (email_normalized)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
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
