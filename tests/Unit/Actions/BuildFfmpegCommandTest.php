<?php

use App\Actions\BuildFfmpegCommand;
use App\Actions\CheckPlaybackCompatibility;
use App\Actions\PickMainAudioTracks;
use App\Actions\PlanAudioTracks;
use App\Actions\PlanSubtitleTracks;
use App\Actions\PlanVideoTrack;
use App\Data\FfmpegCommand;
use App\Data\MediaInfo;
use App\Data\PlaybackProfile;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

function buildCommand(MediaInfo $info): FfmpegCommand
{
    return new BuildFfmpegCommand(new CheckPlaybackCompatibility(new PickMainAudioTracks), new PlanVideoTrack, new PlanAudioTracks, new PlanSubtitleTracks)
        ->handle($info, PlaybackProfile::universal(), 'in.mkv', 'out.mp4');
}

function option(FfmpegCommand $command, string $name): ?string
{
    $position = $command->arguments->search($name);

    return $position === false ? null : $command->arguments->get($position + 1);
}

test('matches the recorded command for every fixture', function (string $fixture) {
    $golden = dirname(__DIR__, 2)."/Fixtures/commands/{$fixture}.txt";
    $files = new Filesystem;

    $command = buildCommand(mediaInfoFixture($fixture));

    $actual = $command->steps->map(fn (string $step): string => "# {$step}")->concat($command->arguments)->join("\n")."\n";

    if (! $files->exists($golden)) {
        $files->ensureDirectoryExists(dirname($golden));
        $files->put($golden, $actual);
        $this->markTestIncomplete("Recorded a new golden file for {$fixture}; review it and run the test again.");
    }

    expect($actual)->toBe($files->get($golden));
})->with(fn (): array => collect(new Filesystem()->glob(dirname(__DIR__, 2).'/Fixtures/probes/*/*.json'))
    ->map(fn (string $path): string => Str::of($path)->beforeLast('.json')->explode('/')->take(-2)->implode('/'))
    ->reject(fn (string $fixture): bool => mediaInfoFixture($fixture)->primaryVideo() === null)
    ->values()
    ->all());

test('copies the video only when the check finds nothing wrong with it', function (string $fixture, string $codec) {
    $command = buildCommand(mediaInfoFixture($fixture));

    expect(option($command, '-c:v:0'))->toBe($codec);
})->with([
    'H.264 with DTS audio' => ['library/h264-dts', 'copy'],
    'HEVC' => ['library/hevc-8bit-pgs', 'libx264'],
]);

test('numbers every track option by its output position, after dropped tracks are skipped', function () {
    $command = buildCommand(mediaInfoWithStreams([
        compliantVideo(),
        audioTrack('eac3', 6, disposition: ['default' => 1]),
        ['codec_type' => 'subtitle', 'codec_name' => 'hdmv_pgs_subtitle'],
        ['codec_type' => 'subtitle', 'codec_name' => 'subrip', 'disposition' => ['forced' => 1]],
    ]));

    expect($command->arguments->filter(fn (string $argument): bool => Str::startsWith($argument, '0:'))->values()->all())->toBe(['0:0', '0:1', '0:1', '0:3'])
        ->and(option($command, '-c:a:0'))->toBe('aac')
        ->and(option($command, '-c:a:1'))->toBe('copy')
        ->and(option($command, '-c:s:0'))->toBe('mov_text')
        ->and(option($command, '-disposition:s:0'))->toBe('forced')
        ->and($command->arguments->contains('-c:s:1'))->toBeFalse()
        ->and($command->steps->all())->toContain("Drop subtitle #2 (hdmv_pgs_subtitle): MP4 can't hold image subtitles.");
});

test('writes an MP4 with faststart, chapters and metadata', function () {
    $command = buildCommand(mediaInfoFixture('library/h264-dts'));

    expect($command->arguments->take(4)->all())->toBe(['-hide_banner', '-nostdin', '-i', 'in.mkv'])
        ->and($command->arguments->take(-9)->values()->all())->toBe(['-map_metadata', '0', '-map_chapters', '0', '-movflags', '+faststart', '-f', 'mp4', 'out.mp4']);
});

test('refuses a file without video', function () {
    buildCommand(mediaInfoWithStreams([audioTrack('aac', 2)]));
})->throws(InvalidArgumentException::class);
