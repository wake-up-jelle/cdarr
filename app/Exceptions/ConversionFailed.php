<?php

namespace App\Exceptions;

use RuntimeException;

final class ConversionFailed extends RuntimeException
{
    public function __construct(public readonly string $path, string $reason)
    {
        parent::__construct("Could not convert {$path}: {$reason}");
    }
}
