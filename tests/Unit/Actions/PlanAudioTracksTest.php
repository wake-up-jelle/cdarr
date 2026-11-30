<?php

use App\Actions\PickMainAudioTracks;
use App\Actions\PlanAudioTracks;
use App\Data\MediaInfo;
use App\Data\PlannedTrack;
use App\Data\PlaybackProfile;
use Illuminate\Support\Collection;

/**
 * @return Collection<int, PlannedTrack>
 */
function planAudio(MediaInfo $info): Collection
{
    return new PlanAudioTracks()->handle($info->audioStreams, new PickMainAudioTracks()->handle($info), PlaybackProfile::universal());
}

test('copies an existing AAC stereo track as the default and keeps the surround track', function () {
    $tracks = planAudio(mediaInfoWithStreams([
        compliantVideo(),
        audioTrack('eac3', 6, disposition: ['default' => 1]),
        audioTrack('aac', 2),
    ]));

    expect($tracks->pluck('source')->all())->toBe([2, 1])
        ->and($tracks[0]->options)->toBe(['-c:{track}', 'copy', '-disposition:{track}', 'default'])
        ->and($tracks[1]->options)->toBe(['-c:{track}', 'copy', '-disposition:{track}', '0']);
});

test('makes an AAC stereo track next to a surround main track and converts what MP4 cannot keep', function () {
    $tracks = planAudio(mediaInfoWithStreams([
        compliantVideo(),
        [...audioTrack('truehd', 8), 'sample_rate' => '96000'],
        audioTrack('dts', 2, ['title' => 'Commentary'], ['comment' => 1]),
    ]));

    expect($tracks->pluck('source')->all())->toBe([1, 1, 2])
        ->and(plannedOption($tracks[0], '-c'))->toBe('aac')
        ->and(plannedOption($tracks[0], '-ac'))->toBe('2')
        ->and(plannedOption($tracks[0], '-ar'))->toBe('48000')
        ->and(plannedOption($tracks[0], '-metadata:s'))->toBe('handler_name=Stereo')
        ->and(plannedOption($tracks[0], '-disposition'))->toBe('default')
        ->and(plannedOption($tracks[1], '-c'))->toBe('ac3')
        ->and(plannedOption($tracks[1], '-ac'))->toBe('6')
        ->and(plannedOption($tracks[1], '-b'))->toBe('640k')
        ->and(plannedOption($tracks[2], '-c'))->toBe('aac')
        ->and(plannedOption($tracks[2], '-disposition'))->toBe('comment');
});

test('converts a stereo main track to AAC instead of keeping a duplicate next to it', function () {
    $tracks = planAudio(mediaInfoWithStreams([
        compliantVideo(),
        audioTrack('ac3', 2, ['language' => 'fre'], ['default' => 1]),
        audioTrack('ac3', 2),
    ]));

    expect($tracks->pluck('source')->all())->toBe([1, 2])
        ->and(plannedOption($tracks[0], '-c'))->toBe('aac')
        ->and(plannedOption($tracks[0], '-ac'))->toBeNull()
        ->and(plannedOption($tracks[0], '-disposition'))->toBe('default')
        ->and(plannedOption($tracks[1], '-c'))->toBe('aac')
        ->and(plannedOption($tracks[1], '-disposition'))->toBe('0')
        ->and($tracks->pluck('step')->all())->toBe([
            'Convert audio #1 (ac3 2 ch) to AAC as the stereo track in French, the default track.',
            'Convert audio #2 (ac3 2 ch) to AAC as the stereo track in English.',
        ]);
});

test('plans nothing for a file without audio', function () {
    expect(planAudio(mediaInfoWithStreams([compliantVideo()])))->toBeEmpty();
});
