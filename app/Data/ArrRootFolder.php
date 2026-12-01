<?php

namespace App\Data;

use Illuminate\Support\Fluent;

final readonly class ArrRootFolder
{
    public function __construct(
        public string $path,
        public bool $accessible,
        public ?int $freeSpace,
    ) {}

    /**
     * @param  Fluent<string, mixed>  $json
     */
    public static function fromJson(Fluent $json): self
    {
        return new self(
            path: $json->string('path')->toString(),
            accessible: $json->boolean('accessible'),
            freeSpace: $json->has('freeSpace') ? $json->integer('freeSpace') : null,
        );
    }
}
