<?php

use App\Enums\ConversionStatus;
use App\Models\Conversion;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    fakeMountPoints(Storage::path(''));
});

test('processes a queued conversion by ID', function () {
    if (! is_executable(config()->string('cdarr.ffmpeg')) || ! is_executable(config()->string('cdarr.ffprobe'))) {
        $this->markTestSkipped('ffmpeg is not installed');
    }

    $path = generateClip('movie.mkv', '-r', '60');
    $conversion = Conversion::factory()->create(['path' => $path]);

    $this->artisan('cdarr:process-conversion', ['conversion' => $conversion->id])
        ->assertSuccessful();

    expect($conversion->fresh()?->status)->toBe(ConversionStatus::Done);
    Storage::assertExists('movie.mp4');
    Storage::assertMissing('movie.mkv');
});

test('fails when the conversion does not exist', function () {
    $this->artisan('cdarr:process-conversion', ['conversion' => 999])
        ->expectsOutputToContain('Conversion #999 not found.')
        ->assertFailed();
});
