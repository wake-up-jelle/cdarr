<?php

namespace App\Http\Controllers;

use App\Enums\AuthenticationRequired;
use App\Http\Requests\SetupRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class SetupController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/Setup', [
            'authenticationRequiredOptions' => AuthenticationRequired::options(),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(SetupRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): ?User {
            $request->enum('authentication_required', AuthenticationRequired::class)?->save();

            return $request->usesExternalAuthentication()
                ? null
                : User::create($request->safe()->only(['username', 'password']));
        });

        if ($user !== null) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        return to_route('activity.queue');
    }
}
