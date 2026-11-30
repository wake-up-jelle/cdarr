<?php

namespace App\Exceptions;

use RuntimeException;

final class ProbeFailed extends RuntimeException
{
    public function __construct(public readonly string $path, string $reason)
    {
        parent::__construct("Could not analyse {$path}: {$reason}");
    }
}
