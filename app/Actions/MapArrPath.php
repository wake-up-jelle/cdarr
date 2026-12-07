<?php

namespace App\Actions;

use App\Models\ArrConnection;
use App\Models\ArrPathMapping;
use Illuminate\Support\Str;

final class MapArrPath
{
    public static function normalize(string $path): string
    {
        $normalized = Str::of($path)->trim()->replace('\\', '/')->toString();

        if ($normalized === '' || $normalized === '/') {
            return $normalized;
        }

        return Str::rtrim($normalized, '/');
    }

    public static function isWithin(string $path, string $directory): bool
    {
        $path = self::normalize($path);
        $directory = self::normalize($directory);

        if ($path === '' || $directory === '') {
            return false;
        }

        return $path === $directory || Str::startsWith($path, $directory === '/' ? '/' : "{$directory}/");
    }

    public function toLocal(ArrConnection $connection, string $remotePath): string
    {
        return $this->remap($connection, $remotePath, 'remote_path', 'local_path');
    }

    public function toRemote(ArrConnection $connection, string $localPath): string
    {
        return $this->remap($connection, $localPath, 'local_path', 'remote_path');
    }

    private function remap(ArrConnection $connection, string $path, string $fromColumn, string $toColumn): string
    {
        $normalizedPath = self::normalize($path);

        if ($normalizedPath === '') {
            return $path;
        }

        $mappings = $connection->pathMappings
            ->sortByDesc(fn (ArrPathMapping $mapping): int => strlen(self::normalize((string) $mapping->{$fromColumn})));

        foreach ($mappings as $mapping) {
            $from = self::normalize((string) $mapping->{$fromColumn});
            $to = self::normalize((string) $mapping->{$toColumn});

            if ($from === '' || $to === '') {
                continue;
            }

            if ($normalizedPath === $from) {
                return $to;
            }

            $prefix = $from === '/' ? '/' : "{$from}/";

            if (Str::startsWith($normalizedPath, $prefix)) {
                $suffix = Str::after($normalizedPath, $prefix);

                return $to === '/' ? "/{$suffix}" : "{$to}/{$suffix}";
            }
        }

        return $path;
    }
}
