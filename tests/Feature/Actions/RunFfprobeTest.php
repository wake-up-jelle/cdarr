<?php

use App\Actions\RunFfprobe;
use App\Exceptions\ProbeFailed;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

test('runs the configured ffprobe and returns its JSON', function () {
    config(['cdarr.ffprobe' => '/opt/ffprobe']);
    Process::fake(['*' => Process::result(output: '{"format": {}, "streams": []}')]);

    $probe = app(RunFfprobe::class)->handle('/media/movie.mkv');

    expect($probe)->toBe(['format' => [], 'streams' => []]);
    Process::assertRan(fn (PendingProcess $process): bool => $process->command === [
        '/opt/ffprobe', '-v', 'error', '-print_format', 'json', '-show_format', '-show_streams', '-show_frames', '-only_first_vframe', '/media/movie.mkv',
    ]);
});

test('fails with the error ffprobe printed', function () {
    Process::fake(['*' => Process::result(errorOutput: "/media/movie.mkv: Invalid data found when processing input\n", exitCode: 1)]);

    app(RunFfprobe::class)->handle('/media/movie.mkv');
})->throws(ProbeFailed::class, 'Could not analyse /media/movie.mkv: /media/movie.mkv: Invalid data found when processing input');

test('fails when ffprobe prints something that is not JSON', function (string $output) {
    Process::fake(['*' => Process::result(output: $output)]);

    app(RunFfprobe::class)->handle('/media/movie.mkv');
})->with([
    'not JSON' => ['ffprobe version 7.1'],
    'a JSON string' => ['"text"'],
])->throws(ProbeFailed::class);
