<?php

namespace App\Controller;

use App\Entity\GamePlayer;
use App\Entity\User;
use App\Enum\GameStatus;
use App\Svg\GameBoard;
use Doctrine\ORM\EntityManagerInterface;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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
    public function game(Request $request, GameBoard $gameBoard, EntityManagerInterface $entityManager): Response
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
            'game_icons' => $gameBoard->icons(),
            'number_wheel' => $gameBoard->numberWheel(),
        ]);
    }
}
