<?php

namespace App\Data;

use App\Enums\ProblemArea;

final readonly class CompatibilityCheck
{
    public function __construct(
        public ProblemArea $area,
        public string $label,
        public bool $passed,
        public string $detail,
    ) {}

    /**
     * @return array{area: string, label: string, passed: bool, detail: string}
     */
    public function toArray(): array
    {
        return [
            'area' => $this->area->value,
            'label' => $this->label,
            'passed' => $this->passed,
            'detail' => $this->detail,
        ];
    }
}
