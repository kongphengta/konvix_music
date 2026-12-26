<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226081337 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add listener playlists and ordered playlist tracks.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE playlist (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, is_public TINYINT DEFAULT 0 NOT NULL, slug VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, owner_id INT NOT NULL, UNIQUE INDEX UNIQ_D782112D989D9B62 (slug), INDEX IDX_PLAYLIST_OWNER_CREATED (owner_id, created_at), INDEX IDX_D782112D7E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE playlist_item (id INT AUTO_INCREMENT NOT NULL, position INT NOT NULL, added_at DATETIME NOT NULL, playlist_id INT NOT NULL, track_id INT NOT NULL, INDEX IDX_PLAYLIST_POSITION (playlist_id, position), UNIQUE INDEX UNIQ_PLAYLIST_TRACK (playlist_id, track_id), INDEX IDX_BF02127C6BBD148 (playlist_id), INDEX IDX_BF02127C5ED23C43 (track_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE playlist ADD CONSTRAINT FK_D782112D7E3C61F9 FOREIGN KEY (owner_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE playlist_item ADD CONSTRAINT FK_BF02127C6BBD148 FOREIGN KEY (playlist_id) REFERENCES playlist (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE playlist_item ADD CONSTRAINT FK_BF02127C5ED23C43 FOREIGN KEY (track_id) REFERENCES track (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE playlist DROP FOREIGN KEY FK_D782112D7E3C61F9');
        $this->addSql('ALTER TABLE playlist_item DROP FOREIGN KEY FK_BF02127C6BBD148');
        $this->addSql('ALTER TABLE playlist_item DROP FOREIGN KEY FK_BF02127C5ED23C43');
        $this->addSql('DROP TABLE playlist');
        $this->addSql('DROP TABLE playlist_item');
    }
}
