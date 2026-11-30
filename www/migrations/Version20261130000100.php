<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the current board position to game players';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_players ADD COLUMN position SMALLINT DEFAULT NULL, ADD CONSTRAINT CHK_GAME_PLAYERS_POSITION CHECK (position BETWEEN 1 AND 40)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_players DROP CHECK CHK_GAME_PLAYERS_POSITION, DROP COLUMN position');
    }
}
