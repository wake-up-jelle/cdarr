<?php

namespace App\Data;

final readonly class AudioStream
{
    public function __construct(
        public int $index,
        public string $codec,
        public ?string $codecTag,
        public ?string $profile,
        public int $channels,
        public ?string $channelLayout,
        public ?int $sampleRate,
        public ?int $bitRate,
        public ?string $language,
        public ?string $title,
        public Disposition $disposition,
    ) {}
}
