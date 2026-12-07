<?php

namespace App\Actions;

use App\Data\ConversionProgress;
use App\Data\FfmpegCommand;
use App\Data\MediaInfo;
use App\Data\MediaManagementSettings;
use App\Data\PlaybackProfile;
use App\Enums\ConversionStatus;
use App\Exceptions\ConversionFailed;
use App\Exceptions\FfmpegFailed;
use App\Exceptions\ProbeFailed;
use Closure;
use Illuminate\Support\Facades\File;
use Throwable;

final readonly class ConvertMediaFile
{
    public function __construct(
        private BuildFfmpegCommand $buildFfmpegCommand,
        private RunFfmpeg $runFfmpeg,
        private AnalyseMediaFile $analyseMediaFile,
        private VerifyConversion $verifyConversion,
        private ReplaceOriginal $replaceOriginal,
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
        $this->convertAndPlace($source, $profile, $command, $output, $onProgress, null, null, function () use ($command, $output): void {
            try {
                $moved = File::move($command->output, $output);
            } catch (Throwable) {
                $moved = false;
            }

            if (! $moved) {
                throw new ConversionFailed($output, 'Could not move the converted file into place.');
            }
        });
    }

    /**
     * @param  (Closure(ConversionProgress): void)|null  $onProgress
     * @param  (Closure(ConversionStatus): void)|null  $onPhase
     * @param  (Closure(Closure(): void): void)|null  $onStart
     */
    public function replace(
        MediaInfo $source,
        PlaybackProfile $profile,
        FfmpegCommand $command,
        string $original,
        bool $useRecycleBin,
        ?Closure $onProgress = null,
        ?Closure $onPhase = null,
        ?Closure $onStart = null,
        ?MediaManagementSettings $settings = null,
    ): ?string {
        $recycled = null;

        $this->convertAndPlace($source, $profile, $command, $original, $onProgress, $onPhase, $onStart, function () use ($command, $original, $useRecycleBin, $settings, &$recycled): void {
            $recycled = $this->replaceOriginal->handle($original, $command->output, $useRecycleBin, $settings);
        });

        return $recycled;
    }

    public static function partialPathFor(string $output): string
    {
        return File::dirname($output).'/.'.File::basename($output).'.partial';
    }

    /**
     * @param  (Closure(ConversionProgress): void)|null  $onProgress
     * @param  (Closure(ConversionStatus): void)|null  $onPhase
     * @param  (Closure(Closure(): void): void)|null  $onStart
     * @param  Closure(): void  $place
     */
    private function convertAndPlace(
        MediaInfo $source,
        PlaybackProfile $profile,
        FfmpegCommand $command,
        string $target,
        ?Closure $onProgress,
        ?Closure $onPhase,
        ?Closure $onStart,
        Closure $place,
    ): void {
        try {
            $this->runFfmpeg->handle($command, $onProgress, $onStart);

            if ($onPhase !== null) {
                $onPhase(ConversionStatus::Verifying);
            }

            $problems = $this->verifyConversion->handle($source, $this->analyseMediaFile->handle($command->output), $command, $profile);

            if ($problems->isNotEmpty()) {
                throw new ConversionFailed($target, $problems->join(' '));
            }

            if ($onPhase !== null) {
                $onPhase(ConversionStatus::Replacing);
            }

            $place();
        } catch (FfmpegFailed|ProbeFailed $exception) {
            throw new ConversionFailed($target, $exception->getMessage());
        } finally {
            File::delete($command->output);
        }
    }
}
