<?php

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    Storage::put('movie.mkv', '');
    $this->path = Storage::path('movie.mkv');
});

/**
 * @param  array<mixed>  $source
 * @param  array<mixed>  $converted
 */
function fakeConversion(array $source, array $converted = [], ?string $ffmpegError = null): void
{
    Process::fake([
        "'".config()->string('cdarr.ffprobe')."'*" => Process::sequence([
            Process::result(output: collect($source)->toJson()),
            Process::result(output: collect($converted)->toJson()),
        ]),
        "'".config()->string('cdarr.ffmpeg')."'*" => function (PendingProcess $process) use ($ffmpegError) {
            File::put(collect($process->command)->last(), pack('N', 8).'moov'.pack('N', 8).'mdat');

            return $ffmpegError === null
                ? Process::result(output: "out_time_us=1000000\nspeed=2.5x\nprogress=end\n")
                : Process::result(errorOutput: $ffmpegError, exitCode: 1);
        },
    ]);
}

/**
 * @return array<mixed>
 */
function mkvConvertedToMp4(): array
{
    $probe = probeFixture('library/h264-aac-mkv');
    data_set($probe, 'format.format_name', 'mov,mp4,m4a,3gp,3g2,mj2');
    data_set($probe, 'streams.1.profile', 'LC');
    data_set($probe, 'streams.2.codec_name', 'mov_text');

    return $probe;
}

test('converts the file, verifies it and moves it into place', function () {
    fakeConversion(probeFixture('library/h264-aac-mkv'), mkvConvertedToMp4());

    $this->artisan('cdarr:convert', ['path' => $this->path])
        ->expectsOutputToContain('Converted and verified: '.Storage::path('movie.mp4'))
        ->assertSuccessful();

    Storage::assertExists('movie.mp4');
    Storage::assertMissing('.movie.mp4.partial');
    Storage::assertExists('movie.mkv');
    Process::assertRan(fn (PendingProcess $process): bool => in_array('-progress', $process->command, true)
        && collect($process->command)->last() === Storage::path('.movie.mp4.partial'));
});

test('deletes the result when it does not match the plan', function () {
    $converted = mkvConvertedToMp4();
    data_forget($converted, 'streams.2');
    fakeConversion(probeFixture('library/h264-aac-mkv'), $converted);

    $this->artisan('cdarr:convert', ['path' => $this->path])
        ->expectsOutputToContain('Expected 1 subtitle tracks, found 0.')
        ->assertFailed();

    Storage::assertMissing('movie.mp4');
    Storage::assertMissing('.movie.mp4.partial');
});

test('deletes the result when it still does not play everywhere', function () {
    $converted = mkvConvertedToMp4();
    data_set($converted, 'streams.0.codec_name', 'hevc');
    fakeConversion(probeFixture('library/h264-aac-mkv'), $converted);

    $this->artisan('cdarr:convert', ['path' => $this->path])
        ->expectsOutputToContain('Still needs work:')
        ->assertFailed();

    Storage::assertMissing('movie.mp4');
    Storage::assertMissing('.movie.mp4.partial');
});

test('deletes the result when its length differs from the source', function () {
    $converted = mkvConvertedToMp4();
    data_set($converted, 'format.duration', '1230.000000');
    fakeConversion(probeFixture('library/h264-aac-mkv'), $converted);

    $this->artisan('cdarr:convert', ['path' => $this->path])
        ->expectsOutputToContain('The converted file is 1,230 s long instead of 2,460 s.')
        ->assertFailed();

    Storage::assertMissing('movie.mp4');
});

test('reports the ffmpeg error and leaves nothing behind when ffmpeg fails', function () {
    fakeConversion(probeFixture('library/h264-aac-mkv'), ffmpegError: "Error while decoding stream #0:0\n");

    $this->artisan('cdarr:convert', ['path' => $this->path])
        ->expectsOutputToContain('movie.mp4: Error while decoding stream #0:0')
        ->assertFailed();

    Storage::assertMissing('movie.mp4');
    Storage::assertMissing('.movie.mp4.partial');
});

