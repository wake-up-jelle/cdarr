<?php

namespace App\Models;

use Database\Factories\ArrPathMappingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $arr_connection_id
 * @property string $remote_path
 * @property string $local_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['arr_connection_id', 'remote_path', 'local_path'])]
class ArrPathMapping extends Model
{
    /** @use HasFactory<ArrPathMappingFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ArrConnection, $this>
     */
    public function arrConnection(): BelongsTo
    {
        return $this->belongsTo(ArrConnection::class);
    }
}
