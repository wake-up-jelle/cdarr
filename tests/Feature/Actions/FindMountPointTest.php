<?php

use App\Actions\FindMountPoint;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

test('asks findmnt for the mount that holds the path', function () {
    Process::fake(['*' => Process::result(output: "/data\n")]);

    expect(app(FindMountPoint::class)->handle('/data/media/movies/Movie (2000)/Movie (2000).mkv'))->toBe('/data');
    Process::assertRan(fn (PendingProcess $process): bool => $process->command === [
        'findmnt', '--target', '/data/media/movies/Movie (2000)/Movie (2000).mkv', '--noheadings', '--first-only', '--output', 'TARGET',
    ]);
});

test('returns nothing when findmnt can not tell', function (int $exitCode, string $output) {
    Process::fake(['*' => Process::result(output: $output, exitCode: $exitCode)]);

    expect(app(FindMountPoint::class)->handle('/data/movie.mkv'))->toBeNull();
})->with([
    'findmnt failed' => [1, ''],
    'findmnt printed nothing' => [0, "\n"],
]);
