<?php

namespace App\Data;

use Illuminate\Support\Fluent;

final readonly class ArrCommand
{
    public function __construct(
        public int $id,
        public string $name,
        public string $status,
    ) {}

    /**
     * @param  Fluent<string, mixed>  $json
     */
    public static function fromJson(Fluent $json): self
    {
        return new self(
            id: $json->integer('id'),
            name: $json->string('name')->toString(),
            status: $json->string('status')->toString(),
        );
    }
}
