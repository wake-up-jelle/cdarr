<?php

namespace App\Data;

final readonly class Disposition
{
    public function __construct(
        public bool $default = false,
        public bool $forced = false,
        public bool $comment = false,
        public bool $hearingImpaired = false,
        public bool $visualImpaired = false,
        public bool $attachedPicture = false,
    ) {}
}
