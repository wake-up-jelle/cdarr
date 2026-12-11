<?php

use App\Actions\RunFfmpeg;
use App\Data\ConversionProgress;
use App\Data\FfmpegCommand;
use App\Data\Ratio;
use App\Exceptions\FfmpegFailed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;

function ffmpegCommand(?Ratio $frameRate): FfmpegCommand
{
    return new FfmpegCommand(arguments: collect(['-i', 'in.mkv', 'out.mp4']), steps: collect(), tracks: collect(), output: 'out.mp4', frameRate: $frameRate);
}

/**
 * @return Collection<int, ConversionProgress>
 */
function progressFor(FfmpegCommand $command, string $output): Collection
{
    Process::fake(['*' => Process::result(output: $output)]);
    $updates = collect();

    app(RunFfmpeg::class)->handle($command, function (ConversionProgress $progress) use ($updates): void {
        $updates->push($progress);
    });

    return $updates;
}

test('reports progress from the video frames encoded, since out_time stalls on sparse subtitle tracks', function () {
    $updates = progressFor(ffmpegCommand(new Ratio(25, 1)), "frame=250\nout_time_us=8500000\nprogress=continue\n");

    expect($updates->last()?->seconds)->toBe(10.0);
});

test('uses out_time when it is further along than the frame count', function () {
    $updates = progressFor(ffmpegCommand(new Ratio(24, 1)), "frame=11990\nout_time_us=500000000\nprogress=continue\n");

    expect($updates->last()?->seconds)->toBe(500.0);
});

test('falls back to out_time when the frame rate is unknown', function () {
    $updates = progressFor(ffmpegCommand(null), "frame=0\nout_time_us=N/A\nprogress=continue\nframe=250\nout_time_us=12500000\nprogress=continue\n");

    expect($updates->last()?->seconds)->toBe(12.5);
});

test('fails with the error ffmpeg printed and attaches its output', function () {
    Process::fake(['*' => Process::result(errorOutput: "Unknown encoder 'libx265'\n", exitCode: 1)]);

    try {
        app(RunFfmpeg::class)->handle(ffmpegCommand(null));
        test()->fail('Expected FfmpegFailed to be thrown.');
    } catch (FfmpegFailed $exception) {
        expect($exception->getMessage())->toBe("Unknown encoder 'libx265'")
            ->and($exception->output)->toBe("Unknown encoder 'libx265'");
    }
});

test('captures stderr output on success and truncates large logs to the tail on a line boundary', function () {
    Process::fake(['*' => Process::result(errorOutput: "Non-monotonous DTS in output stream\n")]);

    expect(app(RunFfmpeg::class)->handle(ffmpegCommand(null)))->toBe('Non-monotonous DTS in output stream');

    $line = str_repeat('w', 99)."\n";
    $tail = "final warning line\n";
    Process::fake(['*' => Process::result(errorOutput: str_repeat($line, 800).$tail)]);

    $captured = app(RunFfmpeg::class)->handle(ffmpegCommand(null));

    expect($captured)
        ->toStartWith("... [truncated]\n".$line)
        ->toEndWith('final warning line')
        ->and(strlen((string) $captured))->toBeLessThanOrEqual(RunFfmpeg::MAX_OUTPUT_BYTES + 32);
});
