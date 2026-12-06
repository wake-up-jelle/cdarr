<?php

namespace App\Http\Middleware;

use App\Actions\EnsureApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireApiKey
{
    public function __construct(private EnsureApiKey $ensureApiKey) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provided = $this->providedKey($request);

        if ($provided === '' || ! hash_equals($this->ensureApiKey->handle(), $provided)) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        return $next($request);
    }

    private function providedKey(Request $request): string
    {
        $header = $request->header('X-Api-Key');

        if (is_string($header) && $header !== '') {
            return $header;
        }

        $query = $request->query('apikey');

        return is_string($query) ? $query : '';
    }
}
