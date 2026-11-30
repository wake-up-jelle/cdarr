<?php

namespace App\Http\Middleware;

use App\Enums\AuthenticationRequired;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSetupPending
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(
            AuthenticationRequired::current() === AuthenticationRequired::External || User::query()->exists(),
            Response::HTTP_NOT_FOUND,
        );

        return $next($request);
    }
}
