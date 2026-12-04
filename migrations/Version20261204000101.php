<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261204000101 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add genre, description, and language metadata to Track.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE track ADD genre VARCHAR(100) DEFAULT NULL, ADD description LONGTEXT DEFAULT NULL, ADD language VARCHAR(100) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE track DROP genre, DROP description, DROP language');
    }
}
