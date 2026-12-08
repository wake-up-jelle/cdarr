<?php

namespace App\Data;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

final readonly class BackupSettings
{
    public const string INTERVAL_DAYS = 'backup_interval_days';

    public const string RETENTION_DAYS = 'backup_retention_days';

    public const int DEFAULT_INTERVAL_DAYS = 7;

    public const int DEFAULT_RETENTION_DAYS = 28;

    public function __construct(
        public int $intervalDays,
        public int $retentionDays,
    ) {}

    public static function current(): self
    {
        $values = Setting::query()
            ->whereIn('key', [
                self::INTERVAL_DAYS,
                self::RETENTION_DAYS,
            ])
            ->pluck('value', 'key');

        $interval = $values->get(self::INTERVAL_DAYS);
        $retention = $values->get(self::RETENTION_DAYS);

        return new self(
            intervalDays: is_numeric($interval)
                ? max(1, min(7, (int) $interval))
                : self::DEFAULT_INTERVAL_DAYS,
            retentionDays: is_numeric($retention)
                ? max(1, min(90, (int) $retention))
                : self::DEFAULT_RETENTION_DAYS,
        );
    }

    public function save(): void
    {
        $interval = max(1, min(7, $this->intervalDays));
        $retention = max(1, min(90, $this->retentionDays));

        DB::transaction(function () use ($interval, $retention): void {
            Setting::write(self::INTERVAL_DAYS, (string) $interval);
            Setting::write(self::RETENTION_DAYS, (string) $retention);
        });
    }

    /**
     * @return array{backupIntervalDays: int, backupRetentionDays: int}
     */
    public function toArray(): array
    {
        return [
            'backupIntervalDays' => $this->intervalDays,
            'backupRetentionDays' => $this->retentionDays,
        ];
    }
}
