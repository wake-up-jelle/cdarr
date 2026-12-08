<?php

namespace App\Data;

use App\Enums\BackupType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Number;

final readonly class BackupFile
{
    public function __construct(
        public BackupType $type,
        public string $filename,
        public int $size,
        public CarbonImmutable $createdAt,
    ) {}

    /**
     * @return array{type: string, typeLabel: string, filename: string, size: int, sizeFormatted: string, createdAt: string}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'typeLabel' => $this->type->label(),
            'filename' => $this->filename,
            'size' => $this->size,
            'sizeFormatted' => Number::fileSize($this->size, maxPrecision: 1),
            'createdAt' => $this->createdAt->toIso8601String(),
        ];
    }
}
