<?php

namespace App\Actions;

use App\Data\AudioStream;
use App\Data\MediaInfo;
use Illuminate\Support\Collection;
use Locale;

final class PickMainAudioTracks
{
    public const string UNKNOWN_LANGUAGE = 'und';

    /**
     * @return Collection<string, AudioStream>
     */
    public function handle(MediaInfo $info): Collection
    {
        $mainTracks = $info->audioStreams
            ->reject(fn (AudioStream $stream): bool => $stream->isSecondary())
            ->groupBy(fn (AudioStream $stream): string => $stream->language ?? self::UNKNOWN_LANGUAGE)
            ->map(fn (Collection $streams): AudioStream => $this->best($streams));

        if ($mainTracks->isEmpty() && $info->audioStreams->isNotEmpty()) {
            $best = $this->best($info->audioStreams);

            return collect([$best->language ?? self::UNKNOWN_LANGUAGE => $best]);
        }

        return $mainTracks;
    }

    public static function languageName(string $language): string
    {
        return $language === self::UNKNOWN_LANGUAGE ? 'No language' : (Locale::getDisplayLanguage($language, 'en') ?: $language);
    }

    /**
     * @param  Collection<int, AudioStream>  $streams
     */
    private function best(Collection $streams): AudioStream
    {
        return $streams
            ->sortBy([
                fn (AudioStream $a, AudioStream $b): int => $b->disposition->default <=> $a->disposition->default,
                fn (AudioStream $a, AudioStream $b): int => $b->channels <=> $a->channels,
                fn (AudioStream $a, AudioStream $b): int => $a->index <=> $b->index,
            ])
            ->firstOrFail();
    }
}
