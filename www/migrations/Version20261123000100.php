<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261123000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds an index to the game user display name';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IDX_GAME_USER_DISPLAY_NAME ON game_user (display_name)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_GAME_USER_DISPLAY_NAME ON game_user');
    }
}
