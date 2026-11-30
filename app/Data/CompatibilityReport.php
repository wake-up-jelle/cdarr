<?php

namespace App\Data;

use App\Enums\ProblemArea;
use Illuminate\Support\Collection;

final readonly class CompatibilityReport
{
    /**
     * @param  Collection<int, CompatibilityProblem>  $problems
     * @param  Collection<string, AudioStream>  $mainAudioTracks
     * @param  Collection<int, non-falsy-string>  $notes
     */
    public function __construct(
        public PlaybackProfile $profile,
        public Collection $problems,
        public Collection $mainAudioTracks,
        public Collection $notes,
    ) {}

    public function playsEverywhere(): bool
    {
        return $this->problems->isEmpty();
    }

    /**
     * @return Collection<int, string>
     */
    public function reasonsFor(ProblemArea $area): Collection
    {
        return $this->problems
            ->filter(fn (CompatibilityProblem $problem): bool => $problem->area === $area)
            ->pluck('reason')
            ->values();
    }
}
