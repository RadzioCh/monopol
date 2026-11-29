<?php

namespace App\Twig;

use App\Entity\User;
use App\Service\GameListing;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\TwigFunction;
use Twig\Extension\AbstractExtension;

final class GameMenuExtension extends AbstractExtension
{
    public function __construct(
        private readonly Security $security,
        private readonly GameListing $gameListing,
    ) {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('sidebar_active_games', $this->getActiveGames(...))];
    }

    /** @return list<\App\Entity\Game> */
    public function getActiveGames(): array
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $this->gameListing->activeFor($user) : [];
    }
}
