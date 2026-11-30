<?php

use App\Actions\ParseFfprobeOutput;
use App\Enums\ChromaSubsampling;
use App\Enums\DynamicRange;
use App\Enums\FieldOrder;
use App\Exceptions\InvalidFfprobeOutput;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

test('reads the file name, container, duration, size and bit rate', function () {
    $info = new ParseFfprobeOutput()->handle(probeFixture('synthetic/blu-ray-1080p'));

    expect($info->fileName)->toBe('blu-ray-1080p.mkv')
        ->and($info->formats->all())->toBe(['matroska', 'webm'])
        ->and($info->isMp4())->toBeFalse()
        ->and($info->duration)->toBe(6600.0)
        ->and($info->size)->toBe(23925000000)
        ->and($info->bitRate)->toBe(29000000);
});

test('recognises the mp4 family of containers', function () {
    $info = new ParseFfprobeOutput()->handle(probeFixture('generated/compliant'));

    expect($info->isMp4())->toBeTrue();
});

test('leaves faststart unknown because ffprobe does not report it', function () {
    $info = new ParseFfprobeOutput()->handle(probeFixture('generated/compliant'));

    expect($info->faststart)->toBeNull();
});

test('picks the first stream that is not cover art as the primary video', function () {
    $info = new ParseFfprobeOutput()->handle(probeFixture('generated/cover-art'));

    expect($info->primaryVideo()?->index)->toBe(0)
        ->and($info->primaryVideo()?->codec)->toBe('h264')
        ->and($info->coverArt()->pluck('index')->all())->toBe([2]);
});

test('reads the colour tags of the video', function () {
    $video = new ParseFfprobeOutput()->handle(probeFixture('generated/compliant'))->primaryVideo();

    expect($video?->colorPrimaries)->toBe('bt709')
        ->and($video?->colorTransfer)->toBe('bt709')
        ->and($video?->colorSpace)->toBe('bt709')
        ->and($video?->colorRange)->toBe('tv')
        ->and($video?->chromaLocation)->toBe('left');
});

test('reads the codec, profile and level of the video', function (string $fixture, string $codec, ?string $profile, ?float $level) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->codec)->toBe($codec)
        ->and($video?->profile)->toBe($profile)
        ->and($video?->levelNumber())->toBe($level);
})->with([
    'H.264 High 4.1' => ['generated/compliant', 'h264', 'High', 4.1],
    'HEVC Main 10 level 5' => ['generated/hdr10', 'hevc', 'Main 10', 5.0],
    'MPEG-4 Part 2' => ['generated/mpeg4', 'mpeg4', 'Simple Profile', null],
]);

test('derives bit depth and chroma subsampling from the pixel format', function (string $fixture, int $bitDepth, ChromaSubsampling $chroma) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->bitDepth)->toBe($bitDepth)
        ->and($video?->chromaSubsampling)->toBe($chroma);
})->with([
    '8-bit' => ['generated/compliant', 8, ChromaSubsampling::Yuv420],
    '10-bit' => ['generated/hdr10', 10, ChromaSubsampling::Yuv420],
    '12-bit' => ['generated/hevc-12bit', 12, ChromaSubsampling::Yuv420],
]);

test('detects the dynamic range of the video', function (string $fixture, DynamicRange $range, ?int $dolbyVisionProfile) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->dynamicRange)->toBe($range)
        ->and($video?->dolbyVisionProfile)->toBe($dolbyVisionProfile);
})->with([
    'SDR' => ['generated/compliant', DynamicRange::Sdr, null],
    'HDR10' => ['generated/hdr10', DynamicRange::Hdr10, null],
    'HLG' => ['generated/hlg', DynamicRange::Hlg, null],
    'Dolby Vision profile 5' => ['synthetic/dolby-vision-5', DynamicRange::DolbyVision, 5],
    'Dolby Vision profile 8' => ['synthetic/dolby-vision-8', DynamicRange::DolbyVision, 8],
    'HDR10+ from the first frame' => ['synthetic/hdr10-plus', DynamicRange::Hdr10Plus, null],
]);

