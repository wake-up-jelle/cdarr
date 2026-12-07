<?php

namespace App\Data;

use Illuminate\Support\Number;

final readonly class LogFileTail
{
    public function __construct(
        public string $filename,
        public string $content,
        public int $size,
        public bool $truncated,
        public int $shownBytes,
    ) {}

    /**
     * @return array{filename: string, content: string, size: int, sizeFormatted: string, truncated: bool, shownBytesFormatted: string}
     */
    public function toArray(): array
    {
        return [
            'filename' => $this->filename,
            'content' => $this->content,
            'size' => $this->size,
            'sizeFormatted' => Number::fileSize($this->size, maxPrecision: 1),
            'truncated' => $this->truncated,
            'shownBytesFormatted' => Number::fileSize($this->shownBytes, maxPrecision: 1),
        ];
    }
}
