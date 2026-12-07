<?php

namespace App\Actions;

use App\Enums\ConversionStatus;
use App\Models\ArrConnection;
use App\Models\Conversion;
use Illuminate\Support\Facades\DB;

final class QueueConversion
{
    public function handle(string $path, ?ArrConnection $arrConnection = null, ?int $arrEntityId = null, ?string $arrPath = null): Conversion
    {
        return DB::transaction(function () use ($path, $arrConnection, $arrEntityId, $arrPath): Conversion {
            $active = Conversion::query()
                ->where('path', $path)
                ->whereIn('status', ConversionStatus::active())
                ->first();

            if ($active !== null) {
                return $active;
            }

            return Conversion::query()->create([
                'arr_connection_id' => $arrConnection?->id,
                'arr_entity_id' => $arrEntityId,
                'path' => $path,
                'arr_path' => $arrPath,
                'status' => ConversionStatus::Queued,
            ]);
        });
    }
}
