<?php

namespace App\Enum;

enum GameStatus: string
{
    case Preparing = 'preparing';
    case InProgress = 'in_progress';
    case Finished = 'finished';
}
