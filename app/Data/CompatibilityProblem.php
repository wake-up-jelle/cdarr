<?php

namespace App\Data;

use App\Enums\ProblemArea;

final readonly class CompatibilityProblem
{
    public function __construct(
        public ProblemArea $area,
        public string $reason,
    ) {}
}
