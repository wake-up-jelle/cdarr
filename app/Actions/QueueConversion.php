<?php

namespace App\Actions;

use App\Enums\ConversionStatus;
use App\Models\Conversion;
use Illuminate\Support\Facades\DB;

final class QueueConversion
{
    public function handle(string $path): Conversion
    {
        return DB::transaction(function () use ($path): Conversion {
            $active = Conversion::query()
                ->where('path', $path)
                ->whereIn('status', ConversionStatus::active())
                ->first();

            if ($active !== null) {
                return $active;
            }

            return Conversion::query()->create(['path' => $path, 'status' => ConversionStatus::Queued]);
        });
    }
}
