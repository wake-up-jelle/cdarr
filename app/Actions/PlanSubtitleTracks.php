<?php

namespace App\Actions;

use App\Data\PlannedTrack;
use App\Data\SubtitleStream;
use Illuminate\Support\Collection;

final class PlanSubtitleTracks
{
    /**
     * @param  Collection<int, SubtitleStream>  $streams
     * @return Collection<int, PlannedTrack>
     */
    public function handle(Collection $streams): Collection
    {
        return $streams
            ->map(fn (SubtitleStream $stream): PlannedTrack => $stream->isText()
                ? new PlannedTrack(
                    type: 's',
                    source: $stream->index,
                    options: ['-c:{track}', 'mov_text', ...PlannedTrack::titleOptions($stream->title), '-disposition:{track}', $stream->disposition->forSubtitles()],
                    step: "Keep subtitle #{$stream->index} ({$stream->codec}) as MP4 text".(in_array($stream->codec, ['ass', 'ssa'], true) ? ', without its styling' : '').'.',
                )
                : PlannedTrack::drop('s', $stream->index, "Drop subtitle #{$stream->index} ({$stream->codec}): MP4 can't hold image subtitles."))
            ->values();
    }
}
