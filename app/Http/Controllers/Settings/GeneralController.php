<?php

namespace App\Http\Controllers\Settings;

use App\Actions\EnsureApiKey;
use App\Enums\AuthenticationRequired;
use App\Enums\LogLevel;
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
    public function edit(EnsureApiKey $ensureApiKey): Response
    {
        return Inertia::render('settings/General', [
            'authenticationRequired' => AuthenticationRequired::current()->value,
            'authenticationRequiredOptions' => AuthenticationRequired::options(),
            'username' => User::query()->value('username'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'apiKey' => $ensureApiKey->handle(),
            'logLevel' => LogLevel::current()->value,
            'logLevelOptions' => LogLevel::options(),
        ]);
    }

    public function update(GeneralSettingsUpdateRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): ?User {
            $request->enum('authentication_required', AuthenticationRequired::class)?->save();
            $request->enum('log_level', LogLevel::class)?->save();

            if ($request->usesExternalAuthentication()) {
                return null;
            }

            $user = $request->credentials() ?? new User;
            $user->fill(
                $request->safe()->collect()->only(['username', 'password'])->filter(fn (?string $value): bool => filled($value))->all(),
            )->save();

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