test('does nothing for a file that plays everywhere', function () {
    fakeConversion(probeFixture('library/h264-aac-mp4'));

    $this->artisan('cdarr:convert', ['path' => $this->path])
        ->expectsOutputToContain('Plays everywhere, nothing to do.')
        ->assertSuccessful();

    Process::assertNotRan(fn (PendingProcess $process): bool => $process->command[0] === config()->string('cdarr.ffmpeg'));
    Storage::assertMissing('movie.mp4');
});

test('refuses to overwrite an existing output unless forced', function () {
    Storage::put('movie.mp4', 'existing');
    Process::fake();

    $this->artisan('cdarr:convert', ['path' => $this->path])
        ->expectsOutputToContain('Use --force to overwrite it')
        ->assertFailed();

    expect(Storage::get('movie.mp4'))->toBe('existing');
    Process::assertNothingRan();
});

test('overwrites an existing output when forced', function () {
    Storage::put('movie.mp4', 'existing');
    fakeConversion(probeFixture('library/h264-aac-mkv'), mkvConvertedToMp4());

    $this->artisan('cdarr:convert', ['path' => $this->path, '--force' => true])->assertSuccessful();

    expect(Storage::get('movie.mp4'))->not->toBe('existing');
});

test('never writes over the source, even when forced', function () {
    Process::fake();

    $this->artisan('cdarr:convert', ['path' => $this->path, 'output' => $this->path, '--force' => true])
        ->expectsOutputToContain('The output can not be the source file.')
        ->assertFailed();

    Process::assertNothingRan();
});

test('fails when the output folder does not exist', function () {
    Process::fake();

    $this->artisan('cdarr:convert', ['path' => $this->path, 'output' => '/does/not/exist/movie.mp4'])
        ->expectsOutputToContain('The output folder does not exist: /does/not/exist')
        ->assertFailed();

    Process::assertNothingRan();
});

test('fails when the file does not exist', function () {
    Process::fake();

    $this->artisan('cdarr:convert', ['path' => '/does/not/exist.mkv'])
        ->expectsOutputToContain('File not found: /does/not/exist.mkv')
        ->assertFailed();

    Process::assertNothingRan();
});

test('keeps the replaced original in the recycle bin when asked', function () {
    $this->travelTo(now()->setDate(2026, 12, 1));
    fakeMountPoints(Storage::path(''));
    Storage::put('movie.mkv', 'original');
    fakeConversion(probeFixture('library/h264-aac-mkv'), mkvConvertedToMp4());

    $this->artisan('cdarr:convert', ['path' => $this->path, '--replace' => true, '--recycle-bin' => true])
        ->expectsOutputToContain('Replaced with the verified conversion:')
        ->expectsOutputToContain('The original is in the recycle bin:')
        ->assertSuccessful();

    Storage::assertExists('movie.mp4');
    Storage::assertMissing('movie.mkv');
    expect(Storage::get('.cdarr-recycle/2026-12-01/movie.mkv'))->toBe('original');
});

test('deletes the replaced original by default', function () {
    fakeMountPoints(Storage::path(''));
    fakeConversion(probeFixture('library/h264-aac-mkv'), mkvConvertedToMp4());

    $this->artisan('cdarr:convert', ['path' => $this->path, '--replace' => true])
        ->expectsOutputToContain('The original was deleted.')
        ->assertSuccessful();

    Storage::assertExists('movie.mp4');
    Storage::assertMissing('movie.mkv');
    Storage::assertMissing('.cdarr-recycle');
});

test('refuses to replace a file that is not on a mounted volume, before converting', function () {
    fakeMountPoints();

    $this->artisan('cdarr:convert', ['path' => $this->path, '--replace' => true])
        ->expectsOutputToContain('it is not on a mounted volume')
        ->assertFailed();

    Process::assertNotRan(fn (PendingProcess $process): bool => $process->command[0] !== 'findmnt');
    Storage::assertExists('movie.mkv');
});

test('rejects options that do not go together', function (array $options, string $error) {
    Process::fake();

    $this->artisan('cdarr:convert', ['path' => $this->path, ...$options])
        ->expectsOutputToContain($error)
        ->assertFailed();

    Process::assertNothingRan();
})->with([
    'an output with --replace' => [['output' => '/tmp/movie.mp4', '--replace' => true], 'Leave out the output when using --replace'],
    '--recycle-bin without --replace' => [['--recycle-bin' => true], '--recycle-bin only works together with --replace'],
]);
