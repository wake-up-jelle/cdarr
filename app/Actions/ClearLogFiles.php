<?php

namespace App\Actions;

use App\Data\LogFile;
use Illuminate\Support\Facades\File;

final readonly class ClearLogFiles
{
    public function __construct(private ListLogFiles $listLogFiles) {}

    public function handle(): int
    {
        return $this->listLogFiles->handle()
            ->map(fn (LogFile $file): ?string => $this->listLogFiles->resolvePath($file->filename))
            ->filter()
            ->filter(fn (string $path): bool => File::delete($path))
            ->count();
    }
}
