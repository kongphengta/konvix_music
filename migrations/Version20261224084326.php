<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224084326 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add listener subscriptions to artists.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE artist_subscription (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, listener_id INT NOT NULL, artist_id INT NOT NULL, UNIQUE INDEX UNIQ_ARTIST_SUBSCRIPTION (listener_id, artist_id), INDEX IDX_4B578A561F1B7BB3 (listener_id), INDEX IDX_4B578A56B7970CF8 (artist_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE artist_subscription ADD CONSTRAINT FK_4B578A561F1B7BB3 FOREIGN KEY (listener_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE artist_subscription ADD CONSTRAINT FK_4B578A56B7970CF8 FOREIGN KEY (artist_id) REFERENCES `user` (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE artist_subscription DROP FOREIGN KEY FK_4B578A561F1B7BB3');
        $this->addSql('ALTER TABLE artist_subscription DROP FOREIGN KEY FK_4B578A56B7970CF8');
        $this->addSql('DROP TABLE artist_subscription');
    }
}
