<?php

namespace App\Data;

use Carbon\CarbonImmutable;
use Illuminate\Support\Number;

final readonly class LogFile
{
    public function __construct(
        public string $filename,
        public int $size,
        public CarbonImmutable $lastModified,
    ) {}

    /**
     * @return array{filename: string, size: int, sizeFormatted: string, lastModified: string, lastModifiedHuman: string}
     */
    public function toArray(): array
    {
        return [
            'filename' => $this->filename,
            'size' => $this->size,
            'sizeFormatted' => Number::fileSize($this->size, maxPrecision: 1),
            'lastModified' => $this->lastModified->toIso8601String(),
            'lastModifiedHuman' => $this->lastModified->diffForHumans(),
        ];
    }
}
