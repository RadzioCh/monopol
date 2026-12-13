<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'game_players')]
#[ORM\UniqueConstraint(name: 'UNIQ_GAME_PLAYERS_GAME_USER', columns: ['game_id', 'user_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_GAME_PLAYERS_GAME_COLOR', columns: ['game_id', 'color'])]
#[ORM\Index(name: 'IDX_GAME_PLAYERS_USER', columns: ['user_id'])]
#[ORM\Index(name: 'IDX_GAME_PLAYERS_TURN_ORDER', columns: ['game_id', 'turn_order'])]
class GamePlayer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Game::class, inversedBy: 'players')]
    #[ORM\JoinColumn(name: 'game_id', nullable: false, onDelete: 'CASCADE')]
    private Game $game;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'RESTRICT')]
    private User $user;

    #[ORM\Column]
    private \DateTimeImmutable $joinedAt;

    #[ORM\Column(nullable: true)]
    private ?int $turnOrder;

    #[ORM\Column(length: 7, nullable: true)]
    private ?string $color = null;

    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    private ?int $position = null;

    public function __construct(Game $game, User $user, ?int $turnOrder = null)
    {
        $this->game = $game;
        $this->user = $user;
        $this->turnOrder = $turnOrder;
        $this->joinedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getGame(): Game { return $this->game; }
    public function getUser(): User { return $this->user; }
    public function getJoinedAt(): \DateTimeImmutable { return $this->joinedAt; }
    public function getTurnOrder(): ?int { return $this->turnOrder; }
    public function getColor(): ?string { return $this->color; }
    public function setColor(?string $color): void { $this->color = $color; }
    public function getPosition(): ?int { return $this->position; }
    public function setPosition(int $position): void
    {
        if ($position < 1 || $position > 40) {
            throw new \InvalidArgumentException('Pozycja musi mieścić się w zakresie 1–40.');
        }

        $this->position = $position;
    }
    public function initializePosition(): void { $this->position ??= 1; }
}
