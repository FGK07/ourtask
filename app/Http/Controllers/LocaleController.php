<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserLocale;
use App\Http\Requests\SwitchLocaleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    /**
     * Persist the selected locale for the guest session or authenticated user.
     */
    public function __invoke(SwitchLocaleRequest $request): RedirectResponse
    {
        $locale = UserLocale::from($request->validated('locale'));

        $request->session()->put('locale', $locale->value);

        if ($user = $request->user()) {
            $user->locale = $locale;
            $user->save();
        }

        App::setLocale($locale->value);

        return back();
    }
}