test('reads the field order of the video', function (string $fixture, FieldOrder $fieldOrder, bool $interlaced) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->fieldOrder)->toBe($fieldOrder)
        ->and($video?->fieldOrder->isInterlaced())->toBe($interlaced);
})->with([
    'progressive' => ['generated/compliant', FieldOrder::Progressive, false],
    'interlaced, coded top first' => ['generated/interlaced', FieldOrder::TopCodedBottomFirst, true],
    'interlaced DVD' => ['synthetic/dvd', FieldOrder::TopFieldFirst, true],
    'not reported' => ['generated/mpeg4', FieldOrder::Unknown, false],
]);

test('reads the sample aspect ratio of the video', function (string $fixture, string $ratio, bool $anamorphic) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->sampleAspectRatio?->toString())->toBe($ratio)
        ->and($video?->isAnamorphic())->toBe($anamorphic);
})->with([
    'square pixels' => ['generated/compliant', '1:1', false],
    'PAL anamorphic' => ['generated/anamorphic', '16:11', true],
    'DVD widescreen' => ['synthetic/dvd', '64:45', true],
    'within 1% of square' => ['library/h264-near-square-sar-ac3-stereo', '799:800', false],
    'cropped by frame cropping metadata' => ['synthetic/frame-cropping', '4:3', false],
]);

test('reads the frame rate of the video', function (string $fixture, float $frameRate) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->frameRate?->value())->toEqualWithDelta($frameRate, 0.001);
})->with([
    '25 fps' => ['generated/compliant', 25.0],
    '60 fps' => ['generated/60fps', 60.0],
    '23.976 fps' => ['synthetic/blu-ray-1080p', 23.976],
]);

test('flags a frame rate that may vary when the average differs from the base rate', function (string $fixture, bool $variable) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->mayHaveVariableFrameRate())->toBe($variable);
})->with([
    'constant 25 fps' => ['generated/compliant', false],
    'constant 23.976 fps' => ['synthetic/blu-ray-1080p', false],
    'phone averaging 29.95 of 30 fps' => ['synthetic/phone-portrait', true],
]);

test('reads whether the first decoded frame is interlaced', function (string $fixture, ?bool $interlaced) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->firstFrameInterlaced)->toBe($interlaced);
})->with([
    'interlaced' => ['generated/interlaced', true],
    'progressive' => ['generated/compliant', false],
    'progressive without a field order' => ['generated/mpeg4', false],
    'no frame in the probe' => ['synthetic/dvd', null],
]);

test('reads the rotation of the video', function (string $fixture, int $rotation) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->rotation)->toBe($rotation);
})->with([
    'not rotated' => ['generated/compliant', 0],
    'phone held upright' => ['synthetic/phone-portrait', 270],
]);

test('reads the reference frame count that ffprobe only knows after decoding a frame', function () {
    $video = new ParseFfprobeOutput()->handle(probeFixture('generated/compliant'))->primaryVideo();

    expect($video?->referenceFrames)->toBe(4);
});

test('detects closed captions embedded in the video', function () {
    $video = new ParseFfprobeOutput()->handle(probeFixture('synthetic/blu-ray-1080p'))->primaryVideo();

    expect($video?->hasClosedCaptions)->toBeTrue();
});

test('treats image codecs as cover art even without the cover art flag', function () {
    $info = new ParseFfprobeOutput()->handle(probeFixture('synthetic/frame-cropping'));

    expect($info->primaryVideo()?->index)->toBe(0)
        ->and($info->coverArt()->pluck('codec')->all())->toBe(['png']);
});

test('reads mp4 track names from the name and handler tags', function () {
    $info = new ParseFfprobeOutput()->handle(probeFixture('synthetic/phone-portrait'));

    expect($info->primaryVideo()?->title)->toBeNull()
        ->and($info->audioStreams[0]->title)->toBeNull()
        ->and($info->audioStreams[1]->title)->toBe('Director commentary')
        ->and($info->subtitleStreams[0]->title)->toBe('English subtitles');
});

