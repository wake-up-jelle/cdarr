<?php

namespace App\Data;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class PlannedTrack
{
    public const string SPECIFIER = '{track}';

    /**
     * @param  'v'|'a'|'s'  $type
     * @param  array<int, string>  $options
     */
    public function __construct(
        public string $type,
        public int $source,
        public array $options,
        public string $step,
        public bool $replacesSource = false,
        public bool $dropped = false,
    ) {}

    /**
     * @param  'v'|'a'|'s'  $type
     */
    public static function drop(string $type, int $source, string $step): self
    {
        return new self(type: $type, source: $source, options: [], step: $step, dropped: true);
    }

    /**
     * @return array<int, string>
     */
    public static function titleOptions(?string $title): array
    {
        return $title === null ? [] : ['-metadata:s:'.self::SPECIFIER, "handler_name={$title}"]; // MP4 has no per-track title tag; ffmpeg writes handler_name as the track name, which Jellyfin reads as the title
    }

    /**
     * @return Collection<int, string>
     */
    public function optionsAt(int $position): Collection
    {
        return collect($this->options)->map(fn (string $option): string => Str::replace(self::SPECIFIER, "{$this->type}:{$position}", $option));
    }
}
