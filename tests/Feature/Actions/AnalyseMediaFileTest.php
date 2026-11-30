<?php

use App\Actions\AnalyseMediaFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();

    if (! is_executable(config()->string('cdarr.ffmpeg')) || ! is_executable(config()->string('cdarr.ffprobe'))) {
        $this->markTestSkipped('ffmpeg is not installed');
    }
});

function generateClip(string $name, string ...$options): string
{
    $path = Storage::path($name);

    Process::run([
        config()->string('cdarr.ffmpeg'), '-hide_banner', '-loglevel', 'error', '-y',
        '-f', 'lavfi', '-i', 'testsrc2=size=320x240:rate=25',
        '-f', 'lavfi', '-i', 'sine=frequency=440:sample_rate=48000',
        '-t', '1', '-c:v', 'libx264', '-preset', 'ultrafast', '-pix_fmt', 'yuv420p', '-c:a', 'aac',
        ...$options,
        $path,
    ])->throw();

    return $path;
}

test('analyses a real file with ffprobe', function () {
    $path = generateClip('real.mkv');

    $info = app(AnalyseMediaFile::class)->handle($path);

    expect($info->fileName)->toBe('real.mkv')
        ->and($info->primaryVideo()?->codec)->toBe('h264')
        ->and($info->primaryVideo()?->width)->toBe(320)
        ->and($info->audioStreams[0]->codec)->toBe('aac');
});

test('detects whether an mp4 starts with its movie header', function (string $name, array $options, ?bool $faststart) {
    $path = generateClip($name, ...$options);

    $info = app(AnalyseMediaFile::class)->handle($path);

    expect($info->faststart)->toBe($faststart);
})->with([
    'mp4 with faststart' => ['faststart.mp4', ['-movflags', '+faststart'], true],
    'mp4 without faststart' => ['plain.mp4', [], false],
    'matroska' => ['plain.mkv', [], null],
]);
