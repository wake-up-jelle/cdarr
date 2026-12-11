<?php

namespace App\Exceptions;

use RuntimeException;

final class FfmpegFailed extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $output = null,
    ) {
        parent::__construct($message);
    }
}
