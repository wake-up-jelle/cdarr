<?php

use App\Actions\RunFfprobe;
use App\Exceptions\ProbeFailed;
use Illuminate\Support\Facades\Process;

test('fails when ffprobe prints something that is not JSON', function (string $output) {
    Process::fake(['*' => Process::result(output: $output)]);

    app(RunFfprobe::class)->handle('/media/movie.mkv');
})->with([
    'not JSON' => ['ffprobe version 7.1'],
    'a JSON string' => ['"text"'],
])->throws(ProbeFailed::class);
