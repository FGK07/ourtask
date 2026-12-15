<?php

declare(strict_types=1);

namespace App\Http\Requests\Ai;

class ConfirmAiDraftRequest extends UpdateAiDraftRequest
{
    // Inherits payload validation rules for optional inline edits during confirmation.
}
