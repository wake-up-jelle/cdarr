<?php

namespace App\Enums;

enum ChromaSubsampling: string
{
    case Yuv420 = '4:2:0';
    case Yuv422 = '4:2:2';
    case Yuv444 = '4:4:4';
    case Gray = '4:0:0';
    case Unknown = 'unknown';
}
