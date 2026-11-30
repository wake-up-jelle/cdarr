<?php

namespace App\Data;

use Illuminate\Support\Str;

final readonly class AudioStream
{
    private const string SECONDARY_TITLE_PATTERN = '/comment|director|description|descriptive/i';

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

    public function isAacStereo(): bool
    {
        return $this->codec === 'aac'
            && $this->channels <= 2
            && in_array($this->profile, [null, 'LC'], true)
            && in_array($this->sampleRate, [null, 44100, 48000], true);
    }

    public function isSecondary(): bool
    {
        return $this->disposition->comment
            || $this->disposition->visualImpaired
            || $this->disposition->hearingImpaired
            || Str::isMatch(self::SECONDARY_TITLE_PATTERN, (string) $this->title);
    }

    public function describe(): string
    {
        return "#{$this->index} ({$this->codec} {$this->channels} ch)";
    }
}