test('reads every audio track with its language, title and flags', function () {
    $audio = new ParseFfprobeOutput()->handle(probeFixture('generated/commentary'))->audioStreams;

    expect($audio)->toHaveCount(2)
        ->and($audio[0]->index)->toBe(1)
        ->and($audio[0]->codec)->toBe('ac3')
        ->and($audio[0]->channels)->toBe(6)
        ->and($audio[0]->channelLayout)->toBe('5.1(side)')
        ->and($audio[0]->sampleRate)->toBe(48000)
        ->and($audio[0]->language)->toBe('eng')
        ->and($audio[0]->title)->toBe('Main 5.1')
        ->and($audio[0]->disposition->default)->toBeTrue()
        ->and($audio[1]->title)->toBe('Director commentary')
        ->and($audio[1]->disposition->default)->toBeFalse();
});

test('reads the commentary flag of an audio track', function () {
    $audio = new ParseFfprobeOutput()->handle(probeFixture('synthetic/dolby-vision-8'))->audioStreams;

    expect($audio[0]->disposition->comment)->toBeFalse()
        ->and($audio[1]->disposition->comment)->toBeTrue()
        ->and($audio[0]->profile)->toBe('Dolby TrueHD + Dolby Atmos');
});

test('reads text subtitles with their language, title and forced flag', function () {
    $subtitles = new ParseFfprobeOutput()->handle(probeFixture('generated/subtitles'))->subtitleStreams;

    expect($subtitles)->toHaveCount(2)
        ->and($subtitles[0]->isText())->toBeTrue()
        ->and($subtitles[0]->language)->toBe('eng')
        ->and($subtitles[0]->title)->toBe('English')
        ->and($subtitles[0]->disposition->forced)->toBeFalse()
        ->and($subtitles[1]->title)->toBe('Signs')
        ->and($subtitles[1]->disposition->forced)->toBeTrue();
});

test('recognises image subtitles and the hearing impaired flag', function () {
    $subtitles = new ParseFfprobeOutput()->handle(probeFixture('synthetic/dolby-vision-8'))->subtitleStreams;

    expect($subtitles[0]->isText())->toBeFalse()
        ->and($subtitles[0]->disposition->hearingImpaired)->toBeTrue()
        ->and($subtitles[1]->disposition->forced)->toBeTrue();
});

test('counts attachments as other streams', function () {
    $info = new ParseFfprobeOutput()->handle(probeFixture('synthetic/dolby-vision-8'));

    expect($info->otherStreamCount)->toBe(1);
});

test('treats an undetermined language as missing', function () {
    $video = new ParseFfprobeOutput()->handle(probeFixture('generated/compliant'))->primaryVideo();

    expect($video?->language)->toBeNull();
});

test('ignores the empty codec tag that matroska reports', function (string $fixture, ?string $codecTag) {
    $video = new ParseFfprobeOutput()->handle(probeFixture($fixture))->primaryVideo();

    expect($video?->codecTag)->toBe($codecTag);
})->with([
    'mp4' => ['generated/compliant', 'avc1'],
    'matroska' => ['generated/subtitles', null],
]);

test('finds the main video in every fixture', function (string $fixture) {
    $info = new ParseFfprobeOutput()->handle(probeFixture($fixture));

    expect($info->primaryVideo())->not->toBeNull()
        ->and($info->primaryVideo()?->width)->toBeGreaterThan(0);
})->with(fn (): array => collect(new Filesystem()->glob(dirname(__DIR__, 2).'/Fixtures/probes/*/*.json'))
    ->map(fn (string $path): string => Str::of($path)->beforeLast('.json')->explode('/')->take(-2)->implode('/'))
    ->all());

test('rejects output without a format or streams section', function () {
    new ParseFfprobeOutput()->handle(['streams' => []]);
})->throws(InvalidFfprobeOutput::class);
