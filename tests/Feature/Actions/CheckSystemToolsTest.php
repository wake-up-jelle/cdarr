<?php

use App\Actions\CheckSystemTools;
use App\Data\HealthCheck;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

beforeEach(function () {
    config(['cdarr.ffmpeg' => PHP_BINARY, 'cdarr.ffprobe' => PHP_BINARY, 'cdarr.ffmpeg_version' => '7.1']);
});

/**
 * @return array<int, string>
 */
function systemToolMessages(): array
{
    return app(CheckSystemTools::class)->handle()->map(fn (HealthCheck $check): string => $check->message)->all();
}

test('accepts any jellyfin-ffmpeg patch release of the required version', function (string $version) {
    Process::fake(systemToolFakes(version: $version));

    expect(systemToolMessages())->toBe([]);
})->with(['7.1.3-Jellyfin', '7.1.9-Jellyfin']);

test('reports a jellyfin-ffmpeg of another version for both ffmpeg and ffprobe', function (string $version) {
    Process::fake(systemToolFakes(version: $version));

    expect(systemToolMessages())->toBe([
        'Cdarr needs jellyfin-ffmpeg 7.1.x, but ffmpeg at '.PHP_BINARY." is version {$version}. The Cdarr Docker image includes the right version.",
        'Cdarr needs jellyfin-ffmpeg 7.1.x, but ffprobe at '.PHP_BINARY." is version {$version}. The Cdarr Docker image includes the right version.",
    ]);
})->with(['7.0.2-Jellyfin', '7.2.0-Jellyfin']);

test('reports an ffmpeg that is not the jellyfin build, even with the right version', function () {
    Process::fake(systemToolFakes(version: '7.1.3'));

    expect(systemToolMessages()[0])->toBe('ffmpeg at '.PHP_BINARY.' is not jellyfin-ffmpeg (version 7.1.3). Cdarr needs jellyfin-ffmpeg 7.1.x for HDR tonemapping and probing. The Cdarr Docker image includes it.');
});

test('reports each missing feature Cdarr relies on', function (array $fakeOptions, string $message) {
    Process::fake(systemToolFakes(...$fakeOptions));

    expect(systemToolMessages())->toBe([Str::replace(':path', PHP_BINARY, $message)]);
})->with([
    'tonemapx' => [['hasTonemapx' => false], "ffmpeg at :path has no tonemapx filter, so Cdarr can't convert HDR or Dolby Vision files."],
    'libx264' => [['hasLibx264' => false], "ffmpeg at :path has no libx264 encoder, so Cdarr can't convert video."],
    '-only_first_vframe' => [['hasOnlyFirstVframe' => false], "ffprobe at :path has no -only_first_vframe option, so Cdarr can't read HDR10+ and interlacing details."],
    'findmnt' => [['hasFindmnt' => false], 'findmnt (from util-linux) was not found. Cdarr needs it to tell which disk a file is on, for Disk Space and the recycle bin.'],
]);

test('leaves a missing ffmpeg to the not-found check', function () {
    config(['cdarr.ffmpeg' => '/nowhere/ffmpeg', 'cdarr.ffprobe' => '/nowhere/ffprobe']);
    Process::fake(systemToolFakes());

    expect(systemToolMessages())->toBe([]);
    Process::assertNotRan(fn ($process): bool => Str::contains(implode(' ', (array) $process->command), '/nowhere'));
});

test('requires the jellyfin-ffmpeg version the Docker image pins', function () {
    $pinned = Str::match('/jellyfin-ffmpeg=(\d+\.\d+)\./', File::get(base_path('Dockerfile')));

    expect((require base_path('config/cdarr.php'))['ffmpeg_version'])->toBe($pinned);
});
