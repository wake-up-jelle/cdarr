<?php

namespace App\Actions;

use App\Models\SystemEvent;

final readonly class PruneSystemEvents
{
    public const int DEFAULT_MAX_DAYS = 30;

    public const int DEFAULT_MAX_ROWS = 2000;

    public function handle(int $maxDays = self::DEFAULT_MAX_DAYS, int $maxRows = self::DEFAULT_MAX_ROWS): int
    {
        $deleted = SystemEvent::query()
            ->where('created_at', '<', now()->subDays($maxDays))
            ->delete();

        $cutoffId = SystemEvent::query()
            ->orderByDesc('id')
            ->skip($maxRows)
            ->value('id');

        if ($cutoffId !== null) {
            $deleted += SystemEvent::query()
                ->where('id', '<=', $cutoffId)
                ->delete();
        }

        return (int) $deleted;
    }
}
