<?php

declare(strict_types=1);

namespace App\Enums;

enum InboxItemStatus: string
{
    case Unprocessed = 'unprocessed';
    case Processed = 'processed';
    case Archived = 'archived';
}
