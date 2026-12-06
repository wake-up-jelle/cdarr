<?php

namespace App\Data;

final readonly class WebhookSetupResult
{
    /**
     * @param  'created'|'updated'  $action
     */
    public function __construct(
        public string $action,
        public ArrNotification $notification,
    ) {}
}
