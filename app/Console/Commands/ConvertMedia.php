<?php

namespace App\Console\Commands;

use App\Actions\AnalyseMediaFile;
use App\Actions\BuildFfmpegCommand;
use App\Actions\CheckPlaybackCompatibility;
use App\Actions\ConvertMediaFile;
use App\Data\ConversionProgress;
use App\Data\PlaybackProfile;
use App\Exceptions\ConversionFailed;
use App\Exceptions\ProbeFailed;
use Carbon\CarbonInterface;
use Carbon\CarbonInterval;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;

#[Signature('cdarr:convert {path : The media file to convert} {output? : Where to write the converted file (default: next to the source, as .mp4)} {--force : Overwrite the output when it already exists}')]
#[Description('Convert a media file so it plays everywhere, and verify the result. The source is never changed.')]
class ConvertMedia extends Command
{
    private const int PROGRESS_STEPS = 1000;

    public function handle(AnalyseMediaFile $analyseMediaFile, CheckPlaybackCompatibility $checkPlaybackCompatibility, ConvertMediaFile $convertMediaFile): int
    {
        $path = (string) $this->argument('path');

        if (! File::isFile($path)) {
            $this->components->error("File not found: {$path}");

            return self::FAILURE;
        }

        $output = (string) ($this->argument('output') ?? BuildFfmpegCommand::defaultOutputFor($path));
        $outputProblem = $this->outputProblem($path, $output);

        if ($outputProblem !== null) {
            $this->components->error($outputProblem);

            return self::FAILURE;
        }

        try {
            $info = $analyseMediaFile->handle($path);
        } catch (ProbeFailed $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $profile = PlaybackProfile::universal();

        $this->newLine();
        $this->line("  <options=bold>{$info->fileName}</> <fg=gray>· {$profile->name} profile</>");

        if ($checkPlaybackCompatibility->handle($info, $profile)->playsEverywhere()) {
            $this->line('  <fg=green>Plays everywhere, nothing to do.</>');
            $this->newLine();

            return self::SUCCESS;
        }

        if ($info->primaryVideo() === null) {
            $this->components->error('There is no video track to convert.');

            return self::FAILURE;
        }

        $command = $convertMediaFile->plan($info, $profile, $path, $output);

        foreach ($command->steps as $step) {
            $this->line("  <fg=gray>-</> {$step}");
        }

        $this->newLine();

        $startedAt = now();
        $progressBar = $this->output->createProgressBar(self::PROGRESS_STEPS);
        $progressBar->setFormat('  [%bar%] %percent:3s%% %message%');
        $progressBar->setMessage('');
        $progressBar->start();

        $this->trap([SIGINT, SIGTERM], function () use ($command): never {
            File::delete($command->output);

            exit(self::FAILURE);
        });

        try {
            $convertMediaFile->handle($info, $profile, $command, $output, function (ConversionProgress $progress) use ($progressBar, $info): void {
                $secondsLeft = $progress->secondsLeft($info->duration);

                $progressBar->setMessage(collect([
                    $this->clock($progress->seconds).($info->duration ? ' of '.$this->clock($info->duration) : ''),
                    $progress->speed === null ? null : Number::format($progress->speed, 1).'×',
                    $secondsLeft === null ? null : $this->clock($secondsLeft).' left',
                ])->filter()->join(' · '));
                $progressBar->setProgress($info->duration ? (int) min(self::PROGRESS_STEPS, $progress->seconds / $info->duration * self::PROGRESS_STEPS) : 0);
            });
        } catch (ConversionFailed $exception) {
            $progressBar->clear();
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $progressBar->finish();
        $this->newLine(2);
        $this->line('  <fg=green>Converted and verified:</> '.$output);
        $this->line('  <fg=gray>'.Number::fileSize(File::size($path), 1).' → '.Number::fileSize(File::size($output), 1).' in '.$startedAt->diffForHumans(syntax: CarbonInterface::DIFF_ABSOLUTE, short: true, parts: 2).'</>');
        $this->newLine();

        return self::SUCCESS;
    }

    private function outputProblem(string $path, string $output): ?string
    {
        if (! File::isDirectory(File::dirname($output))) {
            return 'The output folder does not exist: '.File::dirname($output);
        }

        if (! File::exists($output)) {
            return null;
        }

        if (realpath($output) === realpath($path)) {
            return 'The output can not be the source file.';
        }

        return $this->option('force') ? null : "The output already exists: {$output}. Use --force to overwrite it";
    }

    private function clock(float $seconds): string
    {
        return CarbonInterval::seconds((int) $seconds)->cascade()->format('%H:%I:%S');
    }
}
