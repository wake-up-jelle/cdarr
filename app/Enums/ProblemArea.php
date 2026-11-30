<?php

namespace App\Enums;

enum ProblemArea: string
{
    case Container = 'container';
    case Video = 'video';
    case Audio = 'audio';
    case Subtitles = 'subtitles';

    public function label(): string
    {
        return match ($this) {
            self::Container => 'Container',
            self::Video => 'Video',
            self::Audio => 'Audio',
            self::Subtitles => 'Subtitles',
        };
    }
}
