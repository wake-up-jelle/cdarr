<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Str;

class TrustConfiguredProxies extends TrustProxies
{
    public const string SETTING = 'trusted_networks';

    /**
     * @return array<int, string>|string|null
     */
    protected function proxies(): array|string|null
    {
        try {
            $raw = trim((string) (Setting::read(self::SETTING) ?? ''));
        } catch (QueryException) {
            return null;
        }

        if ($raw === '') {
            return null;
        }

        if ($raw === '*') {
            return '*';
        }

        $entries = Str::of($raw)
            ->explode(',')
            ->map(fn (string $entry): string => trim($entry))
            ->filter()
            ->values()
            ->all();

        return $entries === [] ? null : $entries;
    }
}
