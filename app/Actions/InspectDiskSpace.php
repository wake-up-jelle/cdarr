<?php

namespace App\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

final readonly class InspectDiskSpace
{
    public function __construct(private FindMountPoint $findMountPoint) {}

    /**
     * @param  Collection<int, string>  $paths
     * @return Collection<int, array{path: string, freeSpace: int, totalSpace: int}>
     */
    public function handle(Collection $paths): Collection
    {
        return $paths
            ->filter(fn (string $path): bool => File::isDirectory($path))
            ->map(fn (string $path): ?string => $this->findMountPoint->handle($path))
            ->filter(fn (?string $mountPoint): bool => $mountPoint !== null && File::isDirectory($mountPoint))
            ->unique()
            ->map(fn (string $mountPoint): ?array => $this->space($mountPoint))
            ->filter()
            ->sortBy('path')
            ->values();
    }

    /**
     * @return array{path: string, freeSpace: int, totalSpace: int}|null
     */
    private function space(string $mountPoint): ?array
    {
        $freeSpace = disk_free_space($mountPoint);
        $totalSpace = disk_total_space($mountPoint);

        if ($freeSpace === false || $totalSpace === false || $totalSpace <= 0) {
            return null;
        }

        return [
            'path' => $mountPoint,
            'freeSpace' => (int) $freeSpace,
            'totalSpace' => (int) $totalSpace,
        ];
    }
}
