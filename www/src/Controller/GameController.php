<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\GamePlayer;
use App\Entity\User;
use App\Enum\GameStatus;
use App\Game\GameTokenColors;
use App\Service\GameListing;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/moje-gry', name: 'app_my_games', methods: ['GET'])]
    public function myGames(GameListing $gameListing): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('game/list.html.twig', [
            'games' => $gameListing->allFor($user),
        ]);
    }

    #[Route('/gry', name: 'app_game_create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $entityManager): Response
    {
        $creator = $this->getUser();
        if (!$creator instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('create_game', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }

        $playerIds = $this->readPlayerIds($request);
        if (count($playerIds) > 3) {
            $this->addFlash('error', 'Gra może mieć maksymalnie 4 uczestników, wliczając mistrza gry.');

            return $this->redirectToRoute('app_game_settings');
        }

        $players = $playerIds === [] ? [] : $entityManager->getRepository(User::class)->findBy(['id' => $playerIds]);
        $game = new Game($creator);
        $game->addPlayer($creator, 0);

        $turnOrder = 1;
        foreach ($players as $player) {
            if ($player->getId() !== $creator->getId()) {
                $game->addPlayer($player, $turnOrder++);
            }
        }

        $entityManager->persist($game);
        $entityManager->flush();

        return $this->redirectToRoute('app_game_manage', ['id' => $game->getId()]);
    }

    #[Route('/gry/{id}/ustawienia', name: 'app_game_manage', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function manage(Game $game): Response
    {
        $currentUser = $this->getUser();
        $isParticipant = false;
        if ($currentUser instanceof User) {
            foreach ($game->getPlayers() as $player) {
                if ($player->getUser()->getId() === $currentUser->getId()) {
                    $isParticipant = true;
                    break;
                }
            }
        }

        if (!$isParticipant) {
            throw $this->createAccessDeniedException();
        }

        $isMaster = $currentUser instanceof User && $game->getCreatedBy()->getId() === $currentUser->getId();

        return $this->render('game/manage.html.twig', [
            'game' => $game,
            'is_master' => $isMaster,
            'can_manage' => $isMaster && $game->getStatus() === GameStatus::Preparing,
            'available_slots' => max(0, 4 - $game->getPlayers()->count()),
            'token_colors' => GameTokenColors::ALL,
            'has_players_without_color' => $game->getPlayers()->exists(
                static fn ($key, GamePlayer $player): bool => $player->getColor() === null,
            ),
        ]);
    }

    #[Route('/gry/{id}/plansza', name: 'app_game_enter_board', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function enterBoard(Game $game, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || $game->getStatus() !== GameStatus::InProgress) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('enter_board_'.$game->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }

        return $entityManager->wrapInTransaction(function () use ($game, $user, $entityManager): Response {
            $entityManager->lock($game, LockMode::PESSIMISTIC_WRITE);
            $players = $game->getPlayers();
            if (!$players->exists(static fn ($key, GamePlayer $player): bool => $player->getUser()->getId() === $user->getId())) {
                throw $this->createAccessDeniedException();
            }

            $playersWithoutColor = $players->filter(static fn (GamePlayer $player): bool => $player->getColor() === null);
            $usedColors = $players->map(static fn (GamePlayer $player): ?string => $player->getColor())->toArray();
            $availableColors = array_values(array_diff(GameTokenColors::values(), $usedColors));
            if (count($availableColors) < $playersWithoutColor->count()) {
                $this->addFlash('error', 'Brakuje wolnych kolorów dla części graczy.');

                return $this->redirectToRoute('app_game_manage', ['id' => $game->getId()], Response::HTTP_SEE_OTHER);
            }

            foreach ($playersWithoutColor as $player) {
                $player->setColor(array_shift($availableColors));
            }

            foreach ($players as $player) {
                $player->initializePosition();
            }
            $orderedPlayers = $entityManager->getRepository(GamePlayer::class)->findBy(['game' => $game], ['turnOrder' => 'ASC']);
            if ($game->getCurrentPlayer() === null && $orderedPlayers !== []) {
                $game->setCurrentPlayer($orderedPlayers[0]);
            }

            return $this->redirectToRoute('app_game', ['id' => $game->getId()], Response::HTTP_SEE_OTHER);
        });
    }

    #[Route('/gry/{id}/rzut', name: 'app_game_roll', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function roll(Game $game, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('roll_'.$game->getId(), (string) $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => 'Nieprawidłowy token.'], Response::HTTP_FORBIDDEN);
        }

        $result = $entityManager->wrapInTransaction(function () use ($game, $user, $entityManager): array {
            $entityManager->lock($game, LockMode::PESSIMISTIC_WRITE);
            if ($game->getStatus() !== GameStatus::InProgress) {
                return ['error' => 'Gra nie jest aktywna.', 'status' => Response::HTTP_CONFLICT];
            }

            $players = $entityManager->getRepository(GamePlayer::class)->findBy(['game' => $game], ['turnOrder' => 'ASC']);
            $current = $game->getCurrentPlayer();
            if (!$current || $current->getUser()->getId() !== $user->getId()) {
                return ['error' => 'Teraz nie jest Twój ruch.', 'status' => Response::HTTP_CONFLICT];
            }

            $roll = random_int(0, 12);
            $current->setPosition(((($current->getPosition() ?? 1) - 1 + $roll) % 40) + 1);
            $index = array_search($current->getId(), array_map(static fn (GamePlayer $player): ?int => $player->getId(), $players), true);
            $game->setCurrentPlayer($players[($index + 1) % count($players)]);
            $entityManager->flush();

            return ['roll' => $roll];
        });

        if (isset($result['error'])) {
            return $this->json(['error' => $result['error']], $result['status']);
        }

        return $this->json($result);
    }

    #[Route('/gry/{id}/kolor', name: 'app_game_player_color', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function chooseColor(Game $game, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || $game->getStatus() !== GameStatus::InProgress) {
            throw $this->createAccessDeniedException();
        }

        $payload = $request->toArray();
        if (!$this->isCsrfTokenValid('choose_color_'.$game->getId(), (string) ($payload['_token'] ?? ''))) {
            return $this->json(['error' => 'Nieprawidłowy token formularza.'], Response::HTTP_FORBIDDEN);
        }

        return $entityManager->wrapInTransaction(function () use ($game, $user, $payload, $entityManager): Response {
            $entityManager->lock($game, LockMode::PESSIMISTIC_WRITE);
            $gamePlayerRepository = $entityManager->getRepository(GamePlayer::class);
            $gamePlayer = $gamePlayerRepository->findOneBy(['game' => $game, 'user' => $user]);
            if (!$gamePlayer) {
                throw $this->createAccessDeniedException();
            }

            $color = (string) ($payload['color'] ?? '');
            if (!in_array($color, GameTokenColors::values(), true)) {
                return $this->json(['error' => 'Wybrany kolor nie jest dostępny.'], Response::HTTP_BAD_REQUEST);
            }

            $colorOwner = $gamePlayerRepository->findOneBy(['game' => $game, 'color' => $color]);
            if ($colorOwner && $colorOwner->getId() !== $gamePlayer->getId()) {
                return $this->json(['error' => 'Ten kolor został już wybrany przez innego gracza.'], Response::HTTP_CONFLICT);
            }

            $gamePlayer->setColor($color);

            return $this->json(['color' => $color]);
        });
    }

    #[Route('/gry/{id}/rozpocznij', name: 'app_game_start', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function start(Game $game, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertCanManage($game);
        if (!$this->isCsrfTokenValid('start_game_'.$game->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }

        $game->start(new \DateTimeImmutable());
        $entityManager->flush();

        return $this->redirectToRoute('app_game_manage', ['id' => $game->getId()]);
    }

    #[Route('/gry/{id}/uczestnicy', name: 'app_game_add_players', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function addPlayers(Game $game, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertCanManage($game);
        if (!$this->isCsrfTokenValid('add_players_'.$game->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }

        $availableSlots = max(0, 4 - $game->getPlayers()->count());
        $playerIds = $this->readPlayerIds($request);
        if (count($playerIds) > $availableSlots) {
            $this->addFlash('error', 'W grze mogą być maksymalnie 4 uczestników.');

            return $this->redirectToRoute('app_game_manage', ['id' => $game->getId()]);
        }

        $players = $playerIds === [] ? [] : $entityManager->getRepository(User::class)->findBy(['id' => $playerIds]);
        foreach ($players as $player) {
            $game->addPlayer($player);
        }
        $entityManager->flush();

        return $this->redirectToRoute('app_game_manage', ['id' => $game->getId()]);
    }

    #[Route('/gry/{id}/uczestnicy/{playerId}/usun', name: 'app_game_remove_player', requirements: ['id' => '\\d+', 'playerId' => '\\d+'], methods: ['POST'])]
    public function removePlayer(Game $game, int $playerId, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertCanManage($game);
        if (!$this->isCsrfTokenValid('remove_player_'.$game->getId().'_'.$playerId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Nieprawidłowy token formularza.');
        }

        $player = $entityManager->getRepository(GamePlayer::class)->findOneBy([
            'id' => $playerId,
            'game' => $game,
        ]);
        if ($player && $player->getUser()->getId() !== $game->getCreatedBy()->getId()) {
            $game->removePlayer($player);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_game_manage', ['id' => $game->getId()]);
    }

    private function assertCanManage(Game $game): void
    {
        $user = $this->getUser();
        if (!$user instanceof User || $game->getCreatedBy()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }

        if ($game->getStatus() !== GameStatus::Preparing) {
            throw $this->createAccessDeniedException('Uczestników można zmieniać tylko przed rozpoczęciem gry.');
        }
    }

    /** @return list<int> */
    private function readPlayerIds(Request $request): array
    {
        $ids = $request->request->all('player_ids');
        $ids = array_map('intval', is_array($ids) ? $ids : []);

        return array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
    }
}
