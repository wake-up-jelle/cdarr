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

    /**
     * @return array<string, string>
     */
    public function requiredWebhookTriggers(): array
    {
        return [
            'onDownload' => 'On File Import',
            'onUpgrade' => 'On File Upgrade',
            'onRename' => 'On Rename',
            ...match ($this) {
                self::Radarr => [
                    'onMovieFileDelete' => 'On Movie File Delete',
                    'onMovieFileDeleteForUpgrade' => 'On Movie File Delete For Upgrade',
                ],
                self::Sonarr => [
                    'onEpisodeFileDelete' => 'On Episode File Delete',
                    'onEpisodeFileDeleteForUpgrade' => 'On Episode File Delete For Upgrade',
                ],
            },
        ];
    }
}
