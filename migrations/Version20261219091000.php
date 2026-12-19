<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219091000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add real track listen statistics.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE track ADD listen_count INT DEFAULT 0 NOT NULL');
        $this->addSql('CREATE TABLE track_listen (id INT AUTO_INCREMENT NOT NULL, track_id INT NOT NULL, listener_id INT DEFAULT NULL, session_hash VARCHAR(64) NOT NULL, listened_on DATE NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_8AE6A6145ED23C43 (track_id), INDEX IDX_8AE6A6141F1B7BB3 (listener_id), UNIQUE INDEX UNIQ_TRACK_LISTEN_SESSION_DAY (track_id, session_hash, listened_on), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE track_listen ADD CONSTRAINT FK_8AE6A6145ED23C43 FOREIGN KEY (track_id) REFERENCES track (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE track_listen ADD CONSTRAINT FK_8AE6A6141F1B7BB3 FOREIGN KEY (listener_id) REFERENCES `user` (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE track_listen');
        $this->addSql('ALTER TABLE track DROP listen_count');
    }
}
