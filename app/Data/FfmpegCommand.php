<?php

namespace App\Data;

use Illuminate\Support\Collection;

final readonly class FfmpegCommand
{
    /**
     * @param  Collection<int, string>  $arguments
     * @param  Collection<int, string>  $steps
     */
    public function __construct(
        public Collection $arguments,
        public Collection $steps,
    ) {}
}
