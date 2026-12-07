<?php

namespace App\Models;

use App\Enums\SystemEventLevel;
use Carbon\CarbonImmutable;
use Database\Factories\SystemEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property SystemEventLevel $level
 * @property string $component
 * @property string $message
 * @property array<string, mixed>|null $context
 * @property string|null $exception
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'level',
    'component',
    'message',
    'context',
    'exception',
    'created_at',
])]
class SystemEvent extends Model
{
    /** @use HasFactory<SystemEventFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => SystemEventLevel::class,
            'context' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
