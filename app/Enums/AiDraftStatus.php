<?php

declare(strict_types=1);

namespace App\Enums;

enum AiDraftStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Discarded = 'discarded';
    case Expired = 'expired';
}
