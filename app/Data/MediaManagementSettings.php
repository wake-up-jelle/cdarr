<?php

namespace App\Data;

use App\Actions\ProcessConversion;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

final readonly class MediaManagementSettings
{
    public const string RECYCLE_BIN = ProcessConversion::RECYCLE_BIN_SETTING;

    public const string RECYCLE_BIN_CLEANUP_DAYS = 'recycle_bin_cleanup_days';

    public const string SKIP_FREE_SPACE_CHECK = 'skip_free_space_check';

    public const string MINIMUM_FREE_SPACE_MB = 'minimum_free_space_mb';

    public const int DEFAULT_RECYCLE_BIN_CLEANUP_DAYS = 7;

    public const int DEFAULT_MINIMUM_FREE_SPACE_MB = 100;

    public function __construct(
        public bool $recycleBin,
        public int $recycleBinCleanupDays,
        public bool $skipFreeSpaceCheck,
        public int $minimumFreeSpaceMb,
    ) {}

    public static function current(): self
    {
        $values = Setting::query()
            ->whereIn('key', [
                self::RECYCLE_BIN,
                self::RECYCLE_BIN_CLEANUP_DAYS,
                self::SKIP_FREE_SPACE_CHECK,
                self::MINIMUM_FREE_SPACE_MB,
            ])
            ->pluck('value', 'key');

        $cleanupDays = $values->get(self::RECYCLE_BIN_CLEANUP_DAYS);
        $minimumFreeSpace = $values->get(self::MINIMUM_FREE_SPACE_MB);

        return new self(
            recycleBin: $values->get(self::RECYCLE_BIN) === 'enabled',
            recycleBinCleanupDays: is_numeric($cleanupDays)
                ? max(0, (int) $cleanupDays)
                : self::DEFAULT_RECYCLE_BIN_CLEANUP_DAYS,
            skipFreeSpaceCheck: $values->get(self::SKIP_FREE_SPACE_CHECK) === '1',
            minimumFreeSpaceMb: is_numeric($minimumFreeSpace)
                ? max(0, (int) $minimumFreeSpace)
                : self::DEFAULT_MINIMUM_FREE_SPACE_MB,
        );
    }

    public function save(): void
    {
        DB::transaction(function (): void {
            Setting::write(self::RECYCLE_BIN, $this->recycleBin ? 'enabled' : 'disabled');
            Setting::write(self::RECYCLE_BIN_CLEANUP_DAYS, (string) $this->recycleBinCleanupDays);
            Setting::write(self::SKIP_FREE_SPACE_CHECK, $this->skipFreeSpaceCheck ? '1' : '0');
            Setting::write(self::MINIMUM_FREE_SPACE_MB, (string) $this->minimumFreeSpaceMb);
        });
    }

    public function minimumFreeSpaceBytes(): int
    {
        return $this->minimumFreeSpaceMb * 1024 * 1024;
    }

    /**
     * @return array{recycleBin: bool, recycleBinCleanupDays: int, skipFreeSpaceCheck: bool, minimumFreeSpaceMb: int}
     */
    public function toArray(): array
    {
        return [
            'recycleBin' => $this->recycleBin,
            'recycleBinCleanupDays' => $this->recycleBinCleanupDays,
            'skipFreeSpaceCheck' => $this->skipFreeSpaceCheck,
            'minimumFreeSpaceMb' => $this->minimumFreeSpaceMb,
        ];
    }
}
