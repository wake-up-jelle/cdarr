<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Cron\CronExpression;

enum ScheduledTask: string
{
    case CheckHealth = 'check_health';
    case CheckUpdates = 'check_updates';
    case Backup = 'backup';
    case CleanRecycleBin = 'clean_recycle_bin';
    case PruneEvents = 'prune_events';

    public function label(): string
    {
        return match ($this) {
            self::CheckHealth => 'Check Health',
            self::CheckUpdates => 'Application Update Check',
            self::Backup => 'Backup',
            self::CleanRecycleBin => 'Clean Up Recycle Bin',
            self::PruneEvents => 'Housekeeping',
        };
    }

    public function command(): string
    {
        return match ($this) {
            self::CheckHealth => 'cdarr:check-health',
            self::CheckUpdates => 'cdarr:check-updates',
            self::Backup => 'cdarr:backup --scheduled',
            self::CleanRecycleBin => 'cdarr:clean-recycle-bin',
            self::PruneEvents => 'cdarr:prune-events',
        };
    }

    public function cronExpression(): string
    {
        return match ($this) {
            self::CheckHealth => '0 */6 * * *',
            self::CheckUpdates => '0 */6 * * *',
            self::Backup => '0 2 * * *',
            self::CleanRecycleBin => '0 0 * * *',
            self::PruneEvents => '0 0 * * *',
        };
    }

    public function intervalLabel(): string
    {
        return match ($this) {
            self::CheckHealth => '6 hours',
            self::CheckUpdates => '6 hours',
            self::Backup => '1 day',
            self::CleanRecycleBin => '1 day',
            self::PruneEvents => '1 day',
        };
    }

    public function nextExecution(?CarbonImmutable $from = null): CarbonImmutable
    {
        $expression = new CronExpression($this->cronExpression());
        $next = $expression->getNextRunDate(($from ?? CarbonImmutable::now())->toDateTimeImmutable());

        return CarbonImmutable::instance($next);
    }
}
