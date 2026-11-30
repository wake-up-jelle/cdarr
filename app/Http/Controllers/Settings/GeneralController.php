<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AuthenticationRequired;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\GeneralSettingsUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class GeneralController extends Controller
{
    public function edit(): Response
    {
        $authenticationRequired = AuthenticationRequired::current();

        return Inertia::render('settings/General', [
            'authenticationRequired' => $authenticationRequired->value,
            'authenticationRequiredOptions' => AuthenticationRequired::options(),
            'username' => User::query()->value('username'),
            'requiresCurrentPassword' => $authenticationRequired !== AuthenticationRequired::External,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(GeneralSettingsUpdateRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): ?User {
            $request->enum('authentication_required', AuthenticationRequired::class)?->save();

            if ($request->usesExternalAuthentication()) {
                return null;
            }

            $user = $request->credentials() ?? new User;
            $user->fill(array_filter(
                $request->safe()->only(['username', 'password']),
                fn (?string $value): bool => filled($value),
            ))->save();

            return $user;
        });

        if ($user !== null && ! $request->user() instanceof User) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Settings saved.')]);

        return back();
    }
}
