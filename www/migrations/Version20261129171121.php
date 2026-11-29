<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129171121 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE game_players (id INT AUTO_INCREMENT NOT NULL, joined_at DATETIME NOT NULL, turn_order INT DEFAULT NULL, game_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_B38C3C89E48FD905 (game_id), INDEX IDX_GAME_PLAYERS_USER (user_id), INDEX IDX_GAME_PLAYERS_TURN_ORDER (game_id, turn_order), UNIQUE INDEX UNIQ_GAME_PLAYERS_GAME_USER (game_id, user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE games (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, started_at DATETIME DEFAULT NULL, finished_at DATETIME DEFAULT NULL, created_by_id INT NOT NULL, INDEX IDX_GAMES_CREATED_BY (created_by_id), INDEX IDX_GAMES_STATUS (status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE game_players ADD CONSTRAINT FK_B38C3C89E48FD905 FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_players ADD CONSTRAINT FK_B38C3C89A76ED395 FOREIGN KEY (user_id) REFERENCES game_user (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE games ADD CONSTRAINT FK_FF232B31B03A8386 FOREIGN KEY (created_by_id) REFERENCES game_user (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game_players DROP FOREIGN KEY FK_B38C3C89E48FD905');
        $this->addSql('ALTER TABLE game_players DROP FOREIGN KEY FK_B38C3C89A76ED395');
        $this->addSql('ALTER TABLE games DROP FOREIGN KEY FK_FF232B31B03A8386');
        $this->addSql('DROP TABLE game_players');
        $this->addSql('DROP TABLE games');
    }
}
