<?php

declare(strict_types=1);

namespace App\Enums;

enum AiRequestStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case RateLimited = 'rate_limited';
    case InvalidOutput = 'invalid_output';
}
