<?php

use App\Actions\PlanSubtitleTracks;

test('keeps text subtitles as MP4 text with their flags and drops image subtitles', function () {
    $tracks = new PlanSubtitleTracks()->handle(mediaInfoWithStreams([
        compliantVideo(),
        ['codec_type' => 'subtitle', 'codec_name' => 'hdmv_pgs_subtitle'],
        ['codec_type' => 'subtitle', 'codec_name' => 'subrip', 'disposition' => ['default' => 1, 'forced' => 1]],
        ['codec_type' => 'subtitle', 'codec_name' => 'ass', 'disposition' => ['hearing_impaired' => 1]],
    ])->subtitleStreams);

    expect($tracks->pluck('dropped')->all())->toBe([true, false, false])
        ->and($tracks[1]->options)->toBe(['-c:{track}', 'mov_text', '-disposition:{track}', 'default+forced'])
        ->and($tracks[2]->options)->toBe(['-c:{track}', 'mov_text', '-disposition:{track}', 'hearing_impaired'])
        ->and($tracks->pluck('step')->all())->toBe([
            "Drop subtitle #1 (hdmv_pgs_subtitle): MP4 can't hold image subtitles.",
            'Keep subtitle #2 (subrip) as MP4 text.',
            'Keep subtitle #3 (ass) as MP4 text, without its styling.',
        ]);
});
