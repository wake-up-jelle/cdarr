<?php

namespace App\Enums;

use Monolog\Level;

enum SystemEventLevel: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Error = 'error';

    public static function fromMonolog(Level $level): self
    {
        return match ($level) {
            Level::Warning => self::Warning,
            Level::Error, Level::Critical, Level::Alert, Level::Emergency => self::Error,
            default => self::Info,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Info',
            self::Warning => 'Warning',
            self::Error => 'Error',
        };
    }
}
