<?php

namespace App\Enums;

enum ArrWebhookState: string
{
    case Configured = 'configured';
    case Outdated = 'outdated';
    case Missing = 'missing';
    case Unauthorized = 'unauthorized';
    case Unreachable = 'unreachable';
}
