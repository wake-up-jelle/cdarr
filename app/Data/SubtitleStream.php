<?php

namespace App\Data;

final readonly class SubtitleStream
{
    private const array TEXT_CODECS = ['subrip', 'ass', 'ssa', 'webvtt', 'mov_text', 'text'];

    public function __construct(
        public int $index,
        public string $codec,
        public ?string $language,
        public ?string $title,
        public Disposition $disposition,
    ) {}

    public function isText(): bool
    {
        return in_array($this->codec, self::TEXT_CODECS, true);
    }
}
