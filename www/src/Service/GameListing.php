<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\User;
use App\Enum\GameStatus;
use Doctrine\ORM\EntityManagerInterface;

final class GameListing
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /** @return list<Game> */
    public function activeFor(User $user, int $limit = 10): array
    {
        return $this->queryFor($user)
            ->andWhere('game.status IN (:statuses)')
            ->setParameter('statuses', [GameStatus::Preparing->value, GameStatus::InProgress->value])
            ->orderBy('game.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Game> */
    public function allFor(User $user): array
    {
        return $this->queryFor($user, true)
            ->orderBy('game.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    private function queryFor(User $user, bool $fetchParticipants = false): \Doctrine\ORM\QueryBuilder
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select($fetchParticipants ? 'DISTINCT game, participants, participant' : 'DISTINCT game')
            ->from(Game::class, 'game')
            ->innerJoin('game.players', 'membership')
            ->andWhere('membership.user = :user')
            ->setParameter('user', $user);

        if ($fetchParticipants) {
            $queryBuilder
                ->leftJoin('game.players', 'participants')
                ->leftJoin('participants.user', 'participant');
        }

        return $queryBuilder;
    }
}
