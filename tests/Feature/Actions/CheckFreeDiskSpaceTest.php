<?php

use App\Actions\CheckFreeDiskSpace;
use App\Actions\ProcessConversion;
use App\Data\MediaManagementSettings;
use App\Enums\ConversionStatus;
use App\Exceptions\ConversionFailed;
use App\Models\Conversion;
use Illuminate\Support\Facades\Storage;

function fakeFreeDiskSpace(int $availableBytes): CheckFreeDiskSpace
{
    return new class($availableBytes) extends CheckFreeDiskSpace
    {
        public function __construct(private readonly int $availableBytes) {}

        protected function freeSpaceBytes(string $directory): ?int
        {
            return $this->availableBytes;
        }
    };
}

beforeEach(function () {
    Storage::fake();
    fakeMountPoints(Storage::path(''));
});

test('throws when free disk space is below source size plus minimum buffer', function () {
    Storage::put('movie.mkv', str_repeat('a', 1024));

    $checker = fakeFreeDiskSpace(50 * 1024 * 1024);
    $settings = new MediaManagementSettings(
        recycleBin: false,
        recycleBinCleanupDays: 7,
        skipFreeSpaceCheck: false,
        minimumFreeSpaceMb: 100,
    );

    expect(fn () => $checker->handle(Storage::path('movie.mkv'), $settings))
        ->toThrow(ConversionFailed::class, 'not enough free disk space');
});

test('passes when free disk space meets the requirement or check is skipped', function () {
    Storage::put('movie.mkv', str_repeat('a', 1024));

    $settings = new MediaManagementSettings(
        recycleBin: false,
        recycleBinCleanupDays: 7,
        skipFreeSpaceCheck: false,
        minimumFreeSpaceMb: 100,
    );

    fakeFreeDiskSpace(200 * 1024 * 1024)->handle(Storage::path('movie.mkv'), $settings);

    $skipped = new MediaManagementSettings(
        recycleBin: false,
        recycleBinCleanupDays: 7,
        skipFreeSpaceCheck: true,
        minimumFreeSpaceMb: 100,
    );

    fakeFreeDiskSpace(0)->handle(Storage::path('movie.mkv'), $skipped);

    expect(true)->toBeTrue();
});

test('fails a conversion before starting ffmpeg when disk space is insufficient', function () {
    if (! is_executable(config()->string('cdarr.ffmpeg')) || ! is_executable(config()->string('cdarr.ffprobe'))) {
        test()->markTestSkipped('ffmpeg is not installed');
    }

    $path = generateClip('low-space.mkv', '-r', '60');
    app()->instance(CheckFreeDiskSpace::class, fakeFreeDiskSpace(1024));

    $conversion = Conversion::factory()->create(['path' => $path]);
    app(ProcessConversion::class)->handle($conversion);

    $conversion->refresh();

    expect($conversion->status)->toBe(ConversionStatus::Failed)
        ->and($conversion->error)->toContain('not enough free disk space')
        ->and($conversion->started_at)->toBeNull();
    Storage::assertExists('low-space.mkv');
    Storage::assertMissing('low-space.mp4');
});
