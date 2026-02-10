<?php

declare(strict_types=1);

namespace App\Enums;

enum RoundStatus: string
{
    case Generating = 'generating';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
