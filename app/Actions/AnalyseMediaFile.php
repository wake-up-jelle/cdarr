<?php

namespace App\Actions;

use App\Data\MediaInfo;

final readonly class AnalyseMediaFile
{
    public function __construct(
        private RunFfprobe $runFfprobe,
        private ParseFfprobeOutput $parseFfprobeOutput,
        private DetectFaststart $detectFaststart,
    ) {}

    public function handle(string $path): MediaInfo
    {
        $info = $this->parseFfprobeOutput->handle($this->runFfprobe->handle($path));

        if (! $info->isMp4()) {
            return $info;
        }

        return $info->withFaststart($this->detectFaststart->handle($path));
    }
}
