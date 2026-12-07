<?php

namespace App\Enums;

enum HealthCheckResult: string
{
    case Warning = 'warning';
    case Error = 'error';
}
