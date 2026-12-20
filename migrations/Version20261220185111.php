<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261220185111 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow multiple listens of a track in the same session and day.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_TRACK_LISTEN_SESSION_DAY ON track_listen');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Repeated listens cannot be collapsed without losing listening history.');
    }
}
