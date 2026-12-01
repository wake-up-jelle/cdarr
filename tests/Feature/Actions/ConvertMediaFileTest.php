<?php

use App\Actions\AnalyseMediaFile;
use App\Actions\CheckPlaybackCompatibility;
use App\Actions\ConvertMediaFile;
use App\Data\ConversionProgress;
use App\Data\PlaybackProfile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();

    if (! is_executable(config()->string('cdarr.ffmpeg')) || ! is_executable(config()->string('cdarr.ffprobe'))) {
        $this->markTestSkipped('ffmpeg is not installed');
    }
});

test('converts a real clip into a verified MP4 that plays everywhere', function () {
    $input = generateClip('real.mkv', '-r', '60');
    $output = Storage::path('real.mp4');
    $profile = PlaybackProfile::universal();
    $source = app(AnalyseMediaFile::class)->handle($input);
    $convertMediaFile = app(ConvertMediaFile::class);
    $updates = collect();

    $convertMediaFile->handle($source, $profile, $convertMediaFile->plan($source, $profile, $input, $output), $output, function (ConversionProgress $progress) use ($updates): void {
        $updates->push($progress);
    });

    expect(app(CheckPlaybackCompatibility::class)->handle(app(AnalyseMediaFile::class)->handle($output), $profile)->playsEverywhere())->toBeTrue()
        ->and($updates)->not->toBeEmpty();
    Storage::assertMissing('.real.mp4.partial');
    Storage::assertExists('real.mkv');
});
