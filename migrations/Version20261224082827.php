<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224082827 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add public track comments written by listener accounts.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE track_comment (id INT AUTO_INCREMENT NOT NULL, content LONGTEXT NOT NULL, created_at DATETIME NOT NULL, track_id INT NOT NULL, author_id INT NOT NULL, INDEX IDX_TRACK_COMMENT_TRACK_CREATED (track_id, created_at), INDEX IDX_4DEACA715ED23C43 (track_id), INDEX IDX_4DEACA71F675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE track_comment ADD CONSTRAINT FK_4DEACA715ED23C43 FOREIGN KEY (track_id) REFERENCES track (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE track_comment ADD CONSTRAINT FK_4DEACA71F675F31B FOREIGN KEY (author_id) REFERENCES `user` (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE track_comment DROP FOREIGN KEY FK_4DEACA715ED23C43');
        $this->addSql('ALTER TABLE track_comment DROP FOREIGN KEY FK_4DEACA71F675F31B');
        $this->addSql('DROP TABLE track_comment');
    }
}
