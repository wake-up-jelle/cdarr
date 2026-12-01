<?php

namespace App\Actions;

use App\Data\ConversionProgress;
use App\Data\FfmpegCommand;
use App\Data\MediaInfo;
use App\Data\PlaybackProfile;
use App\Exceptions\ConversionFailed;
use App\Exceptions\FfmpegFailed;
use App\Exceptions\ProbeFailed;
use Closure;
use Illuminate\Support\Facades\File;

final readonly class ConvertMediaFile
{
    public function __construct(
        private BuildFfmpegCommand $buildFfmpegCommand,
        private RunFfmpeg $runFfmpeg,
        private AnalyseMediaFile $analyseMediaFile,
        private VerifyConversion $verifyConversion,
    ) {}

    public function plan(MediaInfo $source, PlaybackProfile $profile, string $input, string $output): FfmpegCommand
    {
        return $this->buildFfmpegCommand->handle($source, $profile, $input, self::partialPathFor($output));
    }

    /**
     * @param  (Closure(ConversionProgress): void)|null  $onProgress
     */
    public function handle(MediaInfo $source, PlaybackProfile $profile, FfmpegCommand $command, string $output, ?Closure $onProgress = null): void
    {
        try {
            $this->runFfmpeg->handle($command, $onProgress);

            $problems = $this->verifyConversion->handle($source, $this->analyseMediaFile->handle($command->output), $command, $profile);

            if ($problems->isNotEmpty()) {
                throw new ConversionFailed($output, $problems->join(' '));
            }

            if (! File::move($command->output, $output)) {
                throw new ConversionFailed($output, 'Could not move the converted file into place.');
            }
        } catch (FfmpegFailed|ProbeFailed $exception) {
            throw new ConversionFailed($output, $exception->getMessage());
        } finally {
            File::delete($command->output);
        }
    }

    public static function partialPathFor(string $output): string
    {
        return File::dirname($output).'/.'.File::basename($output).'.partial';
    }
}
