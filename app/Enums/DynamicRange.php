<?php

namespace App\Enums;

enum DynamicRange: string
{
    case Sdr = 'SDR';
    case Hdr10 = 'HDR10';
    case Hdr10Plus = 'HDR10+';
    case Hlg = 'HLG';
    case DolbyVision = 'Dolby Vision';

    public function isHdr(): bool
    {
        return $this !== self::Sdr;
    }
}
