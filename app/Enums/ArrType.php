<?php

namespace App\Enums;

enum ArrType: string
{
    case Sonarr = 'sonarr';
    case Radarr = 'radarr';

    public function label(): string
    {
        return match ($this) {
            self::Sonarr => 'Sonarr',
            self::Radarr => 'Radarr',
        };
    }

    public function defaultUrl(): string
    {
        return match ($this) {
            self::Sonarr => 'http://localhost:8989',
            self::Radarr => 'http://localhost:7878',
        };
    }
}
