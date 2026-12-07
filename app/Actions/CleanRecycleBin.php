<?php

namespace App\Actions;

use App\Data\MediaManagementSettings;
use App\Models\ArrPathMapping;
use App\Models\Conversion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final readonly class CleanRecycleBin
{
    public function __construct(private FindMountPoint $findMountPoint) {}

    /**
     * @param  Collection<int, string>|null  $extraPaths
     */
    public function handle(?MediaManagementSettings $settings = null, ?Collection $extraPaths = null): int
    {
        $settings ??= MediaManagementSettings::current();

        if ($settings->recycleBinCleanupDays <= 0) {
            return 0;
        }

        $cutoff = now()->startOfDay()->subDays($settings->recycleBinCleanupDays);
        $deleted = 0;

        foreach ($this->mountPoints($extraPaths) as $mountPoint) {
            $bin = $mountPoint.'/'.ReplaceOriginal::RECYCLE_BIN;

            if (! File::isDirectory($bin)) {
                continue;
            }

            foreach (File::directories($bin) as $dateDirectory) {
                $folderName = File::basename($dateDirectory);

                if (! Str::isMatch('/^\d{4}-\d{2}-\d{2}$/', $folderName)) {
                    continue;
                }

                $date = CarbonImmutable::createFromFormat('!Y-m-d', $folderName);

                if ($date === null || ! $date->lt($cutoff)) {
                    continue;
                }

                $deleted += count(File::allFiles($dateDirectory));
                File::deleteDirectory($dateDirectory);
            }

            if (File::directories($bin) === [] && File::files($bin) === []) {
                File::deleteDirectory($bin);
            }
        }

        return $deleted;
    }

    /**
     * @param  Collection<int, string>|null  $extraPaths
     * @return Collection<int, string>
     */
    private function mountPoints(?Collection $extraPaths): Collection
    {
        $recycledPaths = Conversion::query()
            ->whereNotNull('recycled_path')
            ->pluck('recycled_path')
            ->filter(fn (mixed $path): bool => is_string($path))
            ->map(fn (string $path): string => File::dirname($path));

        $mappedPaths = ArrPathMapping::query()
            ->pluck('local_path')
            ->filter(fn (mixed $path): bool => is_string($path));

        return $recycledPaths
            ->merge($mappedPaths)
            ->merge($extraPaths ?? collect())
            ->filter(fn (string $path): bool => File::isDirectory($path))
            ->map(fn (string $path): ?string => $this->findMountPoint->handle($path))
            ->filter(fn (?string $mount): bool => $mount !== null && $mount !== '/' && File::isDirectory($mount))
            ->unique()
            ->values();
    }
}
