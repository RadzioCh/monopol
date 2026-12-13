<?php

namespace App\Controller;

use App\Entity\GamePlayer;
use App\Entity\Game;
use App\Entity\User;
use App\Enum\GameStatus;
use App\Svg\GameBoard;
use Doctrine\ORM\EntityManagerInterface;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('home.html.twig');
    }

    #[Route('/ustawienia-gry', name: 'app_game_settings', methods: ['GET'])]
    public function gameSettings(): Response
    {
        return $this->render('game/settings.html.twig');
    }

    #[Route('/api/uzytkownicy', name: 'app_player_search', methods: ['GET'])]
    public function searchPlayers(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $query = trim((string) $request->query->get('q', ''));
        if (mb_strlen($query) < 2) {
            return $this->json([]);
        }

        $users = $entityManager->getRepository(User::class)->createQueryBuilder('user')
            ->select('user.id, user.displayName')
            ->andWhere('LOWER(user.displayName) LIKE LOWER(:query)')
            ->setParameter('query', '%'.$query.'%')
            ->orderBy('user.displayName', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getArrayResult();

        return $this->json($users);
    }

    #[Route('/logowanie', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(): Response
    {
        return $this->render('security/login.html.twig');
    }

    #[Route('/wylogowanie', name: 'app_logout', methods: ['GET'])]
    public function logout(): void
    {
        throw new \LogicException('Wylogowanie obsługuje firewall Symfony.');
    }

    #[Route('/gra', name: 'app_game', methods: ['GET'])]
    public function game(Request $request, GameBoard $gameBoard, EntityManagerInterface $entityManager, CsrfTokenManagerInterface $csrfTokenManager): Response
    {
        $game = null;
        if ($request->query->has('id')) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $player = $entityManager->getRepository(GamePlayer::class)->findOneBy([
                'game' => $request->query->getInt('id'),
                'user' => $user,
            ]);
            $game = $player?->getGame();
            if ($game?->getStatus() !== GameStatus::InProgress) {
                throw $this->createNotFoundException('Nie znaleziono rozgrywki.');
            }
        }

        return $this->render('game.html.twig', [
            'game' => $game,
            'positions_url' => $game ? $this->generateUrl('app_game_positions', ['id' => $game->getId()]) : null,
            'roll_url' => $game ? $this->generateUrl('app_game_roll', ['id' => $game->getId()]) : null,
            'roll_csrf_token' => $game ? $csrfTokenManager->getToken('roll_'.$game->getId())->getValue() : null,
            'game_icons' => $gameBoard->icons(),
            'number_wheel' => $gameBoard->numberWheel(),
        ]);
    }

    #[Route('/gry/{id}/pozycje', name: 'app_game_positions', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function positions(Game $game, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User || $game->getStatus() !== GameStatus::InProgress) {
            throw $this->createAccessDeniedException();
        }

        $players = $entityManager->getRepository(GamePlayer::class)->findBy(['game' => $game], ['turnOrder' => 'ASC']);
        if (!array_filter($players, static fn (GamePlayer $player): bool => $player->getUser()->getId() === $user->getId())) {
            throw $this->createAccessDeniedException();
        }

        return $this->json([
            'currentPlayerId' => $game->getCurrentPlayer()?->getId(),
            'currentUserId' => $user->getId(),
            'players' => array_map(static fn (GamePlayer $player): array => [
            'id' => $player->getId(),
            'userId' => $player->getUser()->getId(),
            'name' => $player->getUser()->getDisplayName(),
            'position' => $player->getPosition(),
            'color' => $player->getColor(),
            'turnOrder' => $player->getTurnOrder(),
        ], $players),
        ]);
    }
}
