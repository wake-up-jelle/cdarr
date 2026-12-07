<?php

namespace App\Data;

use Illuminate\Support\Collection;

final readonly class ReleaseFeed
{
    /**
     * @param  Collection<int, Release>  $releases
     */
    public function __construct(
        public bool $notModified,
        public Collection $releases,
        public ?string $etag,
    ) {}
}
