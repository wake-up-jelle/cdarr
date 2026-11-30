<?php

namespace App\Actions;

use App\Data\AudioStream;
use App\Data\MediaInfo;
use App\Data\PlannedTrack;
use App\Data\PlaybackProfile;
use App\Data\Ratio;
use App\Data\VideoStream;
use Illuminate\Support\Number;
use InvalidArgumentException;

final class PlanVideoTrack
{
    public function handle(MediaInfo $info, VideoStream $video, PlaybackProfile $profile, bool $needsEncode): PlannedTrack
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
        $maxBitrate = $this->maxBitrate($info, $video, $rung['maxBitrate']);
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
                '-crf:{track}', '1', // Don Melton's special ratecontrol: aim for near-lossless quality...
                '-maxrate:{track}', "{$maxBitrate}k", // ...but never spend more than the budget for this resolution...
                '-bufsize:{track}', ($maxBitrate * 2).'k',
                '-crf_max:{track}', '25', // ...and when the budget bites, never fall below CRF 25...
                '-qmax:{track}', '34', // ...or let any frame get worse than QP 34
            ],
            step: "Encode video #{$video->index} to H.264 {$width}×{$height}, at most ".Number::format($maxBitrate).' kb/s'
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

    private function outputFrameRate(VideoStream $video, PlaybackProfile $profile): ?Ratio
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

    private function maxBitrate(MediaInfo $info, VideoStream $video, int $ladderBitrate): int
    {
        $audioBitrate = $info->audioStreams->sum(fn (AudioStream $stream): int => $stream->bitRate ?? 0);
        $sourceBitrate = $video->bitRate ?? ($info->bitRate !== null ? max($info->bitRate - $audioBitrate, 0) : null);

        if ($sourceBitrate === null || $sourceBitrate === 0) {
            return $ladderBitrate;
        }

        $sourceKilobits = (int) round($sourceBitrate / 100_000) * 100;

        return min($ladderBitrate, max($sourceKilobits, intdiv($ladderBitrate, 2)));
    }

    private static function even(float $value): int
    {
        return max(2, (int) round($value / 2) * 2);
    }
}
