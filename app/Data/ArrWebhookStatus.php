<?php

namespace App\Data;

use App\Enums\ArrWebhookState;

final readonly class ArrWebhookStatus
{
    public function __construct(
        public ArrWebhookState $state,
        public ?string $reason = null,
    ) {}

    /**
     * @return array{state: string, reason: ?string}
     */
    public function toArray(): array
    {
        return [
            'state' => $this->state->value,
            'reason' => $this->reason,
        ];
    }
}
