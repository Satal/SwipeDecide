<?php

declare(strict_types=1);

namespace App\Enums;

enum ExportLinkType: string
{
    case Readonly = 'readonly';
    case Collaborative = 'collaborative';
}
