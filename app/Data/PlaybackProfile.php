<?php

namespace App\Data;

final readonly class PlaybackProfile
{
    /**
     * @param  array<int, string>  $videoProfiles
     * @param  array<int, string>  $keptAudioCodecs
     */
    public function __construct(
        public string $name,
        public int $maxLongSide,
        public int $maxShortSide,
        public float $maxFrameRate,
        public int $maxLevel,
        public array $videoProfiles,
        public array $keptAudioCodecs,
    ) {}

    public static function universal(): self
    {
        return new self(
            name: 'Universal',
            maxLongSide: 1920,
            maxShortSide: 1080,
            maxFrameRate: 30.0,
            maxLevel: 41,
            videoProfiles: ['High', 'Main', 'Baseline', 'Constrained Baseline'],
            keptAudioCodecs: ['aac', 'ac3', 'eac3'],
        );
    }
}
