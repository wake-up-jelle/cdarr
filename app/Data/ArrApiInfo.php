<?php

namespace App\Data;

use Illuminate\Support\Fluent;
use Illuminate\Support\Str;

final readonly class ArrApiInfo
{
    private const int OLDEST_SUPPORTED_VERSION = 3;

    public function __construct(public string $current) {}

    /**
     * @param  Fluent<string, mixed>  $json
     */
    public static function fromJson(Fluent $json): self
    {
        return new self(current: $json->string('current')->toString());
    }

    public function isSupported(): bool
    {
        return Str::isMatch('/^v\d+$/', $this->current)
            && (int) Str::after($this->current, 'v') >= self::OLDEST_SUPPORTED_VERSION;
    }
}
