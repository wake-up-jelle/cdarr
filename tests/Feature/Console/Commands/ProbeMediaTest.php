<?php

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    Storage::put('movie.mkv', '');
    $this->path = Storage::path('movie.mkv');
});

test('shows the container and every track of a file', function () {
    Process::fake(['*' => Process::result(output: collect(probeFixture('synthetic/dolby-vision-8'))->toJson())]);

    $this->artisan('cdarr:probe', ['path' => $this->path])
        ->expectsOutputToContain('dolby-vision-8.mkv')
        ->expectsOutputToContain('matroska · 02:00:00 · 43.6 GB · 52 Mb/s')
        ->expectsOutputToContain('hevc Main 10 L5.1 · 3840×2160 · 23.976 fps · 10-bit 4:2:0 · Dolby Vision profile 8')
        ->expectsOutputToContain('truehd Dolby TrueHD + Dolby Atmos · 8 ch 7.1 · 48 kHz · eng · "TrueHD Atmos 7.1" · default')
        ->expectsOutputToContain('"Commentary with the director" · commentary')
        ->expectsOutputToContain('hdmv_pgs_subtitle (image) · eng · "Forced" · default · forced')
        ->expectsOutputToContain('1 data or attachment streams')
        ->assertSuccessful();
});

test('fails when the file does not exist', function () {
    Process::fake();

    $this->artisan('cdarr:probe', ['path' => '/does/not/exist.mkv'])
        ->expectsOutputToContain('File not found: /does/not/exist.mkv')
        ->assertFailed();

    Process::assertNothingRan();
});

test('fails with the reason when ffprobe cannot read the file', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Invalid data found when processing input', exitCode: 1)]);

    $this->artisan('cdarr:probe', ['path' => $this->path])
        ->expectsOutputToContain('Invalid data found when processing input')
        ->assertFailed();
});
