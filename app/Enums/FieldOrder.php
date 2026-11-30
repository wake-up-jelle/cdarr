<?php

namespace App\Enums;

enum FieldOrder: string
{
    case Progressive = 'progressive';
    case TopFieldFirst = 'tt';
    case BottomFieldFirst = 'bb';
    case TopCodedBottomFirst = 'tb';
    case BottomCodedTopFirst = 'bt';
    case Unknown = 'unknown';

    public static function fromProbe(?string $fieldOrder): self
    {
        return self::tryFrom((string) $fieldOrder) ?? self::Unknown;
    }

    public function isInterlaced(): bool
    {
        return ! in_array($this, [self::Progressive, self::Unknown], true);
    }
}
