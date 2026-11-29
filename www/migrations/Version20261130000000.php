<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Makes game user display names unique';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_user DROP INDEX IDX_GAME_USER_DISPLAY_NAME, ADD UNIQUE INDEX uniq_game_user_display_name (display_name)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_user DROP INDEX uniq_game_user_display_name, ADD INDEX IDX_GAME_USER_DISPLAY_NAME (display_name)');
    }
}
