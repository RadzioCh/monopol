<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129181926 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game_players ADD color VARCHAR(7) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_GAME_PLAYERS_GAME_COLOR ON game_players (game_id, color)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_GAME_PLAYERS_GAME_COLOR ON game_players');
        $this->addSql('ALTER TABLE game_players DROP color');
    }
}
