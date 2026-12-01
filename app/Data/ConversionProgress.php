<?php

namespace App\Data;

final readonly class ConversionProgress
{
    public function __construct(
        public float $seconds,
        public ?float $speed,
    ) {}

    public function secondsLeft(?float $duration): ?float
    {
        if ($duration === null || ! $this->speed) {
            return null;
        }

        return max(0.0, $duration - $this->seconds) / $this->speed;
    }
}
