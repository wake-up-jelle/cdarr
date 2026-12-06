<?php

namespace App\Data;

final readonly class RenamedMediaFile
{
    public function __construct(
        public string $previousPath,
        public string $path,
    ) {}
}
