<?php

namespace App\Actions;

use App\Data\AudioStream;
use App\Data\CompatibilityProblem;
use App\Data\CompatibilityReport;
use App\Data\MediaInfo;
use App\Data\PlaybackProfile;
use App\Data\SubtitleStream;
use App\Data\VideoStream;
use App\Enums\ChromaSubsampling;
use App\Enums\ProblemArea;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

final readonly class CheckPlaybackCompatibility
{
    private const array CODEC_NAMES = [
        'h264' => 'H.264',
        'hevc' => 'HEVC',
        'av1' => 'AV1',
        'vp9' => 'VP9',
        'mpeg2video' => 'MPEG-2',
        'mpeg4' => 'MPEG-4 Part 2',
        'vc1' => 'VC-1',
        'aac' => 'AAC',
        'ac3' => 'AC3',
        'eac3' => 'EAC3',
        'dts' => 'DTS',
        'truehd' => 'TrueHD',
        'flac' => 'FLAC',
        'opus' => 'Opus',
        'vorbis' => 'Vorbis',
        'mp3' => 'MP3',
        'hdmv_pgs_subtitle' => 'PGS',
        'dvd_subtitle' => 'VobSub',
        'dvb_subtitle' => 'DVB',
        'matroska' => 'Matroska',
        'avi' => 'AVI',
        'mpegts' => 'MPEG-TS',
    ];

    public function __construct(private PickMainAudioTracks $pickMainAudioTracks) {}

    public function handle(MediaInfo $info, PlaybackProfile $profile): CompatibilityReport
    {
        $mainAudioTracks = $this->pickMainAudioTracks->handle($info);

        return new CompatibilityReport(
            profile: $profile,
            problems: $this->container($info)
                ->concat($this->video($info->primaryVideo(), $profile))
                ->concat($this->audio($info->audioStreams, $mainAudioTracks, $profile))
                ->concat($this->subtitles($info->subtitleStreams))
                ->values(),
            mainAudioTracks: $mainAudioTracks,
            notes: $this->notes($info->subtitleStreams),
        );
    }

    /**
     * @return Collection<int, CompatibilityProblem>
     */
    private function container(MediaInfo $info): Collection
    {
        $isQuickTime = Str::trim((string) $info->tag('major_brand')) === 'qt';

        return self::problems(ProblemArea::Container, [
            'The container is '.self::name($info->formats->first() ?? 'unknown').'; it needs to be MP4.' => ! $info->isMp4(),
            'The container is QuickTime MOV; it needs to be MP4.' => $info->isMp4() && $isQuickTime,
            "The MP4's index sits at the end of the file, so players have to fetch the end before they can start." => $info->faststart === false,
        ]);
    }

    /**
     * @return Collection<int, CompatibilityProblem>
     */
    private function video(?VideoStream $video, PlaybackProfile $profile): Collection
    {
        if ($video === null) {
            return self::problems(ProblemArea::Video, ['There is no video track.' => true]);
        }

        $isH264 = $video->codec === 'h264';
        $longSide = max($video->width, $video->height);
        $shortSide = min($video->width, $video->height);
        $frameRate = $video->frameRate?->value() ?? 0.0;

        return self::problems(ProblemArea::Video, [
            'The video is '.self::name($video->codec).'; it needs to be H.264.' => ! $isH264,
            "H.264 profile {$video->profile} isn't supported everywhere; it needs to be High, Main or Baseline." => $isH264 && ! in_array($video->profile, $profile->videoProfiles, true),
            "H.264 level {$video->levelNumber()} is above ".($profile->maxLevel / 10).'.' => $isH264 && $video->level !== null && $video->level > $profile->maxLevel,
            "The resolution {$video->width}×{$video->height} is above {$profile->maxLongSide}×{$profile->maxShortSide}." => $longSide > $profile->maxLongSide || $shortSide > $profile->maxShortSide,
            'The frame rate '.Number::format($frameRate, maxPrecision: 3).' fps is above '.Number::format($profile->maxFrameRate).' fps.' => $frameRate > $profile->maxFrameRate + 0.01,
            "The video is {$video->bitDepth}-bit; it needs to be 8-bit." => $video->bitDepth !== 8,
            "The chroma subsampling is {$video->chromaSubsampling->value}; it needs to be 4:2:0." => $video->chromaSubsampling !== ChromaSubsampling::Yuv420,
            "The video is {$video->dynamicRange->value}; it needs to be tonemapped to SDR." => $video->dynamicRange->isHdr(),
            'The colours are BT.2020 (wide colour gamut); they need to be BT.709.' => ! $video->dynamicRange->isHdr() && $video->colorPrimaries === 'bt2020',
            'The video is interlaced; it needs to be deinterlaced.' => $video->fieldOrder->isInterlaced() || $video->firstFrameInterlaced === true,
            "The pixels aren't square (aspect ratio {$video->sampleAspectRatio?->toString()}); the picture needs to be rescaled." => $video->isAnamorphic(),
        ]);
    }

    /**
     * @param  Collection<int, AudioStream>  $streams
     * @param  Collection<string, AudioStream>  $mainAudioTracks
     * @return Collection<int, CompatibilityProblem>
     */
    private function audio(Collection $streams, Collection $mainAudioTracks, PlaybackProfile $profile): Collection
    {
        if ($streams->isEmpty()) {
            return collect();
        }

        $default = $streams->first(fn (AudioStream $stream): bool => $stream->disposition->default) ?? $streams->firstOrFail();
        $mainStereo = $streams->filter(fn (AudioStream $stream): bool => $stream->isAacStereo() && ! $stream->isSecondary());

        $missingStereo = $mainAudioTracks
            ->reject(fn (AudioStream $main, string $language): bool => $mainStereo->contains(
                fn (AudioStream $stream): bool => self::languageOf($stream) === $language,
            ))
            ->map(fn (AudioStream $main, string $language): string => 'There is no AAC stereo track in '.self::language($language).'; '
                .($main->channels <= 2 ? "audio {$main->describe()} will be converted to AAC." : "one will be made from {$main->describe()}."));

        $defaultLanguageHasStereo = ! $missingStereo->has(self::languageOf($default));

        $unsupported = $streams
            ->reject(fn (AudioStream $stream): bool => in_array($stream->codec, $profile->keptAudioCodecs, true))
            ->map(fn (AudioStream $stream): string => "Audio {$stream->describe()} is ".self::name($stream->codec).'; it will be converted.');

        return self::problems(ProblemArea::Audio, [
            ...$missingStereo->mapWithKeys(fn (string $reason): array => [$reason => true]),
            "The default audio track {$default->describe()} isn't AAC stereo; the AAC stereo track needs to be the default, because players start with it." => $defaultLanguageHasStereo && ! $default->isAacStereo(),
            ...$unsupported->mapWithKeys(fn (string $reason): array => [$reason => true]),
        ]);
    }

    /**
     * @param  Collection<int, SubtitleStream>  $streams
     * @return Collection<int, CompatibilityProblem>
     */
    private function subtitles(Collection $streams): Collection
    {
        return self::problems(ProblemArea::Subtitles, $streams
            ->reject(fn (SubtitleStream $stream): bool => $stream->isText())
            ->groupBy('codec')
            ->mapWithKeys(fn (Collection $images, string $codec): array => [
                Str::plural('Subtitle', $images->count()).' '.$images->map(fn (SubtitleStream $stream): string => "#{$stream->index}")->join(', ', ' and ')
                    .' '.($images->count() === 1 ? 'is a ' : 'are ').self::name($codec).' image '.Str::plural('subtitle', $images->count())
                    .'; MP4 can\'t hold '.($images->count() === 1 ? 'it' : 'them').', so '.($images->count() === 1 ? 'it' : 'they').' will be dropped.' => true,
            ])
            ->all());
    }

    /**
     * @param  Collection<int, SubtitleStream>  $subtitles
     * @return Collection<int, non-falsy-string>
     */
    private function notes(Collection $subtitles): Collection
    {
        return $subtitles
            ->filter(fn (SubtitleStream $stream): bool => in_array($stream->codec, ['ass', 'ssa'], true))
            ->map(fn (SubtitleStream $stream): string => "Subtitle #{$stream->index} is ".Str::upper($stream->codec).'; it will become plain text and lose its styling.')
            ->values();
    }

    /**
     * @param  array<string, bool>  $checks
     * @return Collection<int, CompatibilityProblem>
     */
    private static function problems(ProblemArea $area, array $checks): Collection
    {
        return collect($checks)
            ->filter()
            ->keys()
            ->map(fn (string $reason): CompatibilityProblem => new CompatibilityProblem($area, $reason))
            ->values();
    }

    private static function name(string $codec): string
    {
        return self::CODEC_NAMES[$codec] ?? Str::upper($codec);
    }

    private static function language(string $language): string
    {
        return $language === PickMainAudioTracks::UNKNOWN_LANGUAGE ? 'tracks without a language' : PickMainAudioTracks::languageName($language);
    }

    private static function languageOf(AudioStream $stream): string
    {
        return $stream->language ?? PickMainAudioTracks::UNKNOWN_LANGUAGE;
    }
}
