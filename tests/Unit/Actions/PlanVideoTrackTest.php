<?php

use App\Actions\ParseFfprobeOutput;
use App\Actions\PlanVideoTrack;
use App\Data\MediaInfo;
use App\Data\PlannedTrack;
use App\Data\PlaybackProfile;

function planVideo(MediaInfo $info, bool $needsEncode = true): PlannedTrack
{
    $video = $info->primaryVideo() ?? throw new RuntimeException('The test file has no video.');

    return new PlanVideoTrack()->handle($video, PlaybackProfile::universal(), $needsEncode);
}

test('copies the video when it does not need an encode', function () {
    $track = planVideo(mediaInfoFixture('library/h264-dts'), needsEncode: false);

    expect($track->options)->toBe(['-c:{track}', 'copy'])
        ->and($track->step)->toBe('Copy video #0 (h264 1920×1080) as it is.');
});

test('encodes at constant quality with peaks capped for the output size', function () {
    $track = planVideo(mediaInfoFixture('synthetic/dolby-vision-8'));

    expect(plannedOption($track, '-c'))->toBe('libx264')
        ->and(plannedOption($track, '-preset'))->toBe('medium')
        ->and(plannedOption($track, '-crf'))->toBe('22')
        ->and(plannedOption($track, '-maxrate'))->toBe('6000k')
        ->and(plannedOption($track, '-bufsize'))->toBe('12000k')
        ->and(plannedOption($track, '-level'))->toBe('4')
        ->and($track->step)->toStartWith('Encode video #0 to H.264 1920×1080 at CRF 22, peaks at most 6,000 kb/s');
});

test('caps peaks by the output size, whatever the source bitrate', function (array $video, string $maxrate, string $level) {
    $track = planVideo(mediaInfoWithStreams([compliantVideo(['codec_name' => 'hevc', ...$video])]));

    expect(plannedOption($track, '-maxrate'))->toBe($maxrate)
        ->and(plannedOption($track, '-level'))->toBe($level);
})->with([
    'lean 1080p source' => [['bit_rate' => '800000'], '6000k', '4'],
    'high-bitrate 4K scaled to 1080p' => [['width' => 3840, 'height' => 2160, 'bit_rate' => '40000000'], '6000k', '4'],
    '720p' => [['width' => 1280, 'height' => 720], '3000k', '3.1'],
    'DVD' => [['width' => 720, 'height' => 576], '1500k', '3'],
]);

test('resizes to fit 1920×1080 in either orientation, keeping even sizes', function (array $video, string $filter) {
    $track = planVideo(mediaInfoWithStreams([compliantVideo(['codec_name' => 'hevc', ...$video])]));

    expect(plannedOption($track, '-filter'))->toBe($filter);
})->with([
    '4K landscape' => [['width' => 3840, 'height' => 2160], 'scale=1920:1080,format=yuv420p'],
    '4K scope' => [['width' => 3840, 'height' => 1606], 'scale=1920:804,format=yuv420p'],
    '4K portrait' => [['width' => 2160, 'height' => 3840], 'scale=1080:1920,format=yuv420p'],
    'anamorphic DVD' => [['width' => 720, 'height' => 576, 'sample_aspect_ratio' => '64:45'], 'scale=1024:576,setsar=1,format=yuv420p'],
    'already fits' => [['width' => 1280, 'height' => 720], 'format=yuv420p'],
]);

test('sizes rotated phone video by how it is shown, not how it is stored', function (int $rotation, string $filter) {
    $info = new ParseFfprobeOutput()->handle([
        'format' => ['filename' => 'phone.mov', 'format_name' => 'mov,mp4,m4a,3gp,3g2,mj2'],
        'streams' => [['index' => 0, ...compliantVideo([
            'codec_name' => 'hevc', 'width' => 3840, 'height' => 2160,
            'side_data_list' => [['side_data_type' => 'Display Matrix', 'rotation' => $rotation]],
        ])]],
    ]);

    $track = planVideo($info);

    expect(plannedOption($track, '-filter'))->toBe($filter);
})->with([
    'held upright' => [-90, 'scale=1080:1920,format=yuv420p'],
    'held sideways' => [0, 'scale=1920:1080,format=yuv420p'],
]);

test('halves frame rates above 30 fps', function (string $frameRate, string $filter) {
    $track = planVideo(mediaInfoWithStreams([compliantVideo(['avg_frame_rate' => $frameRate])]));

    expect(plannedOption($track, '-filter'))->toBe($filter);
})->with([
    '60 fps' => ['60/1', 'fps=30/1,format=yuv420p'],
    '59.94 fps' => ['60000/1001', 'fps=30000/1001,format=yuv420p'],
    '50 fps' => ['50/1', 'fps=25/1,format=yuv420p'],
    '120 fps' => ['120/1', 'fps=30/1,format=yuv420p'],
]);

test('deinterlaces and tonemaps only when needed', function (array $video, string $filter) {
    $track = planVideo(mediaInfoWithStreams([compliantVideo($video)]));

    expect(plannedOption($track, '-filter'))->toBe($filter);
})->with([
    'interlaced' => [['field_order' => 'tt'], 'bwdif=mode=send_frame,format=yuv420p'],
    'HDR10' => [['codec_name' => 'hevc', 'color_transfer' => 'smpte2084', 'pix_fmt' => 'yuv420p10le'], 'tonemapx=tonemap=bt2390:t=bt709:m=bt709:p=bt709:format=yuv420p'],
]);
