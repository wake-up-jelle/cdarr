<?php

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    Storage::put('movie.mkv', '');
    $this->path = Storage::path('movie.mkv');
});

test('shows the steps and the ffmpeg command without running it', function () {
    Process::fake(['*' => Process::result(output: collect(probeFixture('library/h264-dts'))->toJson())]);

    $this->artisan('cdarr:plan', ['path' => $this->path])
        ->expectsOutputToContain('- Copy video #0 (h264 1920×1080) as it is.')
        ->expectsOutputToContain('- Make an AAC stereo track in English from audio #1 (dts 6 ch), the default track.')
        ->expectsOutputToContain('- Convert audio #1 (dts 6 ch) to AC3 6 ch.')
        ->expectsOutputToContain("'-f' 'mp4' '".Storage::path('movie.mp4')."'")
        ->assertSuccessful();

    Process::assertRanTimes(fn ($process): bool => in_array('-show_format', $process->command, true), 1);
    Process::assertNotRan(fn ($process): bool => in_array('-map_chapters', $process->command, true));
});

test('says there is nothing to do for a file that plays everywhere', function () {
    Process::fake(['*' => Process::result(output: collect(probeFixture('library/h264-aac-mp4'))->toJson())]);

    $this->artisan('cdarr:plan', ['path' => $this->path])
        ->expectsOutputToContain('Plays everywhere, nothing to do.')
        ->doesntExpectOutputToContain('ffmpeg')
        ->assertSuccessful();
});

test('never proposes writing over an MP4 source', function () {
    Storage::put('movie.mp4', '');
    Process::fake(['*' => Process::result(output: collect(probeFixture('generated/60fps'))->toJson())]);

    $this->artisan('cdarr:plan', ['path' => Storage::path('movie.mp4')])
        ->expectsOutputToContain("'".Storage::path('movie.converted.mp4')."'")
        ->assertSuccessful();
});

test('fails when the file does not exist', function () {
    Process::fake();

    $this->artisan('cdarr:plan', ['path' => '/does/not/exist.mkv'])
        ->expectsOutputToContain('File not found: /does/not/exist.mkv')
        ->assertFailed();

    Process::assertNothingRan();
});
