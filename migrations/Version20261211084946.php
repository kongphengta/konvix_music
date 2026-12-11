<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261211084946 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the duration column to Track.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE track ADD duration INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE track DROP duration');
    }
}
