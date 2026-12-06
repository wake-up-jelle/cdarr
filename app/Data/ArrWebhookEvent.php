<?php

namespace App\Data;

use Illuminate\Support\Collection;

final readonly class ArrWebhookEvent
{
    /**
     * @param  Collection<int, string>  $paths
     * @param  Collection<int, string>  $deletedPaths
     * @param  Collection<int, RenamedMediaFile>  $renamedFiles
     */
    public function __construct(
        public string $type,
        public ?int $entityId,
        public bool $isUpgrade,
        public Collection $paths,
        public Collection $deletedPaths,
        public Collection $renamedFiles,
    ) {}
}
