<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220210600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow historical attribution rows to survive physical user deletion.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE assignment DROP FOREIGN KEY FK_30C544BA59EC7D60');
        $this->addSql('ALTER TABLE assignment DROP FOREIGN KEY FK_30C544BA6E6F1246');
        $this->addSql('ALTER TABLE assignment MODIFY assignee_id INT NULL DEFAULT NULL');
        $this->addSql('ALTER TABLE assignment MODIFY assigned_by_id INT NULL DEFAULT NULL');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA59EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA6E6F1246 FOREIGN KEY (assigned_by_id) REFERENCES users (id) ON DELETE SET NULL');

        $this->addSql('ALTER TABLE import_batch DROP FOREIGN KEY FK_155EFD1AB03A8386');
        $this->addSql('ALTER TABLE import_batch MODIFY created_by_id INT NULL DEFAULT NULL');
        $this->addSql('ALTER TABLE import_batch ADD CONSTRAINT FK_155EFD1AB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL');

        $this->addSql('ALTER TABLE interaction DROP FOREIGN KEY FK_378DFDA7B03A8386');
        $this->addSql('ALTER TABLE interaction MODIFY created_by_id INT NULL DEFAULT NULL');
        $this->addSql('ALTER TABLE interaction ADD CONSTRAINT FK_378DFDA7B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL');

        $this->addSql('ALTER TABLE stage_history DROP FOREIGN KEY FK_AD433006828AD0A0');
        $this->addSql('ALTER TABLE stage_history MODIFY changed_by_id INT NULL DEFAULT NULL');
        $this->addSql('ALTER TABLE stage_history ADD CONSTRAINT FK_AD433006828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES users (id) ON DELETE SET NULL');

        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB2559EC7D60');
        $this->addSql('ALTER TABLE task MODIFY assignee_id INT NULL DEFAULT NULL');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB2559EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->assertNoNullHistoricalReferences();

        $this->addSql('ALTER TABLE task DROP FOREIGN KEY FK_527EDB2559EC7D60');
        $this->addSql('ALTER TABLE task MODIFY assignee_id INT NOT NULL');
        $this->addSql('ALTER TABLE task ADD CONSTRAINT FK_527EDB2559EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id)');

        $this->addSql('ALTER TABLE stage_history DROP FOREIGN KEY FK_AD433006828AD0A0');
        $this->addSql('ALTER TABLE stage_history MODIFY changed_by_id INT NOT NULL');
        $this->addSql('ALTER TABLE stage_history ADD CONSTRAINT FK_AD433006828AD0A0 FOREIGN KEY (changed_by_id) REFERENCES users (id)');

        $this->addSql('ALTER TABLE interaction DROP FOREIGN KEY FK_378DFDA7B03A8386');
        $this->addSql('ALTER TABLE interaction MODIFY created_by_id INT NOT NULL');
        $this->addSql('ALTER TABLE interaction ADD CONSTRAINT FK_378DFDA7B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');

        $this->addSql('ALTER TABLE import_batch DROP FOREIGN KEY FK_155EFD1AB03A8386');
        $this->addSql('ALTER TABLE import_batch MODIFY created_by_id INT NOT NULL');
        $this->addSql('ALTER TABLE import_batch ADD CONSTRAINT FK_155EFD1AB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');

        $this->addSql('ALTER TABLE assignment DROP FOREIGN KEY FK_30C544BA59EC7D60');
        $this->addSql('ALTER TABLE assignment DROP FOREIGN KEY FK_30C544BA6E6F1246');
        $this->addSql('ALTER TABLE assignment MODIFY assignee_id INT NOT NULL');
        $this->addSql('ALTER TABLE assignment MODIFY assigned_by_id INT NULL DEFAULT NULL');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA59EC7D60 FOREIGN KEY (assignee_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE assignment ADD CONSTRAINT FK_30C544BA6E6F1246 FOREIGN KEY (assigned_by_id) REFERENCES users (id)');
    }

    private function assertNoNullHistoricalReferences(): void
    {
        $nullableReferences = [
            'task.assignee_id' => 'SELECT COUNT(*) FROM task WHERE assignee_id IS NULL',
            'stage_history.changed_by_id' => 'SELECT COUNT(*) FROM stage_history WHERE changed_by_id IS NULL',
            'interaction.created_by_id' => 'SELECT COUNT(*) FROM interaction WHERE created_by_id IS NULL',
            'import_batch.created_by_id' => 'SELECT COUNT(*) FROM import_batch WHERE created_by_id IS NULL',
            'assignment.assignee_id' => 'SELECT COUNT(*) FROM assignment WHERE assignee_id IS NULL',
        ];

        $blockedReferences = [];
        foreach ($nullableReferences as $reference => $sql) {
            if ((int) $this->connection->fetchOne($sql) > 0) {
                $blockedReferences[] = $reference;
            }
        }

        if ([] !== $blockedReferences) {
            throw new \RuntimeException(
                'Cannot safely roll back migration '
                .self::class
                .': historical rows contain NULL references in '
                .implode(', ', $blockedReferences)
                .'. Restore attribution or assign data before rolling back; no data was deleted.',
            );
        }
    }
}
