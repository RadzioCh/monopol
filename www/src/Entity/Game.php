<?php

namespace App\Entity;

use App\Enum\GameStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'games')]
#[ORM\Index(name: 'IDX_GAMES_CREATED_BY', columns: ['created_by_id'])]
#[ORM\Index(name: 'IDX_GAMES_STATUS', columns: ['status'])]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_id', nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    #[ORM\Column(length: 20, enumType: GameStatus::class)]
    private GameStatus $status = GameStatus::Preparing;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    #[ORM\ManyToOne(targetEntity: GamePlayer::class)]
    #[ORM\JoinColumn(name: 'current_player_id', nullable: true, onDelete: 'SET NULL')]
    private ?GamePlayer $currentPlayer = null;

    /** @var Collection<int, GamePlayer> */
    #[ORM\OneToMany(targetEntity: GamePlayer::class, mappedBy: 'game', cascade: ['persist'], orphanRemoval: true)]
    private Collection $players;

    public function __construct(User $createdBy)
    {
        $this->createdBy = $createdBy;
        $this->createdAt = new \DateTimeImmutable();
        $this->players = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getCreatedBy(): User { return $this->createdBy; }
    public function getStatus(): GameStatus { return $this->status; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getStartedAt(): ?\DateTimeImmutable { return $this->startedAt; }
    public function getFinishedAt(): ?\DateTimeImmutable { return $this->finishedAt; }
    public function getCurrentPlayer(): ?GamePlayer { return $this->currentPlayer; }
    public function setCurrentPlayer(?GamePlayer $player): void { $this->currentPlayer = $player; }
    /** @return Collection<int, GamePlayer> */
    public function getPlayers(): Collection { return $this->players; }

    public function addPlayer(User $user, ?int $turnOrder = null): GamePlayer
    {
        foreach ($this->players as $player) {
            if ($player->getUser() === $user) {
                return $player;
            }
        }

        $player = new GamePlayer($this, $user, $turnOrder ?? $this->players->count());
        $this->players->add($player);

        return $player;
    }

    public function removePlayer(GamePlayer $player): void
    {
        if ($player->getGame() === $this) {
            $this->players->removeElement($player);
        }
    }

    public function start(\DateTimeImmutable $at): void
    {
        $this->status = GameStatus::InProgress;
        $this->startedAt = $at;
    }

    public function finish(\DateTimeImmutable $at): void
    {
        $this->status = GameStatus::Finished;
        $this->finishedAt = $at;
    }
}
