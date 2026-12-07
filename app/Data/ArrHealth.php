<?php

namespace App\Data;

use Illuminate\Support\Collection;

final readonly class ArrHealth
{
    /**
     * @param  Collection<int, HealthCheck>  $checks
     * @param  Collection<int, array{remote: string, local: string}>|null  $rootFolders  null when the arr could not be reached
     */
    public function __construct(
        public Collection $checks,
        public ?Collection $rootFolders,
        public ?ArrWebhookStatus $webhookStatus = null,
    ) {}
}
