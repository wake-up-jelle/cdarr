<?php

use App\Actions\PickMainAudioTracks;
use App\Data\AudioStream;

test('skips a commentary track recognised by its title', function () {
    $main = new PickMainAudioTracks()->handle(mediaInfoFixture('generated/commentary'));

    expect($main->map(fn (AudioStream $track): int => $track->index)->all())->toBe(['eng' => 1]);
});

test('skips a commentary track flagged in its disposition', function () {
    $main = new PickMainAudioTracks()->handle(mediaInfoFixture('synthetic/dolby-vision-8'));

    expect($main->map(fn (AudioStream $track): int => $track->index)->all())->toBe(['eng' => 1]);
});

test('picks one main track per language', function () {
    $main = new PickMainAudioTracks()->handle(mediaInfoFixture('library/h264-near-square-sar-ac3-stereo'));

    expect($main->map(fn (AudioStream $track): int => $track->index)->all())->toBe(['fre' => 1, 'eng' => 2]);
});

test('prefers the default track over a track with more channels', function () {
    $info = mediaInfoWithStreams([
        compliantVideo(),
        audioTrack('aac', 2, disposition: ['default' => 1]),
        audioTrack('eac3', 6),
    ]);

    $main = new PickMainAudioTracks()->handle($info);

    expect($main->get('eng')?->index)->toBe(1);
});

test('prefers the track with the most channels when none is the default', function () {
    $info = mediaInfoWithStreams([
        compliantVideo(),
        audioTrack('aac', 2),
        audioTrack('eac3', 6),
    ]);

    $main = new PickMainAudioTracks()->handle($info);

    expect($main->get('eng')?->index)->toBe(2);
});

test('groups tracks without a language together', function () {
    $info = mediaInfoWithStreams([
        compliantVideo(),
        audioTrack('aac', 2, ['language' => 'und']),
    ]);

    $main = new PickMainAudioTracks()->handle($info);

    expect($main->keys()->all())->toBe([PickMainAudioTracks::UNKNOWN_LANGUAGE]);
});

test('falls back to the best track when every track looks like a commentary', function () {
    $info = mediaInfoWithStreams([
        compliantVideo(),
        audioTrack('aac', 2, ['title' => 'Commentary'], ['comment' => 1]),
        audioTrack('ac3', 6, ['title' => 'Director commentary']),
    ]);

    $main = new PickMainAudioTracks()->handle($info);

    expect($main->get('eng')?->index)->toBe(2);
});

test('returns nothing for a file without audio', function () {
    $main = new PickMainAudioTracks()->handle(mediaInfoWithStreams([compliantVideo()]));

    expect($main)->toBeEmpty();
});

test('names languages in English', function (string $code, string $name) {
    expect(PickMainAudioTracks::languageName($code))->toBe($name);
})->with([
    'ISO 639-2' => ['eng', 'English'],
    'bibliographic code' => ['dut', 'Dutch'],
    'no language' => [PickMainAudioTracks::UNKNOWN_LANGUAGE, 'No language'],
]);
