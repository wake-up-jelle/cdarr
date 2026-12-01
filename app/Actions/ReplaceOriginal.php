<?php

namespace App\Actions;

use App\Exceptions\ReplaceFailed;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

final readonly class ReplaceOriginal
{
    public const string RECYCLE_BIN = '.cdarr-recycle';

    public function __construct(private FindMountPoint $findMountPoint) {}

    public static function replacementPathFor(string $original): string
    {
        return File::dirname($original).'/'.File::name($original).'.mp4';
    }

    public function recycleBinPathFor(string $original, bool $useRecycleBin): ?string
    {
        $mountPoint = $this->mountPointOf($original);

        if ($mountPoint === '/') {
            throw new ReplaceFailed($original, 'it is not on a mounted volume, so it lives inside the container. Mount the media folder into the container.');
        }

        $replacement = self::replacementPathFor($original);

        if ($replacement !== $original && File::exists($replacement)) {
            throw new ReplaceFailed($original, "{$replacement} already exists.");
        }

        if (! $useRecycleBin) {
            return null;
        }

        $recycled = $mountPoint.'/'.self::RECYCLE_BIN.'/'.now()->format('Y-m-d').'/'.Str::after($original, "{$mountPoint}/");

        return $this->unusedPath($recycled);
    }

    public function handle(string $original, string $converted, bool $useRecycleBin): ?string
    {
        $recycled = $this->recycleBinPathFor($original, $useRecycleBin);
        $replacement = self::replacementPathFor($original);
        $mountPoint = $this->mountPointOf($original);

        if ($this->mountPointOf($converted) !== $mountPoint) {
            throw new ReplaceFailed($original, "{$converted} is on another mount than {$mountPoint}, so it can't be moved there in one step.");
        }

        if ($recycled === null) {
            $this->move($converted, $replacement, $original);

            if ($replacement !== $original) {
                File::delete($original);
            }

            return null;
        }

        File::ensureDirectoryExists(File::dirname($recycled));
        $this->move($original, $recycled, $original);

        try {
            $this->move($converted, $replacement, $original);
        } catch (ReplaceFailed $exception) {
            File::move($recycled, $original);

            throw $exception;
        }

        return $recycled;
    }

    private function mountPointOf(string $path): string
    {
        return $this->findMountPoint->handle($path)
            ?? throw new ReplaceFailed($path, 'could not find which mount holds it, so it is not safe to move.');
    }

    private function move(string $from, string $to, string $original): void
    {
        try {
            $moved = File::move($from, $to);
        } catch (Throwable $exception) {
            throw new ReplaceFailed($original, "moving {$from} to {$to} failed: {$exception->getMessage()}");
        }

        if (! $moved) {
            throw new ReplaceFailed($original, "moving {$from} to {$to} failed.");
        }
    }

    private function unusedPath(string $path): string
    {
        $candidate = $path;

        for ($attempt = 2; File::exists($candidate); $attempt++) {
            $candidate = File::dirname($path).'/'.File::name($path)." ({$attempt}).".File::extension($path);
        }

        return $candidate;
    }
}
