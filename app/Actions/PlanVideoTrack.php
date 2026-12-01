<?php

namespace App\Actions;

use App\Data\PlannedTrack;
use App\Data\PlaybackProfile;
use App\Data\Ratio;
use App\Data\VideoStream;
use Illuminate\Support\Number;
use InvalidArgumentException;

final class PlanVideoTrack
{
    public function handle(VideoStream $video, PlaybackProfile $profile, bool $needsEncode): PlannedTrack
    {
        if (! $needsEncode) {
            return new PlannedTrack(
                type: 'v',
                source: $video->index,
                options: ['-c:{track}', 'copy'],
                step: "Copy video #{$video->index} ({$video->codec} {$video->width}×{$video->height}) as it is.",
            );
        }

        [$uprightWidth, $uprightHeight] = $this->uprightSize($video);
        [$width, $height] = $this->outputSize($uprightWidth, $uprightHeight, $profile);
        $frameRate = $this->outputFrameRate($video, $profile);
        $rung = $this->ladderRung($width, $height, $profile);
        $deinterlace = $video->fieldOrder->isInterlaced() || $video->firstFrameInterlaced === true;
        $resize = $width !== $uprightWidth || $height !== $uprightHeight || $video->isAnamorphic();

        $filters = collect([
            $deinterlace ? 'bwdif=mode=send_frame' : null,
            $resize ? "scale={$width}:{$height}".($video->isAnamorphic() ? ',setsar=1' : '') : null,
            $frameRate !== null ? "fps={$frameRate->toString('/')}" : null,
            $video->dynamicRange->isHdr() ? 'tonemapx=tonemap=bt2390:t=bt709:m=bt709:p=bt709:format=yuv420p' : 'format=yuv420p',
        ])->filter();

        $changes = collect([
            $deinterlace ? 'deinterlace' : null,
            $resize ? "resize to {$width}×{$height}" : null,
            $frameRate !== null ? 'reduce to '.Number::format($frameRate->value(), maxPrecision: 3).' fps' : null,
            $video->dynamicRange->isHdr() ? "tonemap {$video->dynamicRange->value} to SDR" : null,
        ])->filter();

        return new PlannedTrack(
            type: 'v',
            source: $video->index,
            options: [
                '-filter:{track}', $filters->join(','),
                '-c:{track}', 'libx264',
                '-preset:{track}', $profile->videoPreset,
                '-profile:{track}', 'high',
                '-level:{track}', (string) ($rung['level'] / 10),
                '-crf:{track}', (string) $profile->videoCrf, // constant quality: x264 spends what each scene needs, so simple or already-lean content comes out small
                '-maxrate:{track}', "{$rung['maxBitrate']}k", // the VBV cap keeps peaks within what weak clients and remote streams can sustain
                '-bufsize:{track}', ($rung['maxBitrate'] * 2).'k',
            ],
            step: "Encode video #{$video->index} to H.264 {$width}×{$height} at CRF {$profile->videoCrf}, peaks at most ".Number::format($rung['maxBitrate']).' kb/s'
                .($changes->isEmpty() ? '' : ': '.$changes->join(', ', ' and ')).'.',
        );
    }

    /**
     * @return array{int, int}
     */
    private function uprightSize(VideoStream $video): array
    {
        $width = $video->isAnamorphic() ? self::even($video->width * ($video->sampleAspectRatio?->value() ?? 1)) : $video->width;

        return in_array($video->rotation, [90, 270], true) ? [$video->height, $width] : [$width, $video->height];
    }

    /**
     * @return array{int, int}
     */
    private function outputSize(int $width, int $height, PlaybackProfile $profile): array
    {
        $landscape = $width >= $height;
        $scale = min(
            1,
            ($landscape ? $profile->maxLongSide : $profile->maxShortSide) / $width,
            ($landscape ? $profile->maxShortSide : $profile->maxLongSide) / $height,
        );

        return [self::even($width * $scale), self::even($height * $scale)];
    }

    public function outputFrameRate(VideoStream $video, PlaybackProfile $profile): ?Ratio
    {
        $frameRate = $video->frameRate;

        if ($frameRate === null || $frameRate->value() <= $profile->maxFrameRate + 0.01) {
            return null;
        }

        return new Ratio($frameRate->numerator, $frameRate->denominator * (int) ceil($frameRate->value() / ($profile->maxFrameRate + 0.01)))->simplified();
    }

    /**
     * @return array{aboveWidth: int, aboveHeight: int, maxBitrate: int, level: int}
     */
    private function ladderRung(int $width, int $height, PlaybackProfile $profile): array
    {
        $rungs = collect($profile->bitrateLadder);

        return $rungs->first(fn (array $rung): bool => max($width, $height) > max($rung['aboveWidth'], $rung['aboveHeight'])
            || min($width, $height) > min($rung['aboveWidth'], $rung['aboveHeight']))
            ?? $rungs->last() ?? throw new InvalidArgumentException("The {$profile->name} profile has no bitrate ladder.");
    }

    private static function even(float $value): int
    {
        return max(2, (int) round($value / 2) * 2);
    }
}
