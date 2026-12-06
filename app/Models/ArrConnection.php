<?php

namespace App\Models;

use App\Enums\ArrType;
use App\Http\Integrations\Arr\ArrConnector;
use Database\Factories\ArrConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property ArrType $type
 * @property string $name
 * @property string $url
 * @property string|null $cdarr_url
 * @property string $api_key
 * @property string|null $api_version
 * @property bool $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['type', 'name', 'url', 'cdarr_url', 'api_key', 'api_version', 'enabled'])]
#[Hidden(['api_key'])]
class ArrConnection extends Model
{
    /** @use HasFactory<ArrConnectionFactory> */
    use HasFactory;

    public function connector(): ArrConnector
    {
        return new ArrConnector($this->url, $this->api_key);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ArrType::class,
            'api_key' => 'encrypted',
            'enabled' => 'boolean',
        ];
    }
}
