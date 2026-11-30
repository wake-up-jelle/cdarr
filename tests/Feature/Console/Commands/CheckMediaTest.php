<?php

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    Storage::put('movie.mkv', '');
    $this->path = Storage::path('movie.mkv');
});

test('says a file plays everywhere when nothing needs to change', function () {
    Process::fake(['*' => Process::result(output: collect(probeFixture('library/h264-aac-mp4'))->toJson())]);

    $this->artisan('cdarr:check', ['path' => $this->path])
        ->expectsOutputToContain('h264-aac-mp4.mp4 · Universal profile')
        ->expectsOutputToContain('Plays everywhere, nothing to do.')
        ->expectsOutputToContain('English: #1 (aac 2 ch)')
        ->assertSuccessful();
});

test('lists every reason a file needs work', function () {
    Process::fake(['*' => Process::result(output: collect(probeFixture('synthetic/dolby-vision-8'))->toJson())]);

    $this->artisan('cdarr:check', ['path' => $this->path])
        ->expectsOutputToContain('Needs work:')
        ->expectsOutputToContain('The container is Matroska; it needs to be MP4.')
        ->expectsOutputToContain('The video is Dolby Vision; it needs to be tonemapped to SDR.')
        ->expectsOutputToContain('There is no AAC stereo track in English; one will be made from #1 (truehd 8 ch).')
        ->expectsOutputToContain("Subtitles #3 and #4 are PGS image subtitles; MP4 can't hold them, so they will be dropped.")
        ->assertSuccessful();
});

test('adds a note for ASS subtitles', function () {
    Process::fake(['*' => Process::result(output: collect(probeFixture('library/hevc-10bit-forced-ass'))->toJson())]);

    $this->artisan('cdarr:check', ['path' => $this->path])
        ->expectsOutputToContain('Subtitle #2 is ASS; it will become plain text and lose its styling.')
        ->assertSuccessful();
});

test('fails when the file does not exist', function () {
    Process::fake();

    $this->artisan('cdarr:check', ['path' => '/does/not/exist.mkv'])
        ->expectsOutputToContain('File not found: /does/not/exist.mkv')
        ->assertFailed();

    Process::assertNothingRan();
});

test('fails with the reason when ffprobe cannot read the file', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Invalid data found when processing input', exitCode: 1)]);

    $this->artisan('cdarr:check', ['path' => $this->path])
        ->expectsOutputToContain('Invalid data found when processing input')
        ->assertFailed();
});
