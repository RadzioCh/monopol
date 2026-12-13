<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the active player for each game.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE games ADD current_player_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE games ADD CONSTRAINT FK_GAMES_CURRENT_PLAYER FOREIGN KEY (current_player_id) REFERENCES game_players (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_GAMES_CURRENT_PLAYER ON games (current_player_id)');
        $this->addSql('UPDATE games g SET current_player_id = (SELECT gp.id FROM game_players gp WHERE gp.game_id = g.id ORDER BY gp.turn_order ASC LIMIT 1) WHERE g.status = \'in_progress\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE games DROP FOREIGN KEY FK_GAMES_CURRENT_PLAYER');
        $this->addSql('DROP INDEX IDX_GAMES_CURRENT_PLAYER ON games');
        $this->addSql('ALTER TABLE games DROP current_player_id');
    }
}
